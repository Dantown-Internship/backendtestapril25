<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ExpenseObserver
{
    /**
     * A write changed the company's expense data — bump the cache version so
     * every cached list key for that company becomes stale.
     *
     * Read-modify-write instead of Cache::increment(): file/array stores
     * (used by tests) do not implement increment.
     */
    public function created(Expense $expense): void
    {
        $this->bumpCacheVersion($expense->company_id);
    }

    /**
     * Log the changed attributes (old and new) and bump the cache version.
     *
     * Written synchronously: the acting user's id is only reliably
     * available while the request is still in flight.
     */
    public function updated(Expense $expense): void
    {
        $this->bumpCacheVersion($expense->company_id);

        // A restore also fires `updated` (deleted_at cleared). The
        // `restored` event below already logs that operation — skip this
        // one, otherwise restores produce a meaningless audit diff.
        if (Arr::has($expense->getChanges(), 'deleted_at')) {
            return;
        }

        $changed = $expense->getChanges();
        $old = Arr::only($expense->getOriginal(), array_keys($changed));

        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => $expense->company_id,
            'action' => 'updated',
            'changes' => ['old' => $old, 'new' => $changed],
        ]);
    }

    /**
     * Log a soft delete (the row values still live on the model) and bump
     * the cache version.
     */
    public function deleted(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => $expense->company_id,
            'action' => 'deleted',
            'changes' => ['old' => $expense->getOriginal(), 'new' => null],
        ]);

        $this->bumpCacheVersion($expense->company_id);
    }

    /**
     * Log a restore and bump the cache version — the expense is back in
     * lists, so cached pages for the company are stale.
     */
    public function restored(Expense $expense): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => $expense->company_id,
            'action' => 'restored',
            'changes' => ['old' => null, 'new' => $expense->getOriginal()],
        ]);

        $this->bumpCacheVersion($expense->company_id);
    }

    private function bumpCacheVersion(int $companyId): void
    {
        try {
            $key = "expenses:version:{$companyId}";

            Cache::put($key, (int) Cache::get($key, 0) + 1);
        } catch (Throwable) {
            // A cache outage must never break expense writes.
        }
    }
}
