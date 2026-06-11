<?php

use App\Enums\Role;
use App\Jobs\SendWeeklyExpenseReports;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

it('emails the weekly report to admins only, per company', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $admin = User::factory()->create(['company_id' => $company->id, 'role' => Role::Admin]);
    $employee = User::factory()->create(['company_id' => $company->id, 'role' => Role::Employee]);
    Expense::factory()->count(3)->create(['company_id' => $company->id, 'user_id' => $employee->id]);

    $otherAdmin = User::factory()->create(['role' => Role::Admin]); // different company, no expenses

    (new SendWeeklyExpenseReports)->handle();

    Mail::assertSent(WeeklyExpenseReport::class, fn ($mail) => $mail->hasTo($admin->email));
    Mail::assertSent(WeeklyExpenseReport::class, fn ($mail) => $mail->hasTo($otherAdmin->email));
    Mail::assertNotSent(WeeklyExpenseReport::class, fn ($mail) => $mail->hasTo($employee->email));
});

it('only includes the last week of expenses in the report', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => Role::Admin]);
    Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id, 'created_at' => now()->subDays(2), 'amount' => 125000]);
    Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id, 'created_at' => now()->subDays(30), 'amount' => 99999]);

    (new SendWeeklyExpenseReports)->handle();

    Mail::assertSent(WeeklyExpenseReport::class, function ($mail) {
        return $mail->expenseCount === 1 && $mail->totalAmount === 125000;
    });
});

it('attaches an xlsx report when the company has expenses', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => Role::Admin]);
    Expense::factory()->create(['company_id' => $admin->company_id, 'user_id' => $admin->id, 'created_at' => now()->subDay()]);

    (new SendWeeklyExpenseReports)->handle();

    Mail::assertSent(WeeklyExpenseReport::class, fn ($mail) => $mail->reportPath !== null);
});

it('sends no attachment when the company has no expenses', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => Role::Admin]);

    (new SendWeeklyExpenseReports)->handle();

    Mail::assertSent(WeeklyExpenseReport::class, fn ($mail) => $mail->reportPath === null);
    Mail::assertSent(WeeklyExpenseReport::class, fn ($mail) => $mail->hasTo($admin->email));
});

it('is registered on the scheduler', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events->contains(fn ($e) => str_contains($e->description ?? '', 'SendWeeklyExpenseReports')))->toBeTrue();
});
