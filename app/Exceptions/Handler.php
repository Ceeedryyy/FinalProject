<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e): mixed
    {
        // Only handle API requests (those that expect JSON)
        if ($request->is('api/*') || $request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Handle API exceptions with consistent JSON format.
     */
    protected function handleApiException($request, Throwable $e): JsonResponse
    {
        // Validation errors (422)
        if ($e instanceof ValidationException) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'status' => 422,
            ], 422);
        }

        // Authentication errors (401)
        if ($e instanceof AuthenticationException) {
            return response()->json([
                'message' => 'Unauthenticated',
                'errors' => [
                    [
                        'message' => 'You must be logged in to access this resource',
                    ],
                ],
                'status' => 401,
            ], 401);
        }

        // Model not found (404)
        if ($e instanceof ModelNotFoundException) {
            $model = class_basename($e->getModel());
            return response()->json([
                'message' => "$model not found",
                'source' => $model,
                'status' => 404,
            ], 404);
        }

        // Route not found (404)
        if ($e instanceof NotFoundHttpException || $e instanceof RouteNotFoundException) {
            return response()->json([
                'message' => 'The requested resource was not found',
                'source' => 'Route',
                'status' => 404,
            ], 404);
        }

        // Method not allowed (405)
        if ($e instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'message' => 'The HTTP method is not allowed for this route',
                'status' => 405,
            ], 405);
        }

        // Authorization errors (403) - handled by controller
        // Other errors - return generic 500
        $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
        
        return response()->json([
            'message' => $e->getMessage() ?: 'An error occurred while processing your request',
            'status' => $statusCode,
        ], $statusCode);
    }
}
