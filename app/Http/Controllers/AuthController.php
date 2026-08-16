<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\RolesEnum;
use App\Traits\HttpResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    use HttpResponse;

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = strtolower($request->input('email')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->error(
                __('auth.throttle', ['seconds' => $seconds]),
                429,
                ['email' => [__('auth.throttle', ['seconds' => $seconds])]]
            );
        }

        $user = User::with('roles')->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return $this->error('Invalid credentials', 401);
        }

        RateLimiter::clear($throttleKey);

        $tokenName = 'auth_token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return $this->success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roles->first()?->name,
                'company' => $user->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                ] : null,
            ],
            'token' => $token,
        ], 'Login successful');
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_email' => ['required', 'string', 'email', 'max:255', 'unique:companies,email'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $result = DB::transaction(function () use ($request) {
            $company = Company::create([
                'name' => $request->company_name,
                'email' => $request->company_email,
            ]);

            $admin = User::create([
                'company_id' => $company->id,
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $admin->assignRole(RolesEnum::Admin->value);

            return [$company, $admin];
        });

        [$company, $admin] = $result;

        $token = $admin->createToken('auth_token')->plainTextToken;

        return $this->createdResponse([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'email' => $company->email,
            ],
            'user' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => RolesEnum::Admin->value,
            ],
            'token' => $token,
        ], 'Company and administrator registered successfully');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success([], 'Logout successful');
    }
}
