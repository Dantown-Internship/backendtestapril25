<?php

namespace App\DataTables;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;

class UserDataTable extends DataTable
{
    public function __construct()
    {
        // User has no tenant global scope, so scope the base query to the
        // authenticated admin's company explicitly.
        parent::__construct(User::query()->where('company_id', auth()->user()->company_id));
    }

    public function paginate(Request $request)
    {
        $this->setAllowedFilters([
            AllowedFilter::callback('search', [$this, 'applySearchFilter']),
            AllowedFilter::exact('role'),
        ]);
        $this->setAllowedSorts(['created_at', 'name']);
        $this->setDefaultSort('-created_at');

        return parent::paginateResults($request);
    }

    public function applySearchFilter($query, $value): void
    {
        $query->where(function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
                ->orWhere('email', 'like', "%{$value}%");
        });
    }
}
