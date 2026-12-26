<?php

namespace App\Support;

/**
 * Spots enquiries written by spam bots, so the site does not email their text.
 * The checks are strict on purpose: a missed spam message costs less than a missed buyer.
 */
class EnquirySpam
{
    private const MAX_LINKED_WEBSITES = 2;

    /**
     * Whole words only. Leave out words a stone buyer could use, such as "casino" for a casino hotel.
     */
    private const PHRASES = [
        'seo services?',
        'seo packages?',
        'backlinks?',
        'link building services?',
        'guest blog posts?',
        'rank your (?:web)?site',
        'first page of google',
        'increase your (?:web)?site traffic',
        'contact forms? mailing',
        'online casino',
        'casino bonus',
        'sports betting',
        'crypto investment',
        'bitcoin investment',
        'forex trading',
        'payday loans?',
        'adult dating',
        'viagra',
        'cialis',
    ];

    public static function looksLikeSpam(string $name, string ...$texts): bool
    {
        $text = implode("\n", $texts);

        return self::linkedWebsites($name) !== []
            || count(self::linkedWebsites($text)) > self::MAX_LINKED_WEBSITES
            || preg_match('~<a\s[^>]*href|\[url[=\]]~i', $text) === 1
            || preg_match('~\b(?:'.implode('|', self::PHRASES).')\b~i', $text) === 1;
    }

    /**
     * Other websites linked in the text, each counted once.
     *
     * @return list<string>
     */
    private static function linkedWebsites(string $text): array
    {
        preg_match_all('~(?:https?://|\bwww\.)[a-z0-9.-]+~i', $text, $matches);
        $websites = array_map(self::website(...), $matches[0]);

        return array_values(array_diff(array_unique($websites), [self::website((string) config('app.url'))]));
    }

    private static function website(string $address): string
    {
        $host = preg_replace('~^https?://~', '', strtolower($address));

        return rtrim(preg_replace('~^www\.|[:/].*$~', '', $host), '.');
    }
}
