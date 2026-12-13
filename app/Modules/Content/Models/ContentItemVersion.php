<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * One version of an item. Lifecycle: draft, in_review, approved, published, retired.
 *
 * A PUBLISHED version is immutable (it may only be retired) and a RETIRED one is frozen. Printed material and
 * learner records refer to exact versions, so their meaning must never change after publication.
 */
final class ContentItemVersion extends Model
{
    public const DRAFT = 'draft';

    public const IN_REVIEW = 'in_review';

    public const APPROVED = 'approved';

    public const PUBLISHED = 'published';

    public const RETIRED = 'retired';

    /** @var list<string> */
    protected $fillable = [
        'content_item_id', 'version_no', 'status', 'created_by_user_id', 'submitted_by_user_id', 'approved_by_user_id',
        'published_by_user_id', 'submitted_at', 'approved_at', 'published_at', 'change_note',
    ];

    /** @return array{submitted_at: 'datetime', approved_at: 'datetime', published_at: 'datetime'} */
    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // The guards read the status STORED IN THE DATABASE, never the object's own attributes. A blocked attempt
        // can leave tampered values on the in-memory model, and the next call must not trust those.
        self::updating(function (self $version): void {
            $stored = self::query()->whereKey($version->getKey())->value('status');

            if ($stored === self::RETIRED) {
                throw new LogicException('A retired version is frozen.');
            }
            if ($stored === self::PUBLISHED && $version->status !== self::RETIRED) {
                throw new LogicException('A published version is immutable. Create a new version instead.');
            }
        });

        self::deleting(function (self $version): void {
            $stored = self::query()->whereKey($version->getKey())->value('status');

            if (in_array($stored, [self::PUBLISHED, self::RETIRED], true)) {
                throw new LogicException('Published history can never be deleted.');
            }
        });
    }

    public function isEditable(): bool
    {
        return $this->status === self::DRAFT;
    }

    /** @return BelongsTo<ContentItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class, 'content_item_id');
    }

    /** @return HasMany<ContentTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(ContentTranslation::class, 'content_item_version_id')->orderBy('locale');
    }

    /** @return HasMany<ContentVersionAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(ContentVersionAsset::class, 'content_item_version_id')->orderBy('sort')->orderBy('id');
    }
}
