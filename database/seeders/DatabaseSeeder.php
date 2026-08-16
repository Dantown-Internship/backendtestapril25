<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use App\RolesEnum;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $companyA = Company::factory()->create([
            'name' => 'Paystack Corporation',
            'email' => 'info@paystack.com',
        ]);

        $adminA = User::factory()->create([
            'company_id' => $companyA->id,
            'name' => 'Paystack Admin',
            'email' => 'admin@paystack.com',
        ]);
        $adminA->assignRole(RolesEnum::Admin->value);

        $managerA = User::factory()->create([
            'company_id' => $companyA->id,
            'name' => 'Paystack Manager',
            'email' => 'manager@paystack.com',
        ]);
        $managerA->assignRole(RolesEnum::Manager->value);

        $employeeA = User::factory()->create([
            'company_id' => $companyA->id,
            'name' => 'Paystack Employee',
            'email' => 'employee@paystack.com',
        ]);
        $employeeA->assignRole(RolesEnum::Employee->value);

        Expense::factory(5)->create([
            'company_id' => $companyA->id,
            'user_id' => $employeeA->id,
        ]);

        $companyB = Company::factory()->create([
            'name' => 'Dantata Industries',
            'email' => 'info@dantata.com',
        ]);

        $adminB = User::factory()->create([
            'company_id' => $companyB->id,
            'name' => 'Dantata Admin',
            'email' => 'admin@dantata.com',
        ]);
        $adminB->assignRole(RolesEnum::Admin->value);

        $employeeB = User::factory()->create([
            'company_id' => $companyB->id,
            'name' => 'Dantata Employee',
            'email' => 'employee@dantata.com',
        ]);
        $employeeB->assignRole(RolesEnum::Employee->value);

        Expense::factory(3)->create([
            'company_id' => $companyB->id,
            'user_id' => $employeeB->id,
        ]);
    }
}
