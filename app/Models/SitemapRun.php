<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sitemap_group', 'trigger', 'status', 'url_count', 'image_count', 'message', 'started_at', 'finished_at'])]
class SitemapRun extends Model
{
    /**
     * What started this update, in words an administrator understands.
     */
    public function startedBy(): string
    {
        return match ($this->trigger) {
            'manual' => 'Started by hand',
            'event' => 'After a change',
            'schedule' => 'Daily check',
            'request' => 'First visit',
            default => (string) $this->trigger,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
