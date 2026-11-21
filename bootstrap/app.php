<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        // Default API routes are disabled: we register versioned routes in "then" below.
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Runs after the other reoutes are registered
        then: function () {
            // Version 1 of the API: every URL starts with /api/v1
            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/api_v1.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer with JSON (never an HTML page) for URLs that start with api/
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Handle authentication errors (401)
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated',
                    'errors' => [
                        [
                            'message' => rtrim($exception->getMessage(), '.'),
                        ],
                    ],
                    'status' => 401,
                ], 401);
            }

            return null;
        });

        // Handle model not found errors (404)
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $exception, Request $request) {
            if ($request->is('api/*')) {
                $model = class_basename($exception->getModel());
                return response()->json([
                    'message' => "$model not found",
                    'source' => $model,
                    'status' => 404,
                ], 404);
            }

            return null;
        });

        // Handle route not found errors (404)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'The requested resource was not found',
                    'source' => 'Route',
                    'status' => 404,
                ], 404);
            }

            return null;
        });

        // Handle method not allowed errors (405)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'The HTTP method is not allowed for this route',
                    'status' => 405,
                ], 405);
            }

            return null;
        });

        // Handle validation errors (422)
        $exceptions->render(function (\Illuminate\Validation\ValidationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors(),
                    'status' => 422,
                ], 422);
            }

            return null;
        });
    })->create();
