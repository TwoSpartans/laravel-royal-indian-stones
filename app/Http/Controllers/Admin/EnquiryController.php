<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(): View
    {
        return view('admin.enquiries', [
            'enquiries' => Enquiry::query()
                ->where(function ($query): void {
                    $query->where('inquiry_type', 'contact')->orWhereNull('inquiry_type');
                })
                ->latest()
                ->get(),
        ]);
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return redirect()->route('admin.enquiries')->with('status', 'Enquiry deleted.');
    }
}
