<?php

namespace App\Models\Scopes;

use App\Models\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts a model to rows belonging to the currently active period.
 * No-op when no active period is resolvable (boot/migration/fresh install),
 * so it never hides data before a period exists.
 */
class ActivePeriodScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $activeId = Period::activeId();
        if ($activeId !== null) {
            $builder->where($model->getTable() . '.period_id', $activeId);
        }
    }
}
