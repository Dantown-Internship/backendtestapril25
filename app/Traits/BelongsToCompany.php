<?php

namespace App\Traits;

use App\Models\Scopes\CompanyScope;

trait BelongsToCompany
{
    /**
     * Boot the BelongsToCompany trait.
     */
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user->company_id !== null) {
                    $model->company_id = $user->company_id;
                }
            }
        });
    }
}
