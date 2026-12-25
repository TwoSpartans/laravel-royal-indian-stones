<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CatalogueIndex
{
    private const CACHE_KEY = 'catalogue.index';

    /**
     * The product list the public catalogue and search load, read from the database.
     */
    public static function json(): string
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), self::build(...));
    }

    public static function write(): void
    {
        DB::afterCommit(fn (): bool => Cache::forget(self::CACHE_KEY));
        if (app()->runningUnitTests()) {
            return;
        }
        $directory = public_path('assets/data');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents(
            $directory.DIRECTORY_SEPARATOR.'products.json',
            self::build()."\n"
        );
    }

    private static function build(): string
    {
        return Product::query()
            ->with(['category', 'images'])
            ->published()
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => $product->toCatalogueArray())
            ->values()
            ->toJson(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
