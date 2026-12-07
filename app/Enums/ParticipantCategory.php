<?php

namespace App\Enums;

enum ParticipantCategory: string
{
    case Student = 'student';
    case Academic = 'academic';
    case Industry = 'industry';
    case OnlineParticipant = 'online_participant';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Academic => 'Academic',
            self::Industry => 'Industry',
            self::OnlineParticipant => 'Online participant',
        };
    }

    public function feeUsd(): float
    {
        return match ($this) {
            self::Student => 50.00,
            self::Academic => 100.00,
            self::Industry => 150.00,
            self::OnlineParticipant => 30.00,
        };
    }
}
