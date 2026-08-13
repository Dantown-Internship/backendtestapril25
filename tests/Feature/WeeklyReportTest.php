<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SendWeeklyExpenseReport;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\Expense;
use Illuminate\Support\Facades\Mail;

class WeeklyReportTest extends ApiTestCase
{
    public function test_job_sends_report_only_to_the_company_admins(): void
    {
        Mail::fake();

        $acme = $this->createCompany();
        $globex = $this->createCompany();

        $acmeAdmin = $this->userFor($acme, Role::Admin);
        $acmeManager = $this->userFor($acme, Role::Manager);
        $globexAdmin = $this->userFor($globex, Role::Admin);

        Expense::factory()->forUser($acmeManager)->create(['category' => 'Meals', 'amount' => 50]);
        Expense::factory()->forUser($acmeManager)->create(['category' => 'Meals', 'amount' => 30]);
        Expense::factory()->forUser($acmeManager)->create(['category' => 'Software', 'amount' => 100]);
        Expense::factory()->forUser($globexAdmin)->create(['category' => 'Travel', 'amount' => 500]);

        SendWeeklyExpenseReport::dispatchSync($acme);

        Mail::assertSent(WeeklyExpenseReport::class, function ($mail) use ($acmeAdmin, $acmeManager) {
            return $mail->hasTo($acmeAdmin->email) && ! $mail->hasTo($acmeManager->email);
        });

        // The other company's admins never receive Acme's report.
        Mail::assertNotSent(WeeklyExpenseReport::class, fn ($mail) => $mail->hasTo($globexAdmin->email));
    }

    public function test_job_aggregates_last_week_expenses_by_category(): void
    {
        Mail::fake();

        $company = $this->createCompany();
        $admin = $this->userFor($company, Role::Admin);

        Expense::factory()->forUser($admin)->create(['category' => 'Meals', 'amount' => 120]);
        Expense::factory()->forUser($admin)->create(['category' => 'Meals', 'amount' => 80]);
        Expense::factory()->forUser($admin)->create(['category' => 'Travel', 'amount' => 300]);
        Expense::factory()->forUser($admin)->create(['category' => 'Software', 'amount' => 25, 'created_at' => now()->subMonths(2)]);

        SendWeeklyExpenseReport::dispatchSync($company);

        Mail::assertSent(WeeklyExpenseReport::class, function ($mail) {
            $summary = collect($mail->summary)->keyBy('category');

            return (int) $summary['Meals']['total_count'] === 2
                && abs((float) $summary['Meals']['total_amount'] - 200.0) < 0.01
                && (int) $summary['Travel']['total_count'] === 1
                && ! $summary->has('Software'); // older than a week — excluded
        });
    }

    public function test_mailable_renders_without_errors(): void
    {
        $company = $this->createCompany(['name' => 'Acme Corp']);

        $mailable = new WeeklyExpenseReport(
            $company,
            collect([
                (object) ['category' => 'Meals', 'total_count' => '2', 'total_amount' => '200.00'],
            ])
        );

        $html = $mailable->render();
        $this->assertStringContainsString('Acme Corp', $html);
        $this->assertStringContainsString('Meals', $html);
        $this->assertStringContainsString('200.00', $html);
    }
}
