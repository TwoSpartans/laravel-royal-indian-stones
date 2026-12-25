<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits how often one visitor can send enquiries: one every 30 seconds on each form, and ten an hour on all forms.
 */
class EnquiryLimit
{
    private const PER_HOUR = 10;

    public static function refusal(string $form): ?Response
    {
        $recent = self::recentKey($form);
        if (RateLimiter::tooManyAttempts($recent, 1)) {
            return FormResponse::make(false, 'Please wait 30 seconds before sending another request.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($recent));
        }

        $hourly = self::hourlyKey();
        if (RateLimiter::tooManyAttempts($hourly, self::PER_HOUR)) {
            return FormResponse::make(false, 'You have sent several enquiries in the last hour. Please try again later, or email info@royalindianstones.com.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($hourly));
        }

        return null;
    }

    public static function count(string $form): void
    {
        RateLimiter::hit(self::recentKey($form), 30);
        RateLimiter::hit(self::hourlyKey(), 3600);
    }

    private static function recentKey(string $form): string
    {
        return $form.':'.request()->ip();
    }

    private static function hourlyKey(): string
    {
        return 'enquiries-hourly:'.request()->ip();
    }
}
