<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    protected $fillable = [
        'payable_type',
        'payable_id',
        'transaction_id',
        'bill_number',
        'md5',
        'qr_string',
        'amount',
        'currency',
        'status',
        'expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

    /**
     * Mark payment as paid and activate the underlying payable (Subscription or ConferenceRegistration).
     */
    public function markAsPaid(): void
    {
        $this->update([
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $payable = $this->payable;

        if ($payable instanceof Subscription) {
            $payable->activateForOneYear();
        } elseif ($payable instanceof ConferenceRegistration) {
            $payable->markAsPaid();
        }
    }
}
