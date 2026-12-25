<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNewsletterRequest;
use App\Models\NewsletterSubscriber;
use App\Support\FormResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NewsletterUnsubscribeController extends Controller
{
    public function show(): View
    {
        return view('newsletter-unsubscribe', [
            'active' => '',
            'title' => 'Unsubscribe from our newsletter | Royal Indian Stones',
            'description' => 'Stop receiving the Royal Indian Stones newsletter.',
            'robots' => 'noindex',
        ]);
    }

    /**
     * The answer is the same whether or not the address was on the list, so nobody can use this page
     * to find out who subscribes.
     */
    public function destroy(StoreNewsletterRequest $request): Response
    {
        $key = 'newsletter-unsubscribe:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return FormResponse::make(false, 'Please wait a minute before trying again.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($key));
        }
        RateLimiter::hit($key, 60);

        $email = strtolower((string) $request->validated('email_address'));
        NewsletterSubscriber::query()->whereRaw('lower(email) = ?', [$email])->delete();

        return FormResponse::make(true, 'You are unsubscribed. If this address was on our newsletter list, it has been removed.');
    }
}
