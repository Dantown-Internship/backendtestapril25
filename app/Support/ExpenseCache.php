<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Version-key cache invalidation: every company has a version counter;
 * list-cache keys embed it, so bumping the version orphans all stale
 * entries at once. Works on any cache driver (Redis, database, array).
 */
class ExpenseCache
{
    public static function versionKey(int $companyId): string
    {
        return "expenses.{$companyId}.version";
    }

    public static function version(int $companyId): int
    {
        return Cache::rememberForever(self::versionKey($companyId), fn () => 1);
    }

    public static function listKey(int $companyId, array $filters): string
    {
        ksort($filters);

        return sprintf('expenses.%d.v%d.%s', $companyId, self::version($companyId), md5(json_encode($filters)));
    }

    public static function bump(int $companyId): void
    {
        self::version($companyId); // seed if missing

        Cache::increment(self::versionKey($companyId));
    }
}
