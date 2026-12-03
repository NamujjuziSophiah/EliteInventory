<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where(
                    $builder->getModel()->getTable() . '.business_id',
                    Auth::user()->business_id
                );
            } else {
                $builder->whereNull($builder->getModel()->getTable() . '.business_id');
            }
        });

        static::creating(function (Model $model) {
            if (Auth::check()) {
                $model->business_id = Auth::user()->business_id;
            }
        });
    }
}
