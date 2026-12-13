<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One play-through by a child. Minimal on purpose, and deleted with the child. */
final class ActivityAttempt extends Model
{
    use HasPublicId;

    /** @var list<string> */
    protected $fillable = [
        'client_uuid', 'learner_id', 'activity_version_id', 'content_locale', 'occurred_at', 'duration_seconds',
        'outcome', 'questions_total', 'questions_correct',
    ];

    /** @return array{occurred_at: 'datetime'} */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    /** @return BelongsTo<ActivityVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ActivityVersion::class, 'activity_version_id');
    }

    /** @return HasMany<ActivityAttemptResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(ActivityAttemptResponse::class)->orderBy('sequence');
    }
}
