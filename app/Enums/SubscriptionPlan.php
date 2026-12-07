<?php

namespace App\Enums;

enum SubscriptionPlan: string
{
    case Basic = 'basic';
    case Professional = 'professional';
    case Institutional = 'institutional';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Basic',
            self::Professional => 'Professional (1 Year)',
            self::Institutional => 'Institutional (1 Year)',
        };
    }

    public function priceUsd(): float
    {
        return match ($this) {
            self::Basic => 0.00,
            self::Professional => 12.00,
            self::Institutional => 60.00,
        };
    }

    public function durationYears(): int
    {
        return 1;
    }

    public function requiresPayment(): bool
    {
        return $this->priceUsd() > 0;
    }
}
