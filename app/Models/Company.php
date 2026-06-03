<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    
    protected $fillable = ['name', 'email'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    function admins(){
        return $this->users()->where('role', UserRole::Admin->value);
    }
}
