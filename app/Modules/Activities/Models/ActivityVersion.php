<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** Draft, published, retired. A published version is immutable (it may only be retired). A retired one is frozen. */
final class ActivityVersion extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const RETIRED = 'retired';

    /** @var list<string> */
    protected $fillable = ['activity_id', 'version_no', 'status', 'config', 'created_by_user_id', 'last_edited_by_user_id', 'published_by_user_id', 'published_at'];

    /** @return array{config: 'array', published_at: 'datetime'} */
    protected function casts(): array
    {
        return ['config' => 'array', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Guards read the STORED status: a blocked attempt can leave tampered values on the in-memory object.
        self::updating(function (self $version): void {
            $stored = self::query()->whereKey($version->getKey())->value('status');

            if ($stored === self::RETIRED) {
                throw new LogicException('A retired activity version is frozen.');
            }
            if ($stored === self::PUBLISHED && $version->status !== self::RETIRED) {
                throw new LogicException('A published activity version is immutable. Create a new version instead.');
            }
        });

        self::deleting(function (self $version): void {
            $stored = self::query()->whereKey($version->getKey())->value('status');

            if (in_array($stored, [self::PUBLISHED, self::RETIRED], true)) {
                throw new LogicException('Published activity history can never be deleted.');
            }
        });
    }

    /** @return BelongsTo<Activity, $this> */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /** @return HasMany<ActivityVersionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ActivityVersionItem::class)->orderBy('sequence');
    }

    /** @return HasMany<ActivityTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(ActivityTranslation::class)->orderBy('locale');
    }
}
