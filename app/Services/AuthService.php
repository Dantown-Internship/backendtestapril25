<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Register a new company and its admin user.
     */
    public function registerCompanyAndAdmin(array $data)
    {
        $company = Company::create([
            'name' => $data['company_name'],
            'email' => $data['company_email'],
        ]);

        $user = User::withoutGlobalScopes()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'company_id' => $company->id,
            'role' => 'Admin',
        ]);

        return [
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    /**
     * Authenticate a user and generate a token.
     */
    public function login(array $credentials)
    {
        $user = User::withoutGlobalScopes()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return [
            'token' => $user->createToken('auth_token')->plainTextToken,
            'user' => $user,
        ];
    }
}
