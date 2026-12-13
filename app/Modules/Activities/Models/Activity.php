<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A playable activity. Its structure lives in versions, so a published version never changes underneath a child. */
final class Activity extends Model
{
    use HasPublicId;

    /** @var list<string> */
    protected $fillable = ['activity_code', 'activity_type', 'created_by_user_id', 'current_version_id'];

    /** @return HasMany<ActivityVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ActivityVersion::class)->orderByDesc('version_no');
    }

    /** @return BelongsTo<ActivityVersion, $this> */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ActivityVersion::class, 'current_version_id');
    }
}
