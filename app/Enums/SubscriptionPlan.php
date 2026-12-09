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
            self::Basic => 'Basic (Reader)',
            self::Professional => 'Researcher ($1 / Year)',
            self::Institutional => 'Institutional ($5 / Year)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Basic => 'Basic',
            self::Professional => 'Researcher',
            self::Institutional => 'Institutional',
        };
    }

    public function priceUsd(): float
    {
        return match ($this) {
            self::Basic => 0.00,
            self::Professional => 1.00,
            self::Institutional => 5.00,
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

    /**
     * Only paid 1-year plans ($1 Researcher / $5 Institutional) unlock paper submission.
     */
    public function canSubmitPapers(): bool
    {
        return match ($this) {
            self::Basic => false,
            self::Professional, self::Institutional => true,
        };
    }
}
