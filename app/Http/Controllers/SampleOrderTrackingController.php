<?php

namespace App\Http\Controllers;

use App\Models\SampleOrder;
use App\Support\SampleOrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SampleOrderTrackingController extends Controller
{
    public function create(Request $request): View
    {
        return view('samples.track', [
            'order' => null,
            'reference' => mb_substr(trim($request->string('reference')->toString()), 0, 40),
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
        ], [
            'reference.required' => 'Enter your order reference. It starts with RIS-SMP.',
            'email.required' => 'Enter the email address used for the order.',
            'email.email' => 'Enter an email address like name@example.com.',
        ]);

        $order = SampleOrder::query()
            ->where('reference', strtoupper(trim($data['reference'])))
            ->whereRaw('lower(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if (! $order instanceof SampleOrder) {
            return back()->withErrors(['reference' => 'No sample order matches that reference and email. Check both and try again.'])->withInput();
        }

        $access->remember($request, $order);

        return view('samples.track', [
            'order' => $order,
            'reference' => $order->reference,
            'active' => 'samples',
            'title' => 'Sample order '.$order->reference.' | Royal Indian Stones',
            'robots' => 'noindex,nofollow',
        ]);
    }
}
