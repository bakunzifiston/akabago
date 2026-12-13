<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

/**
 * Marks a model as owned by exactly one school.
 *
 *  - Reads are filtered by {@see SchoolScope}.
 *  - New records receive the active school's id automatically.
 *  - A record can never be created for, or moved to, a different school than the active one.
 *
 * The database adds a further layer: composite foreign keys stop a row pointing at another
 * school's parent row.
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model): void {
            $current = app(CurrentSchool::class)->id();

            if ($current === null) {
                throw new TenantMismatchException(static::class.' cannot be created without an active school.');
            }

            if ($model->school_id === null) {
                $model->school_id = $current;
            }

            if ((int) $model->school_id !== $current) {
                throw new TenantMismatchException(static::class.' cannot be created for a school other than the active one.');
            }
        });

        static::updating(function ($model): void {
            if ($model->isDirty('school_id')) {
                throw new TenantMismatchException(static::class.' cannot be moved to another school.');
            }
        });
    }
}
