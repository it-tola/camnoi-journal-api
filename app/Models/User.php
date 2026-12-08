<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'institution_id',
        'name',
        'email',
        'orcid',
        'department',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'submitter_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function conferenceRegistrations(): HasMany
    {
        return $this->hasMany(ConferenceRegistration::class);
    }

    /**
     * Check if the user (or their institution) holds an active paid 1-year submission subscription ($1 or $5).
     */
    public function hasActiveSubscription(): bool
    {
        $paidPlans = [SubscriptionPlan::Professional, SubscriptionPlan::Institutional];

        $hasDirect = $this->subscriptions()
            ->active()
            ->whereIn('plan', $paidPlans)
            ->exists();

        if ($hasDirect) {
            return true;
        }

        if ($this->institution_id !== null) {
            return Subscription::query()
                ->where('institution_id', $this->institution_id)
                ->whereIn('plan', $paidPlans)
                ->active()
                ->exists();
        }

        return false;
    }

    public function isEditorialStaff(): bool
    {
        return in_array($this->role, [UserRole::Editor, UserRole::Admin], true);
    }
}
