<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case NotStarted = 'not_started';
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::Preparing => 'Preparing',
            self::Sent => 'Sent',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
        };
    }
}
