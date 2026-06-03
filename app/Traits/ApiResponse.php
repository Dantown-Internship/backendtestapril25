<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

trait ApiResponse
{
    public function successResponse($message = null, $data = [], $code = 200)
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    public function errorResponse($message = null, $errors = [], $code = 400)
    {
        return response()->json([
            'status' => false,
            'message' => $message,
            'errors' => $errors,
        ], $code);
    }

    protected function respondWithResource(JsonResource $resource, ?string $message = null, int $status = 200): JsonResponse
    {
        return $resource
            ->additional([
                'status' => true,
                'message' => $message,
            ])
            ->response()
            ->setStatusCode($status);
    }

    protected function respondWithCollection(ResourceCollection $collection, ?string $message = null, int $status = 200): JsonResponse
    {
        return $collection
            ->additional([
                'status' => true,
                'message' => $message,
            ])
            ->response()
            ->setStatusCode($status);
    }
}
