<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SampleSetting;
use App\Models\SampleSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SampleSizeController extends Controller
{
    public function index(): View
    {
        return view('admin.samples.sizes', [
            'sizes' => SampleSize::query()->orderBy('position')->orderBy('id')->get(),
            'settings' => SampleSetting::current(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $size = SampleSize::query()->create([
            ...$this->validated($request),
            'position' => (int) SampleSize::query()->max('position') + 1,
        ]);

        return redirect()->route('admin.sample-sizes.index')->with('status', $size->dimensions.' added.');
    }

    public function update(Request $request, SampleSize $sampleSize): RedirectResponse
    {
        $sampleSize->update($this->validated($request, $sampleSize));

        return redirect()->route('admin.sample-sizes.index')->with('status', $sampleSize->dimensions.' saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?SampleSize $size = null): array
    {
        $bag = $size === null ? 'newSize' : 'size'.$size->id;
        $priceRule = $request->boolean('is_available') ? 'required' : 'nullable';
        $data = $request->validateWithBag($bag, [
            'dimensions' => ['required', 'string', 'max:60', Rule::unique(SampleSize::class, 'dimensions')->ignore($size)],
            'first_price' => [$priceRule, 'numeric', 'min:0.01', 'max:99999'],
            'additional_price' => [$priceRule, 'numeric', 'min:0.01', 'max:99999'],
        ], [
            'dimensions.required' => 'Enter the size, such as 30 × 30 cm.',
            'dimensions.unique' => 'That size is already in the list.',
            'first_price.required' => 'Enter the price of the first sample before customers can order this size.',
            'additional_price.required' => 'Enter the price of each additional sample before customers can order this size.',
        ]);

        return [
            'dimensions' => $data['dimensions'],
            'first_price' => $data['first_price'] ?? null,
            'additional_price' => $data['additional_price'] ?? null,
            'is_available' => $request->boolean('is_available'),
        ];
    }
}
