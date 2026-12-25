<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\SampleCountry;
use App\Models\SampleOrder;
use App\Models\User;
use App\Services\SampleOrderMailer;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SampleOrderController extends Controller
{
    private const SORTS = ['-placed', 'placed', 'customer', '-customer', '-total', 'total'];

    private const FILTERS = ['status', 'payment'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $status = SampleOrderStatus::tryFrom($request->string('status')->toString());
        $payment = SamplePaymentStatus::tryFrom($request->string('payment')->toString());

        $matches = SampleOrder::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains(
                $query,
                ['reference', 'customer_name', 'company_name', 'email', 'phone', 'tracking_number', 'razorpay_payment_id'],
                $list->search,
            ))
            ->when($payment !== null, fn (Builder $query) => $query->where('payment_status', $payment));
        $statusCounts = (clone $matches)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $orders = $list->paginate($matches
            ->withCount('items')
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy(match ($list->sortKey()) {
                'customer' => 'customer_name',
                'total' => 'total',
                default => 'created_at',
            }, $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($orders) ?? view('admin.sample-orders.index', [
            'orders' => $orders,
            'list' => $list,
            'status' => $status,
            'payment' => $payment,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function show(SampleOrder $sampleOrder): View
    {
        return view('admin.sample-orders.show', [
            'order' => $sampleOrder->load(['items.product', 'events.user', 'paymentAttempts']),
            'countries' => SampleCountry::query()->whereIn('iso2', array_filter([$sampleOrder->country, $sampleOrder->billing_country]))->pluck('name', 'iso2'),
        ]);
    }

    public function update(Request $request, SampleOrder $sampleOrder, SampleOrderMailer $mailer): RedirectResponse
    {
        $wasShipped = $sampleOrder->shipped_at !== null;
        $changed = DB::transaction(function () use ($request, $sampleOrder): bool {
            $order = SampleOrder::query()->whereKey($sampleOrder->id)->lockForUpdate()->firstOrFail();
            $data = $request->validate([
                'status' => ['required', Rule::enum(SampleOrderStatus::class)->only($order->statusChoices())],
                'payment_status' => ['required', Rule::enum(SamplePaymentStatus::class)->only($order->paymentStatusChoices())],
                'tracking_carrier' => ['nullable', 'string', 'max:120'],
                'tracking_number' => ['nullable', 'string', 'max:120'],
                'tracking_url' => ['nullable', 'url:http,https', 'max:255'],
            ], [
                'status' => 'That order status does not fit the current payment. Reload the order and try again.',
                'payment_status' => 'The payment changed or cannot move to that state. Reload the order and try again. Only Razorpay marks an order paid.',
                'tracking_url' => 'The tracking link must be a full web address that starts with https://.',
            ]);

            return $this->apply($order, $data, $request->user());
        });

        $order = $sampleOrder->fresh();
        if (! $wasShipped && $order->shipped_at !== null) {
            $mailer->shipped($order);

            return back()->with('status', 'Sample order updated. The customer is being emailed that it has shipped.');
        }

        return back()->with('status', $changed ? 'Sample order updated.' : 'Nothing was changed.');
    }

    /**
     * Move several paid orders forward. Orders that are not at the right stage are left alone.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['processing', 'delivered'])],
            'orders' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'orders.*' => ['integer'],
        ], ['orders.required' => 'Select at least one order first.']);

        $status = SampleOrderStatus::from($data['action']);
        $from = $status === SampleOrderStatus::Processing ? SampleOrderStatus::Paid : SampleOrderStatus::Shipped;

        [$moved, $left] = DB::transaction(function () use ($data, $status, $from, $request): array {
            $orders = SampleOrder::query()->whereKey($data['orders'])->lockForUpdate()->get();
            [$ready, $other] = $orders->partition(
                fn (SampleOrder $order): bool => $order->status === $from && $order->payment_status === SamplePaymentStatus::Paid,
            );
            $ready->each(fn (SampleOrder $order): bool => $this->apply($order, ['status' => $status->value], $request->user()));

            return [$ready->count(), $other->count()];
        });

        $back = redirect()->route('admin.sample-orders.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
        if ($moved > 0) {
            $back->with('status', ($moved === 1 ? '1 order' : $moved.' orders').' moved to '.$status->label().'.');
        }
        if ($left > 0) {
            $back->with('error', ($left === 1 ? '1 order was' : $left.' orders were').' not changed. Only paid orders with the status '.$from->label().' can move to '.$status->label().'.');
        }

        return $back;
    }

    /**
     * Save the new values and write what changed to the order history.
     *
     * @param  array<string, string|null>  $data
     */
    private function apply(SampleOrder $order, array $data, ?User $user): bool
    {
        $status = $order->status;
        $payment = $order->payment_status;
        $order->fill($data);
        if (! $order->isDirty()) {
            return false;
        }

        $notes = [];
        if ($order->status !== $status) {
            $notes[] = 'Status changed from '.$status->label().' to '.$order->status->label().'.';
        }
        if ($order->payment_status !== $payment) {
            $notes[] = 'Payment changed from '.$payment->label().' to '.$order->payment_status->label().'.';
        }
        if ($order->isDirty(['tracking_carrier', 'tracking_number', 'tracking_url'])) {
            $tracking = trim($order->tracking_carrier.' '.$order->tracking_number);
            $notes[] = $tracking !== '' ? 'Tracking set to '.$tracking.'.' : 'Tracking details updated.';
        }
        if ($order->status === SampleOrderStatus::Shipped && $order->shipped_at === null) {
            $order->shipped_at = now();
        }
        $order->save();

        $order->events()->create([
            'user_id' => $user?->id,
            'status' => $order->status->value,
            'note' => Str::limit(implode(' ', $notes), 250),
        ]);

        return true;
    }
}
