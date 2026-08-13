<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    /**
     * Apply the tenant global scope.
     */
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new TenantScope);
    }

    /**
     * Query a specific company's records, bypassing the tenant scope.
     *
     * Intended for queue jobs and console contexts where no user is
     * authenticated (the tenant scope no-ops there anyway — this makes
     * the intent explicit).
     */
    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($query->qualifyColumn('company_id'), $companyId);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
