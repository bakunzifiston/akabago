<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Support\Database\HasPublicId;
use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * An adult account. Children never have accounts: they are adult-managed learner profiles (Phase 2B).
 *
 * A user's power comes from three places and never from one flag on this table:
 *   - platform roles  (user_platform_roles)
 *   - school roles    (school_memberships, see the Schools module)
 *   - guardianship    (guardianships, Phase 2B)
 */
#[Hidden(['password', 'remember_token', 'pin_hash', 'two_factor_secret', 'two_factor_recovery_codes'])]
final class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'phone', 'password', 'locale', 'status'];

    /** @var list<string>|null */
    private ?array $platformRoleCache = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /** @return HasMany<PlatformRoleAssignment, $this> */
    public function platformRoleAssignments(): HasMany
    {
        return $this->hasMany(PlatformRoleAssignment::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasPlatformRole(PlatformRole ...$roles): bool
    {
        $held = $this->platformRoleValues();

        foreach ($roles as $role) {
            if (in_array($role->value, $held, true)) {
                return true;
            }
        }

        return false;
    }

    /** Super administrator or platform administrator. */
    public function isPlatformStaff(): bool
    {
        return $this->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin);
    }

    public function forgetCachedRoles(): void
    {
        $this->platformRoleCache = null;
    }

    /** @return list<string> */
    private function platformRoleValues(): array
    {
        if ($this->platformRoleCache === null) {
            // Querying (not lazy-loading a relation) keeps this safe under strict model mode.
            $this->platformRoleCache = $this->platformRoleAssignments()->pluck('role')
                ->map(fn ($role): string => $role instanceof PlatformRole ? $role->value : (string) $role)
                ->all();
        }

        return $this->platformRoleCache;
    }

    /** INTERFACE language for emails (queued mail has no request to read it from). Unsupported values are ignored. */
    public function preferredLocale(): ?string
    {
        $locale = (string) $this->locale;

        return $locale !== '' && app(LanguageRegistry::class)->supports(LanguageRole::Interface, $locale) ? $locale : null;
    }

    /** @param  string  $token */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
