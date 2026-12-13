<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts every query on a school-owned model to the active school.
 *
 * With no active school the query matches nothing (fail closed). There is deliberately no
 * "unscoped" shortcut in application code. Layer 1 of the isolation strategy, docs/phase0/01 §5.
 */
/** @implements Scope<Model> */
final class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $schoolId = app(CurrentSchool::class)->id();
        $column = $model->getTable().'.school_id';

        if ($schoolId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($column, $schoolId);
    }
}
