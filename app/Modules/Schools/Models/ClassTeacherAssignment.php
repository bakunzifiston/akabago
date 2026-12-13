<?php

declare(strict_types=1);

namespace App\Modules\Schools\Models;

use App\Modules\Schools\Enums\TeacherRole;
use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ClassTeacherAssignment extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = ['school_id', 'school_class_id', 'school_membership_id', 'role', 'starts_on', 'ends_on'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['role' => TeacherRole::class, 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'school_membership_id');
    }

    /**
     * Assignments in force today: started, and not yet ended.
     *
     * @param  Builder<ClassTeacherAssignment>  $query
     * @return Builder<ClassTeacherAssignment>
     */
    public function scopeActiveNow(Builder $query): Builder
    {
        $today = now(config('akabago.display_timezone'))->toDateString();

        return $query->whereDate('starts_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }
}
