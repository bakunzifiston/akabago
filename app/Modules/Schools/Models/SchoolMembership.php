<?php

declare(strict_types=1);

namespace App\Modules\Schools\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use Database\Factories\SchoolMembershipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MembershipType $type
 *
 * A user's staff role at a school. Deliberately NOT school-scoped: it is the link that DECIDES which
 * school a user may act for. Access to it is controlled by policies and {@see MembershipResolver}.
 */
final class SchoolMembership extends Model
{
    /** @use HasFactory<SchoolMembershipFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    /** @var list<string> */
    protected $fillable = ['school_id', 'user_id', 'type', 'status', 'started_on', 'ended_on', 'staff_number'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => MembershipType::class, 'started_on' => 'date', 'ended_on' => 'date'];
    }

    protected static function newFactory(): SchoolMembershipFactory
    {
        return SchoolMembershipFactory::new();
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Memberships that currently grant access: status active, started, not ended.
     *
     * @param  Builder<SchoolMembership>  $query
     * @return Builder<SchoolMembership>
     */
    public function scopeInForce(Builder $query): Builder
    {
        $today = now(config('akabago.display_timezone'))->toDateString();

        return $query->where('status', self::STATUS_ACTIVE)
            ->whereDate('started_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $today));
    }
}
