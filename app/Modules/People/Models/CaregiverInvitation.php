<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\AcceptCaregiverInvitation;
use App\Modules\People\Enums\Relationship;
use App\Support\Database\HasPublicId;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Relationship $relationship
 * @property CarbonImmutable|Carbon $expires_at
 *
 * One adult inviting another to help look after one child. The invited adult gets LIMITED access: they can see
 * the profile and practice, nothing more (see {@see AcceptCaregiverInvitation}).
 */
final class CaregiverInvitation extends Model
{
    use HasPublicId;

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const VALID_DAYS = 7;

    public const MAX_ADULTS_PER_CHILD = 5;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'invited_by_user_id', 'email', 'email_hash', 'token_hash', 'relationship', 'status', 'expires_at', 'accepted_by_user_id', 'closed_at'];

    /** @var list<string> */
    protected $hidden = ['token_hash', 'email_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['email' => 'encrypted', 'relationship' => Relationship::class, 'expires_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_INVITED && $this->expires_at->isFuture();
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    /** The address is erased once it has done its job. The hash is made unique per row so it points at nobody. */
    public function close(string $status, ?int $acceptedBy = null): void
    {
        $this->forceFill([
            'status' => $status, 'closed_at' => now(), 'accepted_by_user_id' => $acceptedBy,
            'email' => '[removed]', 'email_hash' => hash('sha256', $this->public_id),
        ])->save();
    }
}
