<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\Repository;

class ExpenseListCache
{
    private const SORT = 'created_at_desc,id_desc';

    public function __construct(private readonly Repository $cache) {}

    /**
     * @param  Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function remember(
        int $companyId,
        string $search,
        int $page,
        int $perPage,
        Closure $callback,
    ): array {
        return $this->cache->remember(
            $this->listKey($companyId, $search, $page, $perPage),
            now()->addMinutes((int) config('cache.expense_list_ttl_minutes', 5)),
            $callback,
        );
    }

    public function invalidateCompany(int $companyId): void
    {
        $key = $this->generationKey($companyId);

        if ($this->cache->increment($key) === false
            && ! $this->cache->add($key, 1, now()->addYears(10))) {
            $this->cache->increment($key);
        }
    }

    public function listKey(int $companyId, string $search, int $page, int $perPage): string
    {
        $filters = hash('sha256', json_encode([
            'search' => trim($search),
            'page' => $page,
            'per_page' => $perPage,
            'sort' => self::SORT,
        ], JSON_THROW_ON_ERROR));

        return sprintf(
            'expenses:company:%d:generation:%d:list:%s',
            $companyId,
            $this->generation($companyId),
            $filters,
        );
    }

    public function generation(int $companyId): int
    {
        return (int) $this->cache->get($this->generationKey($companyId), 0);
    }

    private function generationKey(int $companyId): string
    {
        return "expenses:company:{$companyId}:generation";
    }
}
