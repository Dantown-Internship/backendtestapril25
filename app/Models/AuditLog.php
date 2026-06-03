<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id', 'company_id', 'action', 'changes', 'created_at'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }
}
