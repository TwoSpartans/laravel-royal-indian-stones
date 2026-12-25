<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\ReferenceSequence;
use App\Models\SampleOrder;
use Illuminate\Support\Facades\DB;

class ReferenceGenerator
{
    public function next(string $prefix): string
    {
        $year = now()->format('Y');
        $normalized = strtoupper($prefix);
        $key = strtolower($normalized).'-'.$year;

        return DB::transaction(function () use ($normalized, $year, $key): string {
            $sequence = ReferenceSequence::query()->where('key', $key)->lockForUpdate()->first();
            if (! $sequence instanceof ReferenceSequence) {
                $sequence = ReferenceSequence::query()->create([
                    'key' => $key,
                    'next_number' => $this->nextAvailableNumber($normalized, $year),
                ]);
                $sequence = ReferenceSequence::query()->where('key', $key)->lockForUpdate()->firstOrFail();
            }

            $number = max((int) $sequence->next_number, $this->nextAvailableNumber($normalized, $year));
            $sequence->forceFill(['next_number' => $number + 1])->save();

            return sprintf('RIS-%s-%s-%05d', $normalized, $year, $number);
        });
    }

    private function nextAvailableNumber(string $prefix, string $year): int
    {
        $pattern = 'RIS-'.$prefix.'-'.$year.'-';
        $latest = $prefix === 'SMP'
            ? SampleOrder::query()->where('reference', 'like', $pattern.'%')->orderByDesc('reference')->value('reference')
            : Enquiry::query()->where('reference', 'like', $pattern.'%')->orderByDesc('reference')->value('reference');

        if (! is_string($latest) || $latest === '') {
            return 1;
        }

        return ((int) substr($latest, -5)) + 1;
    }
}
