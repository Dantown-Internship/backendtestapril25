<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WeeklyExpenseReportMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Company $company;

    public function __construct(Company $company)
    {
        $this->company = $company;
    }

    public function build(): self
    {
        return $this->subject('Weekly expense report for ' . $this->company->name)
            ->view('emails.weekly_expense_report');
    }
}
