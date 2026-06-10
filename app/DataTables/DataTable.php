<?php

namespace App\DataTables;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

class DataTable
{
    protected array $allowedFilters = [];

    protected array $allowedSorts = [];

    protected array $relationships = [];

    protected ?string $defaultSort = null;

    protected int $perPage = 15;

    public function __construct(protected Model|Builder|QueryBuilder|string $query) {}

    public function setAllowedFilters(array $filters): static
    {
        $this->allowedFilters = $filters;

        return $this;
    }

    public function setAllowedSorts(array $sorts): static
    {
        $this->allowedSorts = $sorts;

        return $this;
    }

    public function setRelationships(array|string $relationships): static
    {
        $this->relationships = is_array($relationships) ? $relationships : [$relationships];

        return $this;
    }

    public function setDefaultSort(string $sort): static
    {
        $this->defaultSort = $sort;

        return $this;
    }

    public function paginateResults(Request $request): LengthAwarePaginator
    {
        $this->defaultSort ??= '-created_at';

        return $this->createQuery($request)
            ->paginate(max(1, min($request->integer('perPage', $this->perPage), 100)))
            ->appends($request->except('page'));
    }

    protected function createQuery(Request $request): QueryBuilder|Builder
    {
        $builder = QueryBuilder::for($this->query, $request)
            ->defaultSort($this->defaultSort)
            ->allowedSorts(...$this->allowedSorts)
            ->allowedFilters(...$this->allowedFilters);

        return count($this->relationships) ? $builder->with($this->relationships) : $builder;
    }
}
