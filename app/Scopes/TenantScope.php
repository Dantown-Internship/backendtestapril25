<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    /**
     * Constrain the query to the authenticated user's company.
     *
     * `Auth::hasUser()` only checks whether a user is already resolved —
     * it never triggers an authentication attempt. Login, queue workers,
     * seeders and console commands therefore run without the constraint.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::hasUser()) {
            $builder->where($model->qualifyColumn('company_id'), Auth::user()->company_id);
        }
    }
}
