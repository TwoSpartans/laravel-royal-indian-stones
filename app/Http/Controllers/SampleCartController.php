<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSampleCartItemRequest;
use App\Models\SampleCartItem;
use App\Services\SampleCartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SampleCartController extends Controller
{
    public function __construct(private SampleCartService $carts) {}

    public function store(StoreSampleCartItemRequest $request): JsonResponse|RedirectResponse
    {
        $items = $this->carts->addMany($request, $request->validated());

        return $this->respond($request, count($items) === 1 ? 'Added to your samples.' : 'All added to your samples.');
    }

    /**
     * The real change to the order total, before anything is added.
     */
    public function preview(StoreSampleCartItemRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, ...$this->carts->preview($request, $request->validated())]);
    }

    public function update(Request $request, SampleCartItem $item): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.SampleCartService::MAX_QUANTITY],
            'weight_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
        ], [
            'quantity' => 'Choose between 1 and '.SampleCartService::MAX_QUANTITY.' samples of each finish.',
            'weight_kg' => 'Choose a valid sample weight.',
        ]);
        $this->carts->updateItem($request, $item, $data);

        return $this->respond($request, 'Your samples are updated.');
    }

    public function destroy(Request $request, SampleCartItem $item): JsonResponse|RedirectResponse
    {
        $this->carts->removeItem($request, $item);

        return $this->respond($request, 'Sample removed.');
    }

    public function summary(Request $request): JsonResponse
    {
        $quote = $this->carts->quote($request);

        return response()->json([
            'ok' => true,
            'item_count' => $quote['item_count'],
            'total' => $quote['total'],
        ]);
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('samples.index')->with('status', $message);
        }

        $quote = $this->carts->quote($request);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'quote' => $quote,
            'selection' => view('samples.partials.selection', ['quote' => $quote])->render(),
        ]);
    }
}
