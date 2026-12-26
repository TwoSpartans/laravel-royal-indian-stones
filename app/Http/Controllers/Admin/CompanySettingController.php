<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.company.edit', ['settings' => CompanySetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_statement' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+(?:[\s()-]*\d){8,15}$/'],
            'contact_hours' => ['nullable', 'string', 'max:255'],
            'map_url' => ['nullable', 'url:https', 'max:500'],
            'reply_time' => ['nullable', 'string', 'max:255'],
            'minimum_order' => ['required', 'string', 'max:255'],
            'container_quantity' => ['required', 'string', 'max:255'],
            'time_to_port' => ['required', 'string', 'max:255'],
            'payment_standard' => ['required', 'string', 'max:255'],
            'payment_custom' => ['required', 'string', 'max:255'],
            'port' => ['required', 'string', 'max:255'],
            'inspection' => ['required', 'string', 'max:255'],
            'registrations' => ['nullable', 'array', 'max:20'],
            'registrations.*.name' => ['nullable', 'required_with:registrations.*.meaning,registrations.*.number', 'string', 'max:120'],
            'registrations.*.meaning' => ['nullable', 'string', 'max:255'],
            'registrations.*.number' => ['nullable', 'string', 'max:60'],
        ], [
            'phone.regex' => 'Start the phone number with + and the country code, for example +91 876 987 3114.',
            'registrations.*.name.required_with' => 'Name the registration, or empty the whole row.',
        ]);

        if (array_key_exists('registrations', $data)) {
            $data['registrations'] = collect($data['registrations'])
                ->filter(fn (array $registration): bool => filled($registration['name'] ?? null))
                ->map(fn (array $registration): array => [
                    'name' => $registration['name'],
                    'meaning' => (string) ($registration['meaning'] ?? ''),
                    'number' => (string) ($registration['number'] ?? ''),
                ])
                ->values()
                ->all();
        }

        CompanySetting::current()->fill($data)->save();

        return redirect()->route('admin.company.edit')->with('status', 'Company details and trade terms saved.');
    }
}
