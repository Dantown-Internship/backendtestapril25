<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company.name' => ['required', 'string', 'max:255'],
            'company.email' => ['required', 'email', 'max:255', 'unique:companies,email'],
            'admin.name' => ['required', 'string', 'max:255'],
            'admin.email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin.password' => ['required', 'string', 'min:8'],
        ]);

        [$company, $admin] = DB::transaction(function () use ($validated) {
            $company = Company::create([
                'name' => $validated['company']['name'],
                'email' => $validated['company']['email'],
            ]);

            $admin = User::create([
                'company_id' => $company->id,
                'name' => $validated['admin']['name'],
                'email' => $validated['admin']['email'],
                'password' => $validated['admin']['password'],
                'role' => 'Admin',
            ]);

            return [$company, $admin];
        });

        $token = $admin->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Company registered successfully.',
            'token' => $token,
            'company' => $company,
            'user' => $admin->load('company'),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('company')->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }
}
