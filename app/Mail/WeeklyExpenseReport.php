<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class WeeklyExpenseReport extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The human-readable start of the covered period (d M Y).
     */
    private string $fromDate;

    /**
     * The human-readable end of the covered period (d M Y).
     */
    private string $toDate;

    /**
     * Create a new message instance.
     */
    public function __construct(public Company $company, public Collection $summary)
    {
        // Compute the covered period here so the view stays dumb. Note the
        // property names: Mailable already declares $from/$to as recipient
        // arrays, so those names are off-limits for date strings.
        $this->fromDate = now()->subWeek()->format('d M Y');
        $this->toDate = now()->format('d M Y');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->company->name}] Weekly Expense Report",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.weekly-expense-report',
            with: [
                'company' => $this->company,
                'summary' => $this->summary,
                'from' => $this->fromDate,
                'to' => $this->toDate,
            ],
        );
    }
}
