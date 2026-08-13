<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed two demo companies so tenant isolation can be verified by hand.
     * Every seeded user logs in with the password "password".
     */
    public function run(): void
    {
        // The database is being reset underneath the cache — stale expense
        // list entries must not survive a fresh seed.
        Cache::flush();

        foreach ($this->demoCompanies() as $company) {
            $admin = User::factory()->admin()->for($company['model'])->create([
                'name' => 'Admin User',
                'email' => $company['adminEmail'],
            ]);

            $manager = User::factory()->manager()->for($company['model'])->create([
                'name' => 'Manager User',
                'email' => $company['managerEmail'],
            ]);

            $employee = User::factory()->for($company['model'])->create([
                'name' => 'Employee User',
                'email' => $company['employeeEmail'],
            ]);

            Expense::factory()
                ->count(30)
                ->sequence(fn ($sequence) => [
                    'user_id' => [$admin->id, $manager->id, $employee->id][$sequence->index % 3],
                    'company_id' => $company['model']->id,
                ])
                ->create();
        }
    }

    /**
     * @return array<int, array{model: Company, adminEmail: string, managerEmail: string, employeeEmail: string}>
     */
    private function demoCompanies(): array
    {
        return [
            [
                'model' => Company::factory()->create([
                    'name' => 'Acme Corp',
                    'email' => 'contact@acme.test',
                ]),
                'adminEmail' => 'admin@acme.test',
                'managerEmail' => 'manager@acme.test',
                'employeeEmail' => 'employee@acme.test',
            ],
            [
                'model' => Company::factory()->create([
                    'name' => 'Globex Inc',
                    'email' => 'contact@globex.test',
                ]),
                'adminEmail' => 'admin@globex.test',
                'managerEmail' => 'manager@globex.test',
                'employeeEmail' => 'employee@globex.test',
            ],
        ];
    }
}
