<?php

namespace App\Services;

use App\Enums\SamplePaymentStatus;
use App\Models\Product;
use App\Models\SampleCart;
use App\Models\SampleCartItem;
use App\Models\SampleOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SampleCartService
{
    public const SESSION_KEY = 'sample_cart_token';

    public const CHECKOUT_TOKEN_KEY = 'sample_checkout_token';

    public const OPEN_ORDER_KEY = 'sample_open_order';

    public const MAX_QUANTITY = 50;

    public function __construct(
        private SampleConfiguration $configuration,
        private SamplePricing $pricing,
    ) {}

    /**
     * The visitor's selection, or null when nothing was ever added.
     */
    public function find(Request $request): ?SampleCart
    {
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        $cart = $token === '' ? null : SampleCart::query()->where('token', $token)->first();
        if ($cart instanceof SampleCart) {
            $this->removePaidSamples($request, $cart);
        }

        return $cart;
    }

    public function cart(Request $request): SampleCart
    {
        $cart = $this->find($request);
        if ($cart instanceof SampleCart) {
            return $cart;
        }

        $cart = SampleCart::query()->create(['token' => Str::lower(Str::random(40))]);
        $request->session()->put(self::SESSION_KEY, $cart->token);

        return $cart;
    }

    /**
     * Add several sizes and finishes of one stone. Either every line is saved or none is.
     *
     * @param  array{product_id: int|string, items: list<array<string, mixed>>}  $input
     * @return Collection<int, SampleCartItem>
     */
    public function addMany(Request $request, array $input): Collection
    {
        $resolved = $this->resolve($input['product_id']);

        return DB::transaction(function () use ($request, $resolved, $input): Collection {
            $cart = SampleCart::query()->whereKey($this->cart($request)->id)->lockForUpdate()->firstOrFail();
            $items = $this->merge($cart, $resolved, $input['items']);
            $items->each->save();

            return $items;
        });
    }

    /**
     * What the order would cost with these lines added, without saving them.
     *
     * @param  array{product_id: int|string, items: list<array<string, mixed>>}  $input
     * @return array{added: float, total: float, currency: string}
     */
    public function preview(Request $request, array $input): array
    {
        $cart = $this->find($request) ?? (new SampleCart)->setRelation('items', collect());
        $current = $this->pricing->quote($cart);
        $items = $this->merge($cart, $this->resolve($input['product_id']), $input['items']);
        $kept = $cart->items->reject(fn (SampleCartItem $item): bool => $items->contains('configuration_key', $item->configuration_key));
        $next = $this->pricing->quote((new SampleCart)->setRelation('items', $kept->concat($items)->values()));

        return [
            'added' => round($next['total'] - $current['total'], 2),
            'total' => $next['total'],
            'currency' => $next['currency'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateItem(Request $request, SampleCartItem $item, array $input): SampleCartItem
    {
        $this->guardOwner($request, $item);

        $product = $item->product()->published()->first();
        if (! $product instanceof Product) {
            throw ValidationException::withMessages(['item' => 'This stone is no longer available. Remove it to continue.']);
        }

        if ($item->kind === 'standard') {
            $quantity = (int) ($input['quantity'] ?? $item->quantity);
            $this->guardQuantity($quantity, 'quantity');
            $item->forceFill(['quantity' => $quantity])->save();

            return $item->refresh();
        }

        $grade = collect($this->configuration->forProduct($product)['grades'])->firstWhere('id', $item->sample_size_grade_id);
        $weight = (float) ($input['weight_kg'] ?? $item->weight_kg);
        if (! is_array($grade) || ! $this->pricing->validWeight($weight, $grade)) {
            throw ValidationException::withMessages(['weight_kg' => $this->weightMessage($grade)]);
        }
        $item->forceFill(['weight_kg' => $weight])->save();

        return $item->refresh();
    }

    public function removeItem(Request $request, SampleCartItem $item): void
    {
        $this->guardOwner($request, $item);
        $item->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function quote(Request $request): array
    {
        return $this->pricing->quote($this->find($request)?->load('items'));
    }

    /**
     * Once the open order is paid, the samples bought in it leave the selection. Samples added or changed since then stay.
     */
    private function removePaidSamples(Request $request, SampleCart $cart): void
    {
        $reference = (string) $request->session()->get(self::OPEN_ORDER_KEY, '');
        if ($reference === '') {
            return;
        }

        $order = SampleOrder::query()->where('reference', $reference)->first();
        if ($order instanceof SampleOrder && $order->acceptsPayment()) {
            return;
        }

        if ($order?->payment_status === SamplePaymentStatus::Paid) {
            foreach ($order->pricing_snapshot['lines'] ?? [] as $line) {
                $cart->items()
                    ->whereKey($line['id'] ?? 0)
                    ->where('quantity', $line['quantity'])
                    ->when($line['kind'] === 'weight', fn ($query) => $query->where('weight_kg', $line['weight_kg']))
                    ->delete();
            }
        }
        $request->session()->forget([self::OPEN_ORDER_KEY, self::CHECKOUT_TOKEN_KEY]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolve(int|string $productId): array
    {
        $product = Product::query()->published()->with([...SampleConfiguration::RELATIONS, 'images'])->find($productId);
        $resolved = $product instanceof Product ? $this->configuration->forProduct($product) : ['enabled' => false];
        if (! $resolved['enabled']) {
            throw ValidationException::withMessages(['product_id' => 'Samples of this stone are not available right now.']);
        }

        return $resolved;
    }

    /**
     * Combine the new lines with matching samples already selected. Nothing is saved here.
     *
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $lines
     * @return Collection<int, SampleCartItem>
     */
    private function merge(SampleCart $cart, array $resolved, array $lines): Collection
    {
        $merged = [];
        foreach ($lines as $index => $line) {
            $values = $resolved['mode'] === 'standard'
                ? $this->standardLine($resolved, $line, $index)
                : $this->weightLine($resolved, $line, $index);
            $key = $values['configuration_key'];
            $existing = $cart->items->firstWhere('configuration_key', $key);
            $item = $merged[$key] ?? ($existing instanceof SampleCartItem ? clone $existing : null);
            $item ??= new SampleCartItem(['sample_cart_id' => $cart->id, 'quantity' => 0, 'weight_kg' => 0]);

            if ($resolved['mode'] === 'standard') {
                $values['quantity'] += (int) $item->quantity;
                $this->guardQuantity($values['quantity'], 'items.'.$index.'.quantity');
            } else {
                $grade = $values['grade'];
                $values['weight_kg'] += (float) $item->weight_kg;
                if (! $this->pricing->validWeight($values['weight_kg'], $grade)) {
                    throw ValidationException::withMessages(['items.'.$index.'.weight_kg' => $this->weightMessage($grade)]);
                }
            }
            unset($values['grade']);
            $merged[$key] = $item->fill($values);
        }

        return collect(array_values($merged));
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function standardLine(array $resolved, array $line, int $index): array
    {
        $sizeId = filled($line['sample_size_id'] ?? null) ? (int) $line['sample_size_id'] : null;
        if (! collect($resolved['sizes'])->contains(fn (array $size): bool => $size['id'] === $sizeId)) {
            throw ValidationException::withMessages(['items.'.$index.'.sample_size_id' => 'That size is not available for this stone. Choose another size.']);
        }
        $finish = $this->finish($line, $resolved['finishes'], $index);
        $quantity = (int) ($line['quantity'] ?? 1);
        $this->guardQuantity($quantity, 'items.'.$index.'.quantity');

        return [
            'product_id' => $resolved['product_id'],
            'kind' => 'standard',
            'finish' => $finish,
            'sample_size_grade_id' => null,
            'sample_size_id' => $sizeId,
            'quantity' => $quantity,
            'weight_kg' => null,
            'configuration_key' => 'standard:'.$resolved['product_id'].($sizeId === null ? '' : ':size-'.$sizeId).':'.mb_strtolower($finish),
        ];
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function weightLine(array $resolved, array $line, int $index): array
    {
        $gradeId = (int) ($line['sample_size_grade_id'] ?? 0);
        $grade = collect($resolved['grades'])->firstWhere('id', $gradeId);
        if (! is_array($grade)) {
            throw ValidationException::withMessages(['items.'.$index.'.sample_size_grade_id' => 'That size is not available for this stone. Choose another size.']);
        }
        $finish = $this->finish($line, $grade['finishes'], $index);
        $weight = (float) ($line['weight_kg'] ?? 0);
        if (! $this->pricing->validWeight($weight, $grade)) {
            throw ValidationException::withMessages(['items.'.$index.'.weight_kg' => $this->weightMessage($grade)]);
        }

        return [
            'product_id' => $resolved['product_id'],
            'kind' => 'weight',
            'finish' => $finish,
            'sample_size_grade_id' => $gradeId,
            'sample_size_id' => null,
            'quantity' => 1,
            'weight_kg' => $weight,
            'configuration_key' => 'weight:'.$resolved['product_id'].':'.$gradeId.':'.mb_strtolower($finish),
            'grade' => $grade,
        ];
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  list<string>  $offered
     */
    private function finish(array $line, array $offered, int $index): string
    {
        $finish = trim((string) ($line['finish'] ?? ''));
        if (! in_array($finish, $offered, true)) {
            throw ValidationException::withMessages(['items.'.$index.'.finish' => 'That finish is not available for this stone. Choose another finish.']);
        }

        return $finish;
    }

    private function guardQuantity(int $quantity, string $field): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages([$field => 'Choose between 1 and '.self::MAX_QUANTITY.' samples of each finish.']);
        }
    }

    private function guardOwner(Request $request, SampleCartItem $item): void
    {
        abort_unless($this->find($request)?->id === $item->sample_cart_id, 404);
    }

    /**
     * @param  array<string, mixed>|null  $grade
     */
    private function weightMessage(?array $grade): string
    {
        if ($grade === null) {
            return 'This size is no longer available. Remove it to continue.';
        }

        return 'Choose between '.(float) $grade['min_weight_kg'].' and '.(float) $grade['max_weight_kg'].' kg for this size, in steps of '.(float) $grade['weight_increment_kg'].' kg.';
    }
}
