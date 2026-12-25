<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\SampleConfiguration;
use Illuminate\Http\JsonResponse;

class SampleProductController extends Controller
{
    public function show(string $slug, SampleConfiguration $configuration): JsonResponse
    {
        $product = Product::query()->published()->with(['category', 'images', 'specs', 'sampleConfig', 'sizeGrades'])->where('slug', $slug)->firstOrFail();

        return response()->json([
            'ok' => true,
            'product' => $configuration->forProduct($product),
        ]);
    }
}
