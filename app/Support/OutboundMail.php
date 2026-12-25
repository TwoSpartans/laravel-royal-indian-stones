<?php

namespace App\Support;

class OutboundMail
{
    public static function canSend(): bool
    {
        if (config('mail.default') !== 'smtp') {
            return true;
        }

        return filled(config('mail.mailers.smtp.password'));
    }
}
