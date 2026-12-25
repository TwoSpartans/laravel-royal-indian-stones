<?php

namespace App\Enums;

enum SampleMode: string
{
    case Standard = 'standard';
    case Weight = 'weight';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard sample',
            self::Weight => 'Weight-based sample',
            self::Disabled => 'Samples disabled',
        };
    }
}
