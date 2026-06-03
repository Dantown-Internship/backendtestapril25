<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;

final class CompanySeeder extends Seeder
{
    /**
     * Seed demo tenants and users for API testing.
     * All accounts use password: password
     */
    public function run(): void
    {
        $this->seedCompany(
            name: 'Ohiya Inc',
            email: 'hq@ohiya.com',
            users: [
                ['name' => 'Ohiya Admin', 'email' => 'admin@ohiya.com', 'role' => 'admin'],
                ['name' => 'Ohiya Manager', 'email' => 'manager@ohiya.com', 'role' => 'manager'],
                ['name' => 'Ohiya Employee', 'email' => 'employee@ohiya.com', 'role' => 'employee'],
            ],
            expenseCount: 12,
        );

        $this->seedCompany(
            name: 'Razaq Inc',
            email: 'hq@razaq.com',
            users: [
                ['name' => 'Razaq Admin', 'email' => 'admin@razaq.com', 'role' => 'admin'],
                ['name' => 'Razaq Employee', 'email' => 'employee@razaq.com', 'role' => 'employee'],
            ],
            expenseCount: 5,
        );
    }

    /**
     * @param  array<int, array{name: string, email: string, role: string}>  $users
     */
    private function seedCompany(string $name, string $email, array $users, int $expenseCount): void
    {
        $company = Company::query()->create([
            'name' => $name,
            'email' => $email,
        ]);

        $createdUsers = collect($users)->map(function (array $user) use ($company) {
            return User::factory()
                ->forCompany($company)
                ->{$user['role']}()
                ->create([
                    'name' => $user['name'],
                    'email' => $user['email'],
                ]);
        });

        $perUser = (int) ceil($expenseCount / max($createdUsers->count(), 1));

        foreach ($createdUsers as $user) {
            Expense::factory()
                ->count($perUser)
                ->forUser($user)
                ->create();
        }
    }
}
