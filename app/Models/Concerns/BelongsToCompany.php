<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            if (auth()->check()) {
                $query->where($query->getModel()->qualifyColumn('company_id'), auth()->user()->company_id);
            } else {
                // Fail closed: unauthenticated contexts must opt in via withoutGlobalScope('company').
                $query->whereRaw('0 = 1');
            }
        });

        static::creating(function (Model $model) {
            if (auth()->check() && is_null($model->company_id)) {
                $model->company_id = auth()->user()->company_id;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
