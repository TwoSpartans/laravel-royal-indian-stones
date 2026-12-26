<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryStatus;
use App\Http\Requests\StoreBulkEnquiryRequest;
use App\Mail\EnquiryAdminReceived;
use App\Models\Enquiry;
use App\Models\Product;
use App\Services\EnquiryRecorder;
use App\Support\EnquiryLimit;
use App\Support\EnquirySpam;
use App\Support\FormResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BulkEnquiryController extends Controller
{
    public function store(StoreBulkEnquiryRequest $request, EnquiryRecorder $recorder): Response
    {
        if ($refusal = EnquiryLimit::refusal('bulk-enquiry')) {
            return $refusal;
        }

        $data = $request->safe()->except(['attachments', 'website']);
        $product = null;
        if (! empty($data['product_slug'])) {
            $product = Product::query()->where('slug', $data['product_slug'])->first();
        } elseif (! empty($data['product'])) {
            $product = Product::query()->where('name', $data['product'])->orWhere('slug', $data['product'])->first();
        }

        $message = trim((string) ($data['message'] ?? ''));
        $requirements = trim((string) ($data['project_requirements'] ?? ''));
        if ($message === '') {
            $message = $requirements !== '' ? $requirements : 'Bulk and export quotation request.';
        }

        $attributes = [
            'inquiry_type' => Enquiry::BULK,
            'status' => EnquirySpam::looksLikeSpam($data['name'], $message, $requirements) ? EnquiryStatus::Spam : EnquiryStatus::New,
            'quotation_status' => 'not_started',
            'follow_up_status' => 'none',
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => 'Bulk & export quote'.($product ? ': '.$product->name : ''),
            'message' => $message,
            'product' => $product?->name ?? ($data['product'] ?? null),
            'product_slug' => $product?->slug,
            'quantity' => $data['quantity'] ?? null,
            'dimensions' => $data['dimensions'] ?? null,
            'finish' => $data['finish'] ?? null,
            'destination' => $data['destination'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'phone_country_code' => $data['phone_country_code'] ?? null,
            'phone' => $data['phone'] ?? null,
            'product_form' => $data['product_form'] ?? null,
            'thickness' => $data['thickness'] ?? null,
            'size_grade' => $data['size_grade'] ?? null,
            'quantity_unit' => $data['quantity_unit'] ?? null,
            'destination_port' => $data['destination_port'] ?? null,
            'project_requirements' => $requirements !== '' ? $requirements : null,
            'target_date' => $data['target_date'] ?? null,
        ];

        try {
            $enquiry = $recorder->record($attributes, $request->file('attachments', []));
        } catch (Throwable $exception) {
            report($exception);

            return FormResponse::make(false, FormResponse::NOT_SAVED, 500);
        }

        EnquiryLimit::count('bulk-enquiry');
        $recorder->notify($enquiry, new EnquiryAdminReceived($enquiry));

        return FormResponse::make(true, $enquiry->confirmation());
    }
}
