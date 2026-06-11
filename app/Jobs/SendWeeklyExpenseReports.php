<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Mail\WeeklyExpenseReport;
use App\Models\Company;
use App\Models\Expense;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Rap2hpoutre\FastExcel\FastExcel;

class SendWeeklyExpenseReports implements ShouldQueue
{
    use Queueable;

    private const CHUNK_SIZE = 1000;

    public function handle(): void
    {
        $since = now()->subWeek();

        Company::query()
            ->with(['users' => fn ($q) => $q->where('role', Role::Admin)])
            ->lazyById(100)
            ->each(function (Company $company) use ($since) {
                $this->reportCompany($company, $since);
            });
    }

    private function reportCompany(Company $company, Carbon $since): void
    {
        if ($company->users->isEmpty()) {
            return;
        }

        $base = Expense::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->where('created_at', '>=', $since);

        $expenseCount = (clone $base)->count();
        $totalAmount = (int) (clone $base)->sum('amount');

        $reportPath = $expenseCount > 0
            ? $this->generateReport($company, $since, $expenseCount)
            : null;

        try {
            foreach ($company->users as $admin) {
                Mail::to($admin)->send(new WeeklyExpenseReport($company, $expenseCount, $totalAmount, $since, $reportPath));
            }
        } finally {
            if ($reportPath !== null) {
                Storage::delete($reportPath);
            }
        }
    }

    private function generateReport(Company $company, Carbon $since, int $total): string
    {
        $pages = (int) ceil($total / self::CHUNK_SIZE);
        $index = 0;

        $generator = function () use ($company, $since, $pages, &$index) {
            for ($page = 0; $page < $pages; $page++) {
                $expenses = Expense::withoutGlobalScope('company')
                    ->select('id', 'uuid', 'user_id', 'company_id', 'title', 'amount', 'category', 'created_at')
                    ->where('company_id', $company->id)
                    ->where('created_at', '>=', $since)
                    ->orderBy('created_at')
                    ->skip($page * self::CHUNK_SIZE)
                    ->take(self::CHUNK_SIZE)
                    ->with(['user' => fn ($q) => $q->select('id', 'name', 'email')])
                    ->get();

                foreach ($expenses as $expense) {
                    $index++;
                    yield [$expense, $index];
                }
            }
        };

        $tempFile = tmpfile();
        $tempPath = stream_get_meta_data($tempFile)['uri'];

        (new FastExcel($generator()))->export($tempPath, function (array $row) {
            [$expense, $index] = $row;

            return [
                'S/N' => $index,
                'Title' => $expense->title,
                'Category' => $expense->category,
                'Amount' => number_format($expense->amount / 100, 2),
                'Submitted By' => $expense->user?->name ?? 'N/A',
                'Date' => $expense->created_at?->format('d-m-Y H:i') ?? '',
            ];
        });

        $contents = file_get_contents($tempPath);
        fclose($tempFile);

        $fileName = sprintf('weekly-reports/expenses-%d-%d.xlsx', $company->id, now()->timestamp);
        Storage::put($fileName, $contents);

        return $fileName;
    }
}
