<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use App\Services\WeeklyReportPeriod;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo data was not seeded in production.');

            return;
        }

        $period = app(WeeklyReportPeriod::class)->previousCompletedWeek();

        $this->seedCompany(
            company: ['name' => 'Acme Limited', 'email' => 'accounts@acme.test'],
            users: [
                ['name' => 'Acme Admin', 'email' => 'admin@acme.test', 'role' => UserRole::Admin],
                ['name' => 'Acme Manager', 'email' => 'manager@acme.test', 'role' => UserRole::Manager],
                ['name' => 'Acme Employee', 'email' => 'employee@acme.test', 'role' => UserRole::Employee],
            ],
            expenses: [
                ['owner' => 'employee@acme.test', 'title' => 'Client visit flight', 'amount' => '450.00', 'category' => 'Travel'],
                ['owner' => 'manager@acme.test', 'title' => 'Project management subscription', 'amount' => '79.99', 'category' => 'Software'],
            ],
            createdAt: $period['start']->addDay(),
        );

        $this->seedCompany(
            company: ['name' => 'Globex Corporation', 'email' => 'accounts@globex.test'],
            users: [
                ['name' => 'Globex Admin', 'email' => 'admin@globex.test', 'role' => UserRole::Admin],
                ['name' => 'Globex Manager', 'email' => 'manager@globex.test', 'role' => UserRole::Manager],
                ['name' => 'Globex Employee', 'email' => 'employee@globex.test', 'role' => UserRole::Employee],
            ],
            expenses: [
                ['owner' => 'employee@globex.test', 'title' => 'Printer supplies', 'amount' => '125.50', 'category' => 'Office'],
                ['owner' => 'manager@globex.test', 'title' => 'Team lunch', 'amount' => '210.00', 'category' => 'Meals'],
            ],
            createdAt: $period['start']->addDays(2),
        );
    }

    /**
     * @param  array{name: string, email: string}  $company
     * @param  list<array{name: string, email: string, role: UserRole}>  $users
     * @param  list<array{owner: string, title: string, amount: string, category: string}>  $expenses
     */
    private function seedCompany(array $company, array $users, array $expenses, CarbonInterface $createdAt): void
    {
        $companyModel = Company::query()->updateOrCreate(
            ['email' => $company['email']],
            ['name' => $company['name']],
        );

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'company_id' => $companyModel->id,
                    'name' => $user['name'],
                    'password' => 'password',
                    'role' => $user['role'],
                ],
            );
        }

        foreach ($expenses as $expense) {
            $owner = User::query()->where('email', $expense['owner'])->firstOrFail();

            Expense::query()->updateOrCreate(
                [
                    'company_id' => $companyModel->id,
                    'title' => $expense['title'],
                ],
                [
                    'user_id' => $owner->id,
                    'amount' => $expense['amount'],
                    'category' => $expense['category'],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ],
            );
        }
    }
}
