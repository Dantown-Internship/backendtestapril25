<?php

namespace Database\Seeders;

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $company = \App\Models\Company::create([
            'name' => 'Acme Corp',
            'email' => 'admin@acmecorp.com',
        ]);

        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'test@example.com',
            'company_id' => $company->id,
            'role' => UserRole::Admin->value,
        ]);
    }
}
