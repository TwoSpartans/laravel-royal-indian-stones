<?php

namespace App\Http\Controllers;

use App\Models\SampleOrder;
use App\Support\SampleOrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SampleOrderTrackingController extends Controller
{
    public function create(): View
    {
        return view('samples.track', [
            'order' => null,
            'active' => 'samples',
            'title' => 'Track a sample order | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ]);
    }

    public function show(Request $request, SampleOrderAccess $access): View|RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:190'],
        ]);

        $order = SampleOrder::query()
            ->with('items')
            ->where('reference', strtoupper(trim($data['reference'])))
            ->whereRaw('lower(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if (! $order instanceof SampleOrder) {
            return back()->withErrors(['reference' => 'No sample order matches that reference and email.'])->withInput();
        }

        $access->remember($request, $order);

        return view('samples.track', [
            'order' => $order,
            'active' => 'samples',
            'title' => 'Sample order '.$order->reference.' | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ]);
    }
}
