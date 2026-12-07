<?php

namespace App\Enums;

enum AttendanceMode: string
{
    case Onsite = 'onsite';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Onsite => 'On-site in Phnom Penh',
            self::Online => 'Online',
        };
    }
}
