<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case InReview = 'in_review';
    case Quoted = 'quoted';
    case FollowUp = 'follow_up';
    case Closed = 'closed';
    case Spam = 'spam';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InReview => 'In review',
            self::Quoted => 'Quoted',
            self::FollowUp => 'Follow-up',
            self::Closed => 'Closed',
            self::Spam => 'Spam',
        };
    }
}
