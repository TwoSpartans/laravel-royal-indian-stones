<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SampleOrderStatus;
use App\Enums\SamplePaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\SampleOrder;
use App\Models\SampleOrderEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SampleOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        return view('admin.samples.orders', [
            'orders' => SampleOrder::query()
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(SampleOrder $sampleOrder): View
    {
        return view('admin.samples.order-show', [
            'order' => $sampleOrder->load(['items', 'events', 'paymentAttempts']),
        ]);
    }

    public function update(Request $request, SampleOrder $sampleOrder): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(SampleOrderStatus::class)],
            'payment_status' => ['required', Rule::enum(SamplePaymentStatus::class)],
            'tracking_carrier' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
        ]);

        if ($data['payment_status'] === SamplePaymentStatus::Paid->value && $sampleOrder->payment_status !== SamplePaymentStatus::Paid) {
            return back()->with('error', 'Payment can be marked paid only after Razorpay verification.');
        }

        $sampleOrder->fill($data);
        if ($sampleOrder->status === SampleOrderStatus::Shipped && $sampleOrder->shipped_at === null) {
            $sampleOrder->shipped_at = now();
        }
        $sampleOrder->save();

        SampleOrderEvent::query()->create([
            'sample_order_id' => $sampleOrder->id,
            'user_id' => $request->user()?->id,
            'status' => $sampleOrder->status->value,
            'note' => 'Order updated by admin.',
        ]);

        return back()->with('status', 'Sample order updated.');
    }
}
