<?php

namespace App\Enums;

enum FollowUpStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Replied = 'replied';
    case Scheduled = 'scheduled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::None => 'None',
            self::Pending => 'Pending',
            self::Replied => 'Replied',
            self::Scheduled => 'Scheduled',
            self::Closed => 'Closed',
        };
    }
}
