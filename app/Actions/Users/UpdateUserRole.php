<?php

namespace App\Actions\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateUserRole
{
    public function handle(User $user, UserRole $role): User
    {
        return DB::transaction(function () use ($user, $role): User {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->role === UserRole::Admin && $role !== UserRole::Admin) {
                $adminIds = User::query()
                    ->where('company_id', $lockedUser->company_id)
                    ->where('role', UserRole::Admin)
                    ->lockForUpdate()
                    ->pluck('id');

                if ($adminIds->count() === 1) {
                    throw ValidationException::withMessages([
                        'role' => ['The company must retain at least one Admin.'],
                    ]);
                }
            }

            $lockedUser->update(['role' => $role]);

            return $lockedUser->load('company');
        });
    }
}
