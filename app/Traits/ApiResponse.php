<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    public function sendErrorResponse(?string $message, $errors = null, int $code = 400, $headers = []): JsonResponse
    {
        return response()->json($this->sendResponse('failed', $message, errors: $errors), $code, $headers);
    }

    public function sendSuccessResponse(?string $message, $data = [], int $code = 200, $headers = []): JsonResponse
    {
        return response()->json($this->sendResponse('success', $message, $data), $code, $headers);
    }

    private function sendResponse($status, $message, $data = null, $errors = null)
    {
        return [
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
        ];
    }
}
