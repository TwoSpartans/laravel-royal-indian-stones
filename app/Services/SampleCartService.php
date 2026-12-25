<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SampleCart;
use App\Models\SampleCartItem;
use App\Support\SampleDefaults;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SampleCartService
{
    public const SESSION_KEY = 'sample_cart_token';

    public function __construct(
        private SampleConfiguration $configuration,
        private SamplePricing $pricing,
    ) {}

    public function cart(Request $request): SampleCart
    {
        SampleDefaults::ensure();
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        if ($token !== '') {
            $cart = SampleCart::query()->where('token', $token)->first();
            if ($cart instanceof SampleCart) {
                return $cart;
            }
        }

        $cart = SampleCart::query()->create(['token' => Str::lower(Str::random(40))]);
        $request->session()->put(self::SESSION_KEY, $cart->token);

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function add(Request $request, array $input): SampleCartItem
    {
        $product = Product::query()->published()->with(['category', 'images', 'sampleConfig', 'sizeGrades'])->find($input['product_id'] ?? 0);
        if (! $product instanceof Product) {
            throw ValidationException::withMessages(['product_id' => 'This stone is not available for sample ordering.']);
        }

        $resolved = $this->configuration->forProduct($product);
        if (! $resolved['enabled']) {
            throw ValidationException::withMessages(['product_id' => 'Sample ordering is not available for this stone.']);
        }

        $cart = $this->cart($request);

        if ($resolved['mode'] === 'standard') {
            return $this->addStandard($cart, $product, $resolved, $input);
        }

        return $this->addWeight($cart, $product, $resolved, $input);
    }

    public function updateItem(Request $request, SampleCartItem $item, array $input): SampleCartItem
    {
        $cart = $this->cart($request);
        if ($item->sample_cart_id !== $cart->id) {
            abort(404);
        }

        $product = $item->product()->published()->first();
        if (! $product instanceof Product) {
            $item->delete();
            throw ValidationException::withMessages(['item' => 'This sample is no longer available.']);
        }

        $resolved = $this->configuration->forProduct($product);
        if ($item->kind === 'standard') {
            $quantity = (int) ($input['quantity'] ?? $item->quantity);
            if ($quantity < 1 || $quantity > 50) {
                throw ValidationException::withMessages(['quantity' => 'Enter a sample quantity between 1 and 50.']);
            }
            $item->forceFill(['quantity' => $quantity])->save();

            return $item->refresh();
        }

        $grade = collect($resolved['grades'])->firstWhere('id', $item->sample_size_grade_id);
        $weight = (float) ($input['weight_kg'] ?? $item->weight_kg);
        if (! is_array($grade) || ! $this->pricing->validWeight($weight, $grade)) {
            throw ValidationException::withMessages(['weight_kg' => 'Choose a valid sample weight for this grade.']);
        }
        $item->forceFill(['weight_kg' => $weight])->save();

        return $item->refresh();
    }

    public function removeItem(Request $request, SampleCartItem $item): void
    {
        $cart = $this->cart($request);
        if ($item->sample_cart_id !== $cart->id) {
            abort(404);
        }

        $item->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function quote(Request $request): array
    {
        return $this->pricing->quote($this->cart($request)->load('items'));
    }

    public function clear(Request $request): void
    {
        $this->cart($request)->items()->delete();
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $input
     */
    private function addStandard(SampleCart $cart, Product $product, array $resolved, array $input): SampleCartItem
    {
        $finish = trim((string) ($input['finish'] ?? ''));
        $quantity = (int) ($input['quantity'] ?? 1);
        if ($finish === '' || ! in_array($finish, $resolved['finishes'], true)) {
            throw ValidationException::withMessages(['finish' => 'Choose an available finish.']);
        }
        if ($quantity < 1 || $quantity > 50) {
            throw ValidationException::withMessages(['quantity' => 'Enter a sample quantity between 1 and 50.']);
        }

        $key = 'standard:'.$product->id.':'.mb_strtolower($finish);
        $item = SampleCartItem::query()->firstOrNew([
            'sample_cart_id' => $cart->id,
            'configuration_key' => $key,
        ]);
        $item->fill([
            'product_id' => $product->id,
            'kind' => 'standard',
            'finish' => $finish,
            'sample_size_grade_id' => null,
            'quantity' => ($item->exists ? (int) $item->quantity : 0) + $quantity,
            'weight_kg' => null,
        ]);
        if ($item->quantity > 50) {
            throw ValidationException::withMessages(['quantity' => 'A single sample configuration can include up to 50 pieces.']);
        }
        $item->save();

        return $item;
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $input
     */
    private function addWeight(SampleCart $cart, Product $product, array $resolved, array $input): SampleCartItem
    {
        $gradeId = (int) ($input['sample_size_grade_id'] ?? 0);
        $grade = collect($resolved['grades'])->firstWhere('id', $gradeId);
        $finish = trim((string) ($input['finish'] ?? ''));
        $weight = (float) ($input['weight_kg'] ?? 0);
        if (! is_array($grade)) {
            throw ValidationException::withMessages(['sample_size_grade_id' => 'Choose an available size grade.']);
        }
        if ($finish === '' || ! in_array($finish, $grade['finishes'], true)) {
            throw ValidationException::withMessages(['finish' => 'Choose an available finish.']);
        }
        if (! $this->pricing->validWeight($weight, $grade)) {
            throw ValidationException::withMessages(['weight_kg' => 'Choose a valid sample weight for this grade.']);
        }

        $key = 'weight:'.$product->id.':'.$gradeId.':'.mb_strtolower($finish);
        $item = SampleCartItem::query()->firstOrNew([
            'sample_cart_id' => $cart->id,
            'configuration_key' => $key,
        ]);
        $nextWeight = ($item->exists ? (float) $item->weight_kg : 0) + $weight;
        if (! $this->pricing->validWeight($nextWeight, $grade)) {
            throw ValidationException::withMessages(['weight_kg' => 'The combined sample weight is outside the allowed range.']);
        }
        $item->fill([
            'product_id' => $product->id,
            'kind' => 'weight',
            'finish' => $finish,
            'sample_size_grade_id' => $gradeId,
            'quantity' => 1,
            'weight_kg' => $nextWeight,
        ]);
        $item->save();

        return $item;
    }
}
