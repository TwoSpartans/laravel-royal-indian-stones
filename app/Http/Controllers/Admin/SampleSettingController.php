<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SampleCountry;
use App\Models\SampleSetting;
use App\Support\SampleDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SampleSettingController extends Controller
{
    public function edit(): View
    {
        SampleDefaults::ensure();

        return view('admin.samples.settings', [
            'settings' => SampleSetting::current(),
            'countries' => SampleCountry::query()->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'standard_first_price' => ['required', 'numeric', 'min:0'],
            'standard_additional_price' => ['required', 'numeric', 'min:0'],
            'standard_sample_dimensions' => ['required', 'string', 'max:120'],
            'weight_base_kg' => ['required', 'numeric', 'min:0.1'],
            'weight_base_price' => ['required', 'numeric', 'min:0'],
            'weight_additional_price_per_kg' => ['required', 'numeric', 'min:0'],
            'weight_increment_kg' => ['required', 'numeric', 'min:0.1'],
            'weight_max_kg' => ['required', 'numeric', 'min:0.1'],
            'combine_matching_weight_rules' => ['sometimes', 'boolean'],
            'shipping_is_free' => ['sometimes', 'boolean'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
            'dispatch_time' => ['nullable', 'string', 'max:120'],
            'refund_note' => ['nullable', 'string', 'max:255'],
            'variation_disclaimer' => ['nullable', 'string', 'max:1000'],
            'weight_piece_disclaimer' => ['nullable', 'string', 'max:1000'],
            'supported_countries' => ['nullable', 'array'],
            'supported_countries.*' => ['string', 'size:2'],
        ]);

        SampleSetting::current()->fill([
            ...$data,
            'combine_matching_weight_rules' => $request->boolean('combine_matching_weight_rules'),
            'shipping_is_free' => $request->boolean('shipping_is_free'),
            'shipping_amount' => $request->boolean('shipping_is_free') ? 0 : (float) ($data['shipping_amount'] ?? 0),
        ])->save();

        $supported = collect($data['supported_countries'] ?? [])->map(fn ($iso) => strtoupper($iso))->all();
        SampleCountry::query()->each(function (SampleCountry $country) use ($supported): void {
            $country->forceFill(['is_supported' => in_array($country->iso2, $supported, true)])->save();
        });

        return back()->with('status', 'Sample settings saved.');
    }
}
