<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo on the Applications page. A client project is public only after the client gave permission.
 */
#[Fillable([
    'title', 'image', 'lightbox', 'alt', 'caption', 'srcset', 'width', 'height', 'position',
    'is_published', 'is_client_project', 'client_permission_received', 'stone', 'finish', 'area', 'country', 'year',
])]
class Project extends Model
{
    /**
     * @var array<string, string>
     */
    public const CLIENT_DETAILS = ['stone' => 'Stone', 'finish' => 'Finish', 'area' => 'Area', 'country' => 'Country', 'year' => 'Year'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'is_client_project' => 'boolean', 'client_permission_received' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $query): Builder => $query->where('is_client_project', false)->orWhere('client_permission_received', true));
    }

    /**
     * The details of a client project that may be shown, without empty ones.
     *
     * @return array<string, string>
     */
    public function clientDetails(): array
    {
        if (! $this->is_client_project || ! $this->client_permission_received) {
            return [];
        }

        return collect(self::CLIENT_DETAILS)
            ->mapWithKeys(fn (string $label, string $field): array => [$label => (string) $this->{$field}])
            ->filter()
            ->all();
    }
}
