<?php

declare(strict_types=1);

namespace App\Modules\Schools\Models;

use App\Support\Tenancy\BelongsToSchool;
use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use BelongsToSchool, HasFactory;

    /** @var list<string> */
    protected $fillable = ['school_id', 'academic_year_id', 'name', 'sequence', 'starts_on', 'ends_on'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    protected static function newFactory(): TermFactory
    {
        return TermFactory::new();
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
