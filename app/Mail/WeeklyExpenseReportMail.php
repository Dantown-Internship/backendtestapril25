<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class WeeklyExpenseReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, object>  $summary
     */
    public function __construct(
        public Company $company,
        public Collection $summary,
        public float $total,
        public Carbon $start,
        public Carbon $end,
    ) {
        $this->onQueue('reports');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Weekly Expense Report for '.$this->company->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.weekly-expense-report',
            with: [
                'company' => $this->company,
                'summary' => $this->summary,
                'total' => $this->total,
                'start' => $this->start,
                'end' => $this->end,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
