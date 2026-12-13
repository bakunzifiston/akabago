<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\LearnerEnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's place in a class. Exists only for ACTIVE learners. School-scoped. */
final class LearnerEnrollment extends Model
{
    /** @use HasFactory<LearnerEnrollmentFactory> */
    use BelongsToSchool, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_LEFT = 'left';

    /** @var list<string> */
    protected $fillable = ['school_id', 'school_class_id', 'learner_id', 'status', 'source', 'enrolled_on', 'left_on'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enrolled_on' => 'date', 'left_on' => 'date'];
    }

    protected static function newFactory(): LearnerEnrollmentFactory
    {
        return LearnerEnrollmentFactory::new();
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
