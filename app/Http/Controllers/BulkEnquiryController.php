<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryStatus;
use App\Http\Requests\StoreBulkEnquiryRequest;
use App\Mail\EnquiryAdminReceived;
use App\Mail\EnquiryBuyerReceived;
use App\Models\Enquiry;
use App\Models\Product;
use App\Services\ReferenceGenerator;
use App\Support\EnquirySpam;
use App\Support\FormResponse;
use App\Support\OutboundMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BulkEnquiryController extends Controller
{
    public function store(StoreBulkEnquiryRequest $request, ReferenceGenerator $references): Response
    {
        $key = 'bulk-enquiry:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return FormResponse::make(false, 'Please wait 30 seconds before sending another request.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($key));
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

        $isSpam = EnquirySpam::looksLikeSpam($data['name'], $message, $requirements);

        $enquiry = Enquiry::query()->create([
            'reference' => $references->next('INQ'),
            'inquiry_type' => Enquiry::BULK,
            'status' => $isSpam ? EnquiryStatus::Spam : EnquiryStatus::New,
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
        ]);

        foreach ($request->file('attachments', []) as $file) {
            if ($file instanceof UploadedFile) {
                $path = $file->store(Enquiry::attachmentDirectory($enquiry->id));
                $enquiry->attachments()->create([
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize() ?: 0,
                ]);
            }
        }

        RateLimiter::hit($key, 30);

        defer(function () use ($enquiry, $isSpam): void {
            if ($isSpam || ! OutboundMail::canSend()) {
                return;
            }

            foreach ([
                [(string) config('mail.enquiry_address'), new EnquiryAdminReceived($enquiry)],
                [$enquiry->email, new EnquiryBuyerReceived($enquiry)],
            ] as [$address, $message]) {
                try {
                    Mail::to($address)->send($message);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });

        return FormResponse::make(true, 'Your inquiry has been received. Reference '.$enquiry->reference.'.');
    }
}
