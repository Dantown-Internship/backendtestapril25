<?php

namespace App;

use App\Models\AuditLog;

trait HasAuditLogs
{
    /**
     * Boot the trait to listen for model events
     */
    public static function bootHasAuditLogs()
    {
        static::updated(function ($model) {
            if (auth()->check() && auth()->user()) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'company_id' => auth()->user()->company_id,
                    'action' => 'update',
                    'changes' => json_encode($model->getChanges()),
                ]);
            }
        });

        static::deleted(function ($model) {
            if (auth()->check() && auth()->user()) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'company_id' => auth()->user()->company_id,
                    'action' => 'delete',
                    'changes' => json_encode($model->toArray()),
                ]);
            }
        });
    }
}
