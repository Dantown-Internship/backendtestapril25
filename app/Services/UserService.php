<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getUsers()
    {
        return User::query()
            ->where(
                'company_id',
                auth()->user()->company_id
            )
            ->paginate();
    }

    public function create(array $data): User 
    {
        $data['password'] = Hash::make(
            $data['password']
        );

        $data['company_id'] =
            auth()->user()->company_id;

        return User::create($data);
    }

    public function update(User $user,array $data): User 
    {

        $user->update($data);

        return $user->refresh();
    }
}