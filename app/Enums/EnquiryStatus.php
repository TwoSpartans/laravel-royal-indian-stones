<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case InReview = 'in_review';
    case Quoted = 'quoted';
    case FollowUp = 'follow_up';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InReview => 'In review',
            self::Quoted => 'Quoted',
            self::FollowUp => 'Follow-up',
            self::Closed => 'Closed',
        };
    }
}
