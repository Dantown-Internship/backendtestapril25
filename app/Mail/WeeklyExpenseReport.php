<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class WeeklyExpenseReport extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $admin,
        public Collection $expenses,
        public float $total,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Weekly Expense Report',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.weekly-expense-report',
        );
    }
}
