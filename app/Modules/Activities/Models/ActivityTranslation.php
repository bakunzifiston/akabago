<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class ActivityTranslation extends Model
{
    protected $table = 'activity_version_translations';

    /** @var list<string> */
    protected $fillable = ['activity_version_id', 'locale', 'title', 'instructions'];

    protected static function booted(): void
    {
        $guard = function (self $row): void {
            if (ActivityVersion::query()->whereKey($row->activity_version_id)->value('status') !== ActivityVersion::DRAFT) {
                throw new LogicException('An activity can only be changed while its version is a draft.');
            }
        };

        self::creating($guard);
        self::updating($guard);
        self::deleting($guard);
    }
}
