<?php

declare(strict_types=1);

namespace App\Modules\Schools\Models;

use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Database\HasPublicId;
use App\Support\Tenancy\BelongsToSchool;
use App\Support\Tenancy\CurrentSchool;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use BelongsToSchool, HasFactory, HasPublicId, SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['school_id', 'academic_year_id', 'grade_level_id', 'name', 'stream', 'capacity', 'status'];

    protected static function newFactory(): SchoolClassFactory
    {
        return SchoolClassFactory::new();
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<GradeLevel, $this> */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /** @return HasMany<ClassTeacherAssignment, $this> */
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(ClassTeacherAssignment::class);
    }

    /**
     * Classes this user may see in the ACTIVE school.
     *
     *  - platform staff and school administrators: every class of the school
     *  - teachers: only classes they are currently assigned to
     *  - everyone else: nothing
     *
     * The school boundary itself is enforced separately by the global school scope.
     *
     * @param  Builder<SchoolClass>  $query
     * @return Builder<SchoolClass>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $schoolId = app(CurrentSchool::class)->id();

        if ($schoolId === null) {
            return $query->whereRaw('1 = 0');
        }

        $resolver = app(MembershipResolver::class);

        if ($user->isPlatformStaff() || $resolver->activeMembership($user, $schoolId, MembershipType::SchoolAdmin) !== null) {
            return $query;
        }

        $teacher = $resolver->activeMembership($user, $schoolId, MembershipType::Teacher);

        if ($teacher === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('teacherAssignments', fn (Builder $a) => $a->activeNow()->where('school_membership_id', $teacher->id));
    }
}
