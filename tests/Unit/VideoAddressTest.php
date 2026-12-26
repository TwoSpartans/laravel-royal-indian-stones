<?php

namespace Tests\Unit;

use App\Services\RichContent\VideoAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoAddressTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function addresses(): array
    {
        return [
            'youtube page' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'short youtube link' => ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'vimeo page' => ['https://vimeo.com/123456789', 'https://player.vimeo.com/video/123456789?dnt=1'],
            'unlisted vimeo film' => ['https://vimeo.com/123456789/abcdef1234', 'https://player.vimeo.com/video/123456789?dnt=1&h=abcdef1234'],
            'another website' => ['https://example.test/watch?v=dQw4w9WgXcQ', null],
            'look-alike host' => ['https://youtube.com.example.test/watch?v=dQw4w9WgXcQ', null],
            'broken video code' => ['https://www.youtube.com/watch?v="><script>', null],
            'script address' => ['javascript:alert(1)', null],
            'nothing' => [null, null],
        ];
    }

    #[DataProvider('addresses')]
    public function test_only_youtube_and_vimeo_addresses_become_a_player(?string $address, ?string $player): void
    {
        $this->assertSame($player, VideoAddress::player($address));
    }
}
