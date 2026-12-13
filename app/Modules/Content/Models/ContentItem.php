<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Curriculum\Models\Skill;
use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A unit of learning material (a letter, a word, a picture, a number, a sentence...). Its text lives in versions. */
final class ContentItem extends Model
{
    use HasPublicId;

    /** @var list<string> */
    protected $fillable = ['content_code', 'item_type', 'created_by_user_id', 'current_version_id'];

    /** @return HasMany<ContentItemVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ContentItemVersion::class)->orderByDesc('version_no');
    }

    /** @return BelongsTo<ContentItemVersion, $this> */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ContentItemVersion::class, 'current_version_id');
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'content_item_skills');
    }
}
