<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use App\Traits\LogActivity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

final class ExpenseService
{
    use LogActivity;

    
    /**
     * @param  array{search?: string|null, page?: int}  $filters
     */
    public function indexPage(array $filters = []): LengthAwarePaginator
    {
        $companyId = (int) Auth::user()->company_id;

        if (! $this->shouldCache($filters)) {
            return $this->query($filters)->latest()->paginate(15);
        }

        $key = "expenses:company:{$companyId}";

        return Cache::remember($key, 600, function () use ($filters): LengthAwarePaginator {
            return $this->query($filters)->latest()->paginate(15);
        });
    }

    /**
     * @param  array{title: string, amount: numeric-string|float, category: string}  $data
     */
    public function create(array $data, User $user): Expense
    {
        $expense = Expense::query()
            ->create([
                'title' => $data['title'],
                'amount' => $data['amount'],
                'category' => $data['category'],
                'user_id' => $user->id,
            ])
            ->load(['user', 'company']);

        $this->forgetListCache((int) $user->company_id);

        return $expense;
    }

    /**
     * @param  array{title?: string, amount?: numeric-string|float, category?: string}  $data
     */
    public function update(Expense $expense, array $data): Expense
    {
        $old = $this->expenseAuditSnapshot($expense);

        $expense->update($data);

        $expense->refresh();

        $this->logExpenseUpdated($expense, $old, $this->expenseAuditSnapshot($expense));

        $this->forgetListCache((int) $expense->company_id);

        return $expense->load(['user', 'company']);
    }

    public function delete(Expense $expense): void
    {
        $companyId = (int) $expense->company_id;
        $old = $this->expenseAuditSnapshot($expense);

        $this->logExpenseDeleted($expense, $old);

        $expense->delete();

        $this->forgetListCache($companyId);
    }

    /**
     * @param  array{search?: string|null, page?: int}  $filters
     */
    private function shouldCache(array $filters): bool
    {
        if (! empty($filters['search'])) {
            return false;
        }

        return ($filters['page'] ?? 1) === 1;
    }

    private function forgetListCache(int $companyId): void
    {
        Cache::forget("expenses:company:{$companyId}");
    }

    /**
     * @param  array{search?: string|null}  $filters
     * @return Builder<Expense>
     */
    private function query(array $filters): Builder
    {
        $query = Expense::query()->with(['user', 'company']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $builder) use ($search): void {
                $builder->whereLike('title', $search)
                    ->orWhereLike('category', $search);
            });
        }

        return $query;
    }
}
