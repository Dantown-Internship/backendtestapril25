<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait TenantScoped
{
    public static function bootTenantScoped(): void
    {
        static::addGlobalScope(new CompanyScope());

        static::creating(function (Model $model): void {
            if (! Auth::check()) { return; }

            $model->company_id = Auth::user()->company_id;
        });
    }
}
