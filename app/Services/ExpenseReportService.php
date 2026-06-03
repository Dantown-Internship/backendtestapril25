<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Models\Expense;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

final class ExpenseReportService
{
    /**
     * @return array{
     *     period_start: string,
     *     period_end: string,
     *     total_amount: string,
     *     expense_count: int,
     *     by_category: array<string, array{count: int, total: string}>
     * }
     */
    public function forCompany(Company $company, CarbonInterface $from, CarbonInterface $to): array
    {
        $expenses = Expense::query()
            ->where('company_id', $company->id)
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $grouped = $expenses->groupBy('category');

        $byCategory = $grouped
            ->map(fn (Collection $items, string $category) => [
                'count' => $items->count(),
                'total' => Number::format((float) $items->sum('amount')),
            ])
            ->all();

        return [
            'period_start' => $from->toDateString(),
            'period_end' => $to->toDateString(),
            'total_amount' => Number::format((float) $expenses->sum('amount')),
            'expense_count' => $expenses->count(),
            'by_category' => $byCategory,
        ];
    }
}
