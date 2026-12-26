<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\SampleSetting;

/**
 * Fills the trade terms into a text that names them in braces, for example {port}. {samples} shows the sample shop terms.
 */
final class TradeTermText
{
    public const TERMS = ['minimum_order', 'container_quantity', 'time_to_port', 'payment_standard', 'payment_custom', 'port', 'inspection'];

    public static function fill(string $text): string
    {
        return strtr($text, self::values($text));
    }

    public static function fillHtml(string $html): string
    {
        return strtr($html, array_map(e(...), self::values($html)));
    }

    /**
     * @return array<string, string>
     */
    private static function values(string $text): array
    {
        $settings = CompanySetting::current();
        $values = [];
        foreach (self::TERMS as $term) {
            $values['{'.$term.'}'] = rtrim((string) $settings->{$term}, '. ');
        }

        if (str_contains($text, '{samples}')) {
            $values['{samples}'] = rtrim((new SampleOffer(SampleSetting::current()))->summary(), '. ');
        }

        return $values;
    }
}
