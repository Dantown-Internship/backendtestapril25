<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class Controller
{
    use ApiResponse;

    public function formatPaginateResponseData(string $name, LengthAwarePaginator $paginateData, string $key = 'data'): array
    {
        return [
            $name => [
                $key => $paginateData->items(),
                'current_page' => $paginateData->currentPage(),
                'per_page' => $paginateData->perPage(),
                'last_page' => $paginateData->lastPage(),
                'total' => $paginateData->total(),
                'from' => $paginateData->firstItem(),
                'to' => $paginateData->lastItem(),
                'prev_page_url' => $paginateData->previousPageUrl(),
                'next_page_url' => $paginateData->nextPageUrl(),
            ],
        ];
    }
}
