<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Reusable helpers that return JSON response in one consisten format.
 * Any controller (or the execeptio handler) can pull them iin with "use ApiResponses:".
 */

trait ApiResponses
{
    /**
     * Shortcut for a 200 OK response.
     * Most successful requests only need a message and, optionally, some data.
     */
    protected function ok(string $message, mixed $data = null): JsonResponse
    {
        return $this->success($message, $data, 200);
    }

    /**
     * Generic success response.
     *The status code is sent in the body and as the real HTTP status of the response.
     */
    protected function success(string $message, mixed $data = null, int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'message' => $message,
            'status' => $statusCode,
        ], $statusCode);
    }

    /**
     * Error response with a single message or multiple errors.
     * Supports both simple error messages and Laravel validation errors.
     */
    protected function error(string|array $message, int $statusCode, array $errors = []): JsonResponse
    {
        $response = [
            'message' => is_string($message) ? $message : 'Validation failed',
            'status' => $statusCode,
        ];

        // If errors array provided, include it
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        // If message is an array, treat it as errors
        if (is_array($message)) {
            $response['errors'] = $message;
            $response['message'] = 'Validation failed';
        }

        return response()->json($response, $statusCode);
    }

    /**
     * 401 Forbidden: the user is logged in but is not allowed to do this.
     */
    protected function notAuthorized(string $message): JsonResponse
    {
        return $this->error($message, 403);
    }

}
