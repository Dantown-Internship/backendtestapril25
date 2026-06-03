<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ExpenseService
{
    /**
     * @param  array{search?: string|null, per_page?: int}  $filters
     */
    public function indexPage(array $filters = []): LengthAwarePaginator
    {
        return $this->query($filters)->latest()->paginate(15);
    }

    /**
     * @param  array{title: string, amount: numeric-string|float, category: string}  $data
     */
    public function create(array $data, User $user): Expense
    {
        return Expense::query()
            ->create([
                'title' => $data['title'],
                'amount' => $data['amount'],
                'category' => $data['category'],
                'user_id' => $user->id,
            ])
            ->load(['user', 'company']);
    }

    /**
     * @param  array{title?: string, amount?: numeric-string|float, category?: string}  $data
     */
    public function update(Expense $expense, array $data): Expense
    {
        $expense->update($data);

        return $expense->refresh()->load(['user', 'company']);
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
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
                $builder->whereLike('title',  $search)
                    ->orWhereLike('category', $search);
            });
        }

        return $query;
    }
}
