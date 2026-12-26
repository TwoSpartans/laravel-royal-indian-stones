<?php

namespace App\Support;

/**
 * The readable words of a story, without its markup, used by the blog search.
 */
final class StoryText
{
    /**
     * Block settings that hold words a reader can see.
     *
     * @var list<string>
     */
    private const READABLE = ['text', 'heading', 'body', 'title', 'caption', 'credit', 'summary', 'label', 'value', 'source', 'buttonText'];

    public static function from(?string $source, ?string $body, mixed $document): string
    {
        $text = $source === 'studio'
            ? self::words($document)
            : html_entity_decode(strip_tags(str_replace('<', ' <', (string) $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private static function words(mixed $node): string
    {
        if (! is_array($node)) {
            return '';
        }

        $text = '';
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $nested = self::words($value);
                $text .= is_int($key) && isset($value['text']) ? $nested : ' '.$nested.' ';
            } elseif (is_string($value) && in_array($key, self::READABLE, true)) {
                $text .= $key === 'text' ? $value : ' '.$value;
            }
        }

        return $text;
    }
}
