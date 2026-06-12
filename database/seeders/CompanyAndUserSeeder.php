<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::create([
            'id' => Str::uuid()->toString(),
            'name' => 'Acme Corporation',
            'email' => 'info@acme.com',
        ]);

        User::create([
            'id' => Str::uuid()->toString(),
            'company_id' => $company->id,
            'name' => 'System Admin',
            'email' => 'admin@acme.com',
            'password' => Hash::make('password'),
            'role' => UserRoleEnum::ADMIN->value,
        ]);

        User::create([
            'id' => Str::uuid()->toString(),
            'company_id' => $company->id,
            'name' => 'Expense Manager',
            'email' => 'manager@acme.com',
            'password' => Hash::make('password'),
            'role' => UserRoleEnum::MANAGER->value,
        ]);

        User::create([
            'id' => Str::uuid()->toString(),
            'company_id' => $company->id,
            'name' => 'Regular Employee',
            'email' => 'employee@acme.com',
            'password' => Hash::make('password'),
            'role' => UserRoleEnum::EMPLOYEE->value,
        ]);
    }
}