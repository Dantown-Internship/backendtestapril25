<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendWeeklyExpenseReport implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public int $uniqueFor = 604800;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public readonly string $startsAt;

    public readonly string $endsAt;

    public function __construct(
        public readonly int $companyId,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
    ) {
        $this->startsAt = CarbonImmutable::instance($startsAt)->utc()->toIso8601String();
        $this->endsAt = CarbonImmutable::instance($endsAt)->utc()->toIso8601String();
        $this->onQueue('reports');
    }

    public function uniqueId(): string
    {
        return "company:{$this->companyId}:{$this->startsAt}:{$this->endsAt}";
    }

    public function handle(): void
    {
        $company = Company::query()->find($this->companyId);

        if (! $company) {
            return;
        }

        $admins = $company->users()
            ->where('role', UserRole::Admin)
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        if ($admins->isEmpty()) {
            return;
        }

        $start = CarbonImmutable::parse($this->startsAt)->utc();
        $end = CarbonImmutable::parse($this->endsAt)->utc();
        $expenseQuery = $company->expenses()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);
        $totals = (clone $expenseQuery)
            ->selectRaw('COUNT(*) as expense_count, COALESCE(SUM(amount), 0) as total_amount')
            ->firstOrFail();
        $categories = (clone $expenseQuery)
            ->selectRaw('category, COUNT(*) as expense_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('category')
            ->orderBy('category')
            ->get()
            ->map(fn ($row): array => [
                'category' => $row->category,
                'expense_count' => (int) $row->expense_count,
                'total_amount' => $this->formatAmount($row->total_amount),
            ])
            ->all();

        $mailable = new WeeklyExpenseReport(
            companyName: $company->name,
            startsAt: $start,
            endsAt: $end,
            timezone: (string) config('reports.timezone'),
            expenseCount: (int) $totals->expense_count,
            totalAmount: $this->formatAmount($totals->total_amount),
            categories: $categories,
        );
        $pendingMail = Mail::to($admins->first());

        if ($admins->count() > 1) {
            $pendingMail->bcc($admins->slice(1));
        }

        $pendingMail->send($mailable);
    }

    private function formatAmount(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
