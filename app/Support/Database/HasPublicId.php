<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Support\Str;

/**
 * Gives a model an unguessable, time-sortable public identifier (ULID).
 *
 * URLs and APIs use `public_id`, never the auto-increment id, so identifiers of schools, classes and
 * (later) children cannot be enumerated.
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function ($model): void {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
