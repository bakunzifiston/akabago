<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Identity\Models\User;
use App\Modules\People\Enums\Relationship;
use Database\Factories\GuardianshipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An adult's authority over a child, with fine-grained permission flags.
 *
 * @property Relationship $relationship
 */
final class Guardianship extends Model
{
    /** @use HasFactory<GuardianshipFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    /** @var list<string> */
    protected $fillable = [
        'learner_id', 'user_id', 'relationship', 'is_primary', 'can_view_progress', 'can_manage_profile',
        'can_consent', 'can_manage_caregivers', 'status', 'revoked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'relationship' => Relationship::class,
            'is_primary' => 'boolean', 'can_view_progress' => 'boolean', 'can_manage_profile' => 'boolean',
            'can_consent' => 'boolean', 'can_manage_caregivers' => 'boolean', 'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): GuardianshipFactory
    {
        return GuardianshipFactory::new();
    }

    /**
     * Guardianships that currently GRANT access. Active is not enough for an additional caregiver: while the
     * child's primary guardian is not an active account (suspended or deleted) every caregiver's access is
     * PAUSED. Authority is never transferred automatically; reactivating the primary guardian restores it,
     * and anything else needs a documented review by AkabaGO staff.
     *
     * @param  Builder<Guardianship>  $query
     * @return Builder<Guardianship>
     */
    public function scopeEffective(Builder $query): Builder
    {
        return $query->where('guardianships.status', self::STATUS_ACTIVE)->where(function (Builder $q): void {
            $q->where('guardianships.is_primary', true)->orWhereExists(function ($exists): void {
                $exists->selectRaw('1')->from('guardianships as primary_g')
                    ->join('users as primary_u', 'primary_u.id', '=', 'primary_g.user_id')
                    ->whereColumn('primary_g.learner_id', 'guardianships.learner_id')
                    ->where('primary_g.is_primary', true)->where('primary_g.status', self::STATUS_ACTIVE)
                    ->where('primary_u.status', 'active')->whereNull('primary_u.deleted_at');
            });
        });
    }

    /**
     * Active additional caregivers whose access is currently PAUSED because the primary guardian is not an active account.
     *
     * @param  Builder<Guardianship>  $query
     * @return Builder<Guardianship>
     */
    public function scopePaused(Builder $query): Builder
    {
        return $query->where('guardianships.status', self::STATUS_ACTIVE)->where('guardianships.is_primary', false)
            ->whereNotExists(function ($exists): void {
                $exists->selectRaw('1')->from('guardianships as primary_g')
                    ->join('users as primary_u', 'primary_u.id', '=', 'primary_g.user_id')
                    ->whereColumn('primary_g.learner_id', 'guardianships.learner_id')
                    ->where('primary_g.is_primary', true)->where('primary_g.status', self::STATUS_ACTIVE)
                    ->where('primary_u.status', 'active')->whereNull('primary_u.deleted_at');
            });
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
