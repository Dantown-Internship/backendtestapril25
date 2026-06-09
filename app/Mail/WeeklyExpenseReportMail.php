<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WeeklyExpenseReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Company $company, public string $total, public int $count) {}

    public function build(): self
    {
        return $this->subject('Weekly Expense Report')
            ->text('emails.weekly-expense-report');
    }
}
