<?php

namespace App\Traits;

trait ApiResponseTrait
{
    /**
     * Return a success JSON response.
     */
    protected function successResponse($data, int $code = 200)
    {
        return response()->json($data, $code);
    }

    /**
     * Return a success message JSON response.
     */
    protected function successMessage(string $message, $data = [], int $code = 200)
    {
        $response = ['message' => $message];
        
        if (!empty($data)) {
            $response = array_merge($response, $data);
        }
        
        return response()->json($response, $code);
    }

    /**
     * Return an error JSON response.
     */
    protected function errorResponse(string $message, int $code = 400)
    {
        return response()->json(['message' => $message], $code);
    }
}
