<?php

namespace App\Http\Controllers;

use App\Services\SampleCartService;
use App\Services\SampleCatalogue;
use App\Services\SampleConfiguration;
use App\Support\SampleOffer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SamplePageController extends Controller
{
    /**
     * The first step: choose stones, sizes and finishes.
     */
    public function index(Request $request, SampleCatalogue $catalogue, SampleConfiguration $configuration, SampleCartService $carts): View
    {
        $filters = [];
        foreach (['q', 'type', 'colour', 'finish'] as $name) {
            $filters[$name] = mb_substr(trim($request->string($name)->toString()), 0, 120);
        }
        $filtered = implode('', $filters) !== '';

        return view('samples.index', [
            ...$catalogue->browse($filters, $request->integer('page', 1), route('samples.index')),
            'filters' => $filters,
            'filtered' => $filtered,
            'offer' => new SampleOffer($configuration->settings()),
            'quote' => $carts->quote($request),
            'active' => 'samples',
            'title' => 'Order Stone Samples | Royal Indian Stones',
            'description' => 'Order samples of Indian sandstone, marble, granite, slate, limestone and pebbles. Choose the size and finish, and see the stone before you buy.',
            'robots' => $filtered || $request->has('page') ? 'noindex,follow' : null,
            'canonical' => route('samples.index'),
        ]);
    }
}
