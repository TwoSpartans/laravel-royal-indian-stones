<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSampleCartItemRequest;
use App\Models\SampleCartItem;
use App\Services\SampleCartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SampleCartController extends Controller
{
    public function show(Request $request, SampleCartService $carts): View
    {
        $quote = $carts->quote($request);

        return view('samples.cart', [
            'quote' => $quote,
            'active' => 'samples',
            'title' => 'Sample cart | Royal Indian Stones',
            'description' => 'Review natural stone samples before checkout.',
            'robots' => 'noindex,nofollow',
        ]);
    }

    public function store(StoreSampleCartItemRequest $request, SampleCartService $carts): JsonResponse|RedirectResponse
    {
        $item = $carts->add($request, $request->validated());
        $quote = $carts->quote($request);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Sample added to your cart.',
                'item_id' => $item->id,
                'quote' => $quote,
            ]);
        }

        return redirect()->route('samples.cart')->with('status', 'Sample added to your cart.');
    }

    public function update(Request $request, SampleCartItem $item, SampleCartService $carts): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'weight_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
        ]);
        $carts->updateItem($request, $item, $data);
        $quote = $carts->quote($request);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'quote' => $quote]);
        }

        return redirect()->route('samples.cart')->with('status', 'Sample cart updated.');
    }

    public function destroy(Request $request, SampleCartItem $item, SampleCartService $carts): JsonResponse|RedirectResponse
    {
        $carts->removeItem($request, $item);
        $quote = $carts->quote($request);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'quote' => $quote]);
        }

        return redirect()->route('samples.cart')->with('status', 'Sample removed.');
    }

    public function summary(Request $request, SampleCartService $carts): JsonResponse
    {
        $quote = $carts->quote($request);

        return response()->json([
            'ok' => true,
            'item_count' => $quote['item_count'],
            'total' => $quote['total'],
        ]);
    }
}
