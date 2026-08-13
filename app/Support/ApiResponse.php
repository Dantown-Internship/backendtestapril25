<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApiResponse
{
    /**
     * Success envelope: {success, message, data}.
     *
     * Paginated resource collections only resolve their pagination metadata
     * (links/meta) when they are the top-level response, so we lift them
     * into the envelope here.
     */
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        if ($data instanceof AnonymousResourceCollection && $data->resource instanceof Paginator) {
            $payload = $data->response()->getData(true);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $payload['data'],
                'meta' => $payload['meta'],
                'links' => $payload['links'],
            ], $status);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Error envelope: {success, message, errors}.
     */
    public static function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
