<?php

namespace App\Services\RichContent;

/**
 * Turns a YouTube or Vimeo address into a player address that sets no cookies before play.
 */
final class VideoAddress
{
    public static function player(?string $url): ?string
    {
        $parts = parse_url(trim((string) $url));
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = preg_replace('/^(www|m|music)\./', '', strtolower($parts['host'] ?? '')) ?? '';
        $path = trim($parts['path'] ?? '', '/');
        parse_str($parts['query'] ?? '', $query);

        return match ($host) {
            'youtu.be' => self::youtube(explode('/', $path)[0]),
            'youtube.com', 'youtube-nocookie.com' => self::youtube(self::youtubeId($path, $query)),
            'vimeo.com', 'player.vimeo.com' => self::vimeo($path, $query),
            default => null,
        };
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    private static function youtubeId(string $path, array $query): string
    {
        if ($path === 'watch') {
            return is_string($query['v'] ?? null) ? $query['v'] : '';
        }
        if (preg_match('#^(?:embed|shorts|live)/([^/]+)#', $path, $match) === 1) {
            return $match[1];
        }

        return '';
    }

    private static function youtube(string $id): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1
            ? 'https://www.youtube-nocookie.com/embed/'.$id
            : null;
    }

    /**
     * An unlisted Vimeo film carries a second code, without which it does not play.
     *
     * @param  array<array-key, mixed>  $query
     */
    private static function vimeo(string $path, array $query): ?string
    {
        if (preg_match('#^(?:video/)?(\d{6,12})(?:/([a-f0-9]{6,20}))?$#i', $path, $match) !== 1) {
            return null;
        }
        $code = $match[2] ?? (is_string($query['h'] ?? null) ? $query['h'] : '');

        return 'https://player.vimeo.com/video/'.$match[1].'?dnt=1'
            .(preg_match('/^[a-f0-9]{6,20}$/i', $code) === 1 ? '&h='.$code : '');
    }
}
