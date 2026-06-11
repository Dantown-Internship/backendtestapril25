<?php

namespace App\Mail;

use App\Models\Company;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklyExpenseReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Company $company,
        public int $expenseCount,
        public int $totalAmount,
        public CarbonInterface $since,
        public ?string $reportPath = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Weekly Expense Report — {$this->company->name}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.weekly-expense-report');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->reportPath === null) {
            return [];
        }

        return [
            Attachment::fromStorage($this->reportPath)
                ->as('weekly-expense-report.xlsx')
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
    }
}
