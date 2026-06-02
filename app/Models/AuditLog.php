<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'company_id', 'action', 'changes'];

    protected $casts = [
        'changes' => 'json',
    ];

    /**
     * Get the user that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the company for the audit log.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
