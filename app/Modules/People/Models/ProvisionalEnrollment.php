<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Schools\Models\SchoolClass;
use App\Support\Database\HasPublicId;
use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school's intent to enrol a child BEFORE any child information exists in AkabaGO.
 *
 * It holds the class, an opaque reference code and the guardian's contact. It must never gain a
 * column that describes the child: a test enforces the exact column list. The guardian enters the
 * child's details themselves, after consenting (see ActivateLearner).
 */
final class ProvisionalEnrollment extends Model
{
    use BelongsToSchool, HasPublicId;

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACTIVATED = 'activated';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /** The ONLY columns this table may ever have. Guarded by ProvisionalEnrollmentSchemaTest. */
    public const ALLOWED_COLUMNS = [
        'id', 'public_id', 'school_id', 'school_class_id', 'reference_code', 'guardian_email', 'guardian_email_hash',
        'token_hash', 'status', 'invited_by_membership_id', 'expires_at', 'activated_learner_id', 'activated_at',
        'closed_at', 'created_at', 'updated_at',
    ];

    /** @var list<string> */
    protected $fillable = [
        'school_id', 'school_class_id', 'reference_code', 'guardian_email', 'guardian_email_hash', 'token_hash',
        'status', 'invited_by_membership_id', 'expires_at', 'activated_learner_id', 'activated_at', 'closed_at',
    ];

    /** @var list<string> */
    protected $hidden = ['token_hash', 'guardian_email_hash'];

    /** @return array{guardian_email: 'encrypted', expires_at: 'datetime', activated_at: 'datetime', closed_at: 'datetime'} */
    protected function casts(): array
    {
        return ['guardian_email' => 'encrypted', 'expires_at' => 'datetime', 'activated_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_INVITED && $this->expires_at->isFuture();
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @param  Builder<ProvisionalEnrollment>  $query
     * @return Builder<ProvisionalEnrollment>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_INVITED)->where('expires_at', '>', now());
    }

    /** "ja***@example.rw": enough for staff to recognise, not enough to harvest. */
    public function maskedEmail(): string
    {
        $email = (string) $this->guardian_email;
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return $domain === '' ? '***' : mb_substr($local, 0, 2).'***@'.$domain;
    }
}
