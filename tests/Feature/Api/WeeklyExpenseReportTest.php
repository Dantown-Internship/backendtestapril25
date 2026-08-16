<?php

use App\Jobs\SendWeeklyExpenseReports;
use App\Mail\WeeklyExpenseReportMail;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('queues weekly expense reports for company admins', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $admin = User::factory()->admin()->for($company)->create();
    $employee = User::factory()->employee()->for($company)->create();

    Expense::factory()->forUser($employee)->create([
        'amount' => 125.50,
        'category' => 'Travel',
        'created_at' => now()->subDays(2),
    ]);

    (new SendWeeklyExpenseReports)->handle();

    Mail::assertQueued(WeeklyExpenseReportMail::class, function (WeeklyExpenseReportMail $mail) use ($admin, $company) {
        return $mail->hasTo($admin->email)
            && $mail->company->is($company)
            && $mail->total === 125.50;
    });
});
