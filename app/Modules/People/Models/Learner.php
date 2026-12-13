<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Database\HasPublicId;
use App\Support\Tenancy\CurrentSchool;
use Database\Factories\LearnerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An ACTIVE, adult-managed child profile. Children never have accounts.
 *
 * A row exists only after a guardian has consented (see ActivateLearner). It is not owned by a school:
 * access comes from relationships. ALWAYS query through {@see scopeVisibleTo()}.
 */
final class Learner extends Model
{
    /** @use HasFactory<LearnerFactory> */
    use HasFactory, HasPublicId;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    /** @var list<string> */
    protected $fillable = ['display_name', 'birth_year', 'birth_month', 'avatar_key', 'status', 'created_by_user_id', 'activated_from_provisional_id'];

    protected static function newFactory(): LearnerFactory
    {
        return LearnerFactory::new();
    }

    /** @return HasMany<Guardianship, $this> */
    public function guardianships(): HasMany
    {
        return $this->hasMany(Guardianship::class);
    }

    /** @return HasMany<ConsentRecord, $this> */
    public function consentRecords(): HasMany
    {
        return $this->hasMany(ConsentRecord::class);
    }

    /**
     * The ONLY sanctioned way to find learners for a user.
     *
     *  - guardian:        children with an active guardianship (including archived ones, so a guardian can
     *                     still see and delete them)
     *  - school admin:    ACTIVE learners enrolled in a class of the ACTIVE school
     *  - teacher:         ACTIVE learners enrolled in a class the teacher is CURRENTLY assigned to, in the
     *                     active school
     *  - platform staff, content administrators, everyone else: nothing
     *
     * @param  Builder<Learner>  $query
     * @return Builder<Learner>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isActive()) {
            return $query->whereRaw('1 = 0');
        }

        $schoolId = app(CurrentSchool::class)->id();
        $resolver = app(MembershipResolver::class);

        // Staff may only see learners who are ACTIVE and ENROLLED in their school.
        $staffEnrollments = null;
        if ($schoolId !== null) {
            $enrollments = LearnerEnrollment::query()->withoutGlobalScopes()
                ->where('school_id', $schoolId)->where('status', LearnerEnrollment::STATUS_ACTIVE);

            if ($resolver->isSchoolAdmin($user, $schoolId)) {
                $staffEnrollments = $enrollments;
            } elseif (($teacher = $resolver->activeMembership($user, $schoolId, MembershipType::Teacher)) !== null) {
                $staffEnrollments = $enrollments->whereIn(
                    'school_class_id',
                    ClassTeacherAssignment::query()->withoutGlobalScopes()->activeNow()
                        ->where('school_id', $schoolId)->where('school_membership_id', $teacher->id)->select('school_class_id'),
                );
            }
        }

        return $query->where(function (Builder $visible) use ($user, $staffEnrollments): void {
            $visible->whereIn(
                'learners.id',
                Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->select('learner_id'),
            );

            if ($staffEnrollments !== null) {
                $visible->orWhere(function (Builder $staff) use ($staffEnrollments): void {
                    $staff->where('learners.status', self::STATUS_ACTIVE)
                        ->whereIn('learners.id', $staffEnrollments->select('learner_id'));
                });
            }
        });
    }
}
