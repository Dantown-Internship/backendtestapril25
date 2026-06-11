<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed two demo tenants with known credentials (password: "password").
     *
     * Intended usage: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->seedCompany('Acme Inc', 'acme', 12);
        $this->seedCompany('Globex Ltd', 'globex', 5);
    }

    /**
     * Create a company, one user per role, and a spread of expenses.
     */
    private function seedCompany(string $name, string $domain, int $expenseCount): void
    {
        $company = Company::factory()->create([
            'name' => $name,
            'email' => "ops@{$domain}.test",
        ]);

        $label = ucfirst($domain);
        $users = [];

        foreach (Role::cases() as $role) {
            $users[$role->value] = User::factory()->create([
                'company_id' => $company->id,
                'name' => "{$label} {$role->value}",
                'email' => strtolower($role->value)."@{$domain}.test",
                'password' => 'password',
                'role' => $role,
            ]);
        }

        $this->seedExpenses($company, [$users[Role::Manager->value], $users[Role::Employee->value]], $expenseCount);
    }

    /**
     * Spread expenses across the given users: the first three are older than
     * two weeks (outside the weekly report window), the rest fall within the
     * last six days so the report has content.
     *
     * @param  array<int, User>  $users
     */
    private function seedExpenses(Company $company, array $users, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $createdAt = $i < 3
                ? now()->subDays(15 + $i * 3) // demonstrates the report's last-week filter
                : now()->subDays($i % 6)->subHours($i); // recent: feeds the weekly report

            Expense::factory()->create([
                'company_id' => $company->id,
                'user_id' => $users[$i % count($users)]->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }
}
