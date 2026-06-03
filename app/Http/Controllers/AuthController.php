<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Company;
use App\Http\Requests\RegisterCompanyRequest;
use App\Http\Requests\LoginRequest;
use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterCompanyRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            // 1. Create the Company
            $company = Company::create([
                'name' => $request->company_name,
                'email' => $request->company_email,
            ]);

            // 2. Create the Admin User for this Company
            $user = $company->users()->create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'role' => UserRole::Admin->value,
            ]);

            return $user;
        });

        return response()->json([
            'status' => true,
            'message' => 'Account created successfully',
            'user' => $user->load('company'),
        ], 201);
    }

    public function login(LoginRequest $request)
    {

        if (!Auth::attempt($request->validated())) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = $request->user();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }
}
