<?php

namespace Tests\Feature;

use App\Jobs\SendWeeklyExpenseReport;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use App\Services\WeeklyReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WeeklyExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_previous_week_uses_configured_timezone_and_utc_boundaries(): void
    {
        $period = app(WeeklyReportPeriod::class)->previousCompletedWeek(
            CarbonImmutable::parse('2026-08-12 12:00:00', 'Africa/Lagos'),
            'Africa/Lagos',
        );

        $this->assertSame('2026-08-02T23:00:00+00:00', $period['start']->toIso8601String());
        $this->assertSame('2026-08-09T23:00:00+00:00', $period['end']->toIso8601String());
    }

    public function test_dispatch_command_queues_one_scalar_job_per_company(): void
    {
        Queue::fake();
        Company::factory()->count(2)->create();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-12 12:00:00', 'Africa/Lagos'));

        try {
            $this->artisan('reports:dispatch-weekly')
                ->expectsOutput('Queued 2 weekly expense report(s).')
                ->assertSuccessful();
        } finally {
            CarbonImmutable::setTestNow();
        }

        Queue::assertPushed(SendWeeklyExpenseReport::class, 2);
        Queue::assertPushedOn('reports', SendWeeklyExpenseReport::class);
        Queue::assertPushed(SendWeeklyExpenseReport::class, function (SendWeeklyExpenseReport $job): bool {
            return is_int($job->companyId)
                && $job->startsAt === '2026-08-02T23:00:00+00:00'
                && $job->endsAt === '2026-08-09T23:00:00+00:00';
        });
    }

    public function test_job_emails_only_company_admins_with_tenant_scoped_boundary_totals(): void
    {
        Mail::fake();
        $company = Company::factory()->create(['name' => 'Acme Limited']);
        $firstAdmin = User::factory()->admin()->create(['company_id' => $company->id]);
        $secondAdmin = User::factory()->admin()->create(['company_id' => $company->id]);
        User::factory()->manager()->create(['company_id' => $company->id]);
        $outsiderAdmin = User::factory()->admin()->create();
        $start = CarbonImmutable::parse('2026-08-02T23:00:00+00:00');
        $end = CarbonImmutable::parse('2026-08-09T23:00:00+00:00');

        $this->expenseAt($company, $firstAdmin, $start->subSecond(), 'Before', '100.00');
        $this->expenseAt($company, $firstAdmin, $start, 'Travel', '10.25');
        $this->expenseAt($company, $firstAdmin, $end->subSecond(), 'Office', '20.50');
        $this->expenseAt($company, $firstAdmin, $end, 'After', '200.00');
        $this->expenseAt($outsiderAdmin->company, $outsiderAdmin, $start, 'Travel', '400.00');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $job = new SendWeeklyExpenseReport($company->id, $start, $end);
        $job->handle();

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
        Mail::assertSent(WeeklyExpenseReport::class, 1);
        Mail::assertSent(WeeklyExpenseReport::class, function (WeeklyExpenseReport $mail) use (
            $firstAdmin,
            $secondAdmin,
            $outsiderAdmin,
            $start,
            $end,
        ): bool {
            return $mail->hasTo($firstAdmin->email)
                && $mail->hasBcc($secondAdmin->email)
                && ! $mail->hasTo($outsiderAdmin->email)
                && ! $mail->hasBcc($outsiderAdmin->email)
                && $mail->companyName === 'Acme Limited'
                && $mail->startsAt->equalTo($start)
                && $mail->endsAt->equalTo($end)
                && $mail->expenseCount === 2
                && $mail->totalAmount === '30.75'
                && $mail->categories === [
                    ['category' => 'Office', 'expense_count' => 1, 'total_amount' => '20.50'],
                    ['category' => 'Travel', 'expense_count' => 1, 'total_amount' => '10.25'],
                ]
                && str_contains($mail->render(), '30.75')
                && str_contains($mail->render(), 'Acme Limited weekly expense report');
        });
    }

    public function test_job_with_no_current_admins_sends_no_mail(): void
    {
        Mail::fake();
        $company = Company::factory()->create();
        User::factory()->manager()->create(['company_id' => $company->id]);

        (new SendWeeklyExpenseReport(
            $company->id,
            CarbonImmutable::parse('2026-08-02T23:00:00+00:00'),
            CarbonImmutable::parse('2026-08-09T23:00:00+00:00'),
        ))->handle();

        Mail::assertNothingSent();
    }

    public function test_job_identity_and_retry_settings_are_period_specific(): void
    {
        $start = CarbonImmutable::parse('2026-08-02T23:00:00+00:00');
        $end = CarbonImmutable::parse('2026-08-09T23:00:00+00:00');
        $job = new SendWeeklyExpenseReport(42, $start, $end);

        $this->assertSame(
            'company:42:2026-08-02T23:00:00+00:00:2026-08-09T23:00:00+00:00',
            $job->uniqueId(),
        );
        $this->assertSame(3, $job->tries);
        $this->assertSame(60, $job->timeout);
        $this->assertSame([60, 300, 900], $job->backoff);
    }

    public function test_weekly_schedule_has_timezone_and_overlap_protection(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains($event->command ?? '', 'reports:dispatch-weekly'));

        $this->assertNotNull($event);
        $this->assertSame('0 8 * * 1', $event->expression);
        $this->assertSame('Africa/Lagos', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->onOneServer);
    }

    private function expenseAt(
        Company $company,
        User $user,
        CarbonImmutable $createdAt,
        string $category,
        string $amount,
    ): Expense {
        return Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'title' => "{$category} expense",
            'category' => $category,
            'amount' => $amount,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
