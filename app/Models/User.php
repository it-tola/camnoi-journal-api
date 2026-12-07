<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole as UserRoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['given_name', 'family_name', 'email', 'orcid', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Normalize email addresses to lowercase for consistent lookup and uniqueness.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => mb_strtolower(trim($value)),
        );
    }

    /**
     * Get the user's full display name.
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim("{$this->given_name} {$this->family_name}"),
        );
    }

    /**
     * @return HasMany<UserRole, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    /**
     * @return HasMany<Manuscript, $this>
     */
    public function submittedManuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class, 'submitter_id');
    }

    /**
     * @return HasMany<ManuscriptAuthor, $this>
     */
    public function authoredManuscripts(): HasMany
    {
        return $this->hasMany(ManuscriptAuthor::class, 'user_id');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    /**
     * Determine whether the user holds the given role.
     */
    public function hasRole(UserRoleEnum|string $role): bool
    {
        $roleValue = $role instanceof UserRoleEnum ? $role->value : $role;

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(
                fn (UserRole $userRole): bool => ($userRole->role instanceof UserRoleEnum ? $userRole->role->value : $userRole->role) === $roleValue
            );
        }

        return $this->roles()->where('role', $roleValue)->exists();
    }

    /**
     * Assign a role to the user if not already assigned.
     */
    public function assignRole(UserRoleEnum|string $role): void
    {
        $roleValue = $role instanceof UserRoleEnum ? $role->value : $role;

        $this->roles()->firstOrCreate(['role' => $roleValue]);
    }
}
