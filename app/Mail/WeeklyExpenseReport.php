<?php

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklyExpenseReport extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{category: string, expense_count: int, total_amount: string}>  $categories
     */
    public function __construct(
        public readonly string $companyName,
        public readonly CarbonImmutable $startsAt,
        public readonly CarbonImmutable $endsAt,
        public readonly string $timezone,
        public readonly int $expenseCount,
        public readonly string $totalAmount,
        public readonly array $categories,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Weekly expense report: {$this->companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.weekly-expense-report',
        );
    }
}
