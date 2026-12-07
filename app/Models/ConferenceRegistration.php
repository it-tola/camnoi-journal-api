<?php

namespace App\Models;

use App\Enums\AttendanceMode;
use App\Enums\ParticipantCategory;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ConferenceRegistration extends Model
{
    protected $fillable = [
        'conference_id',
        'user_id',
        'submission_id',
        'full_name',
        'email',
        'institution',
        'country',
        'participant_category',
        'attendance_mode',
        'fee_amount',
        'payment_status',
        'privacy_consent',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'participant_category' => ParticipantCategory::class,
            'attendance_mode' => AttendanceMode::class,
            'fee_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'privacy_consent' => 'boolean',
            'registered_at' => 'datetime',
        ];
    }

    public function conference(): BelongsTo
    {
        return $this->belongsTo(Conference::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function markAsPaid(): void
    {
        $this->update([
            'payment_status' => PaymentStatus::Paid,
            'registered_at' => $this->registered_at ?? now(),
        ]);
    }
}
