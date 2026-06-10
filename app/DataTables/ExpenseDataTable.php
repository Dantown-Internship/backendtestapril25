<?php

namespace App\DataTables;

use App\Models\Expense;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;

class ExpenseDataTable extends DataTable
{
    public function __construct()
    {
        parent::__construct(Expense::query());
    }

    public function paginate(Request $request)
    {
        $this->setRelationships(['user:id,uuid,name,email,role,company_id,created_at']);

        $this->setAllowedFilters([
            AllowedFilter::callback('search', [$this, 'applySearchFilter']),
            AllowedFilter::exact('category'),
        ]);
        $this->setAllowedSorts(['created_at', 'amount', 'title']);
        $this->setDefaultSort('-created_at');

        return parent::paginateResults($request);
    }

    public function applySearchFilter($query, $value): void
    {
        $query->where(function ($q) use ($value) {
            $q->where('title', 'like', "%{$value}%")
                ->orWhere('category', 'like', "%{$value}%");
        });
    }
}
