<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\SampleCartService;
use App\Services\SampleConfiguration;
use App\Support\SampleOffer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SampleProductController extends Controller
{
    public function show(Request $request, string $slug, SampleConfiguration $configuration, SampleCartService $carts): JsonResponse
    {
        $product = Product::query()
            ->published()
            ->with([...SampleConfiguration::RELATIONS, 'images'])
            ->where('slug', $slug)
            ->first();
        if (! $product instanceof Product) {
            return response()->json(['ok' => false, 'message' => 'We could not find that stone.'], 404);
        }

        $resolved = $configuration->forProduct($product);

        return response()->json([
            'ok' => true,
            'product' => $resolved,
            'panel' => view('samples.partials.options', [
                'stone' => $resolved,
                'selected' => $carts->find($request)?->items->where('product_id', $product->id) ?? collect(),
                'offer' => new SampleOffer($configuration->settings()),
            ])->render(),
        ]);
    }
}
