<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryStatus;
use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Product;
use App\Services\EnquiryRecorder;
use App\Support\EnquiryLimit;
use App\Support\EnquirySpam;
use App\Support\FormResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnquiryController extends Controller
{
    public function __invoke(StoreEnquiryRequest $request, EnquiryRecorder $recorder): Response
    {
        if ($refusal = EnquiryLimit::refusal('enquiry')) {
            return $refusal;
        }

        $data = array_filter($request->safe()->only([
            'name', 'email', 'company_name', 'phone', 'message', 'product', 'quantity', 'dimensions', 'finish', 'destination', 'target_date',
        ]), filled(...));
        $productName = $data['product'] ?? '';
        $product = $productName !== ''
            ? Product::query()->where('name', $productName)->orWhere('slug', $productName)->first()
            : null;

        try {
            $enquiry = $recorder->record([
                ...$data,
                'inquiry_type' => 'contact',
                'status' => EnquirySpam::looksLikeSpam($data['name'], $request->subjectLine(), $data['message']) ? EnquiryStatus::Spam : EnquiryStatus::New,
                'subject' => $request->subjectLine(),
                'product_slug' => $product?->slug,
            ], $request->file('attachments', []));
        } catch (Throwable $exception) {
            report($exception);

            return FormResponse::make(false, FormResponse::NOT_SAVED, 500);
        }

        EnquiryLimit::count('enquiry');
        $recorder->notify($enquiry, new EnquiryReceived($enquiry));

        return FormResponse::make(true, $enquiry->confirmation());
    }
}
