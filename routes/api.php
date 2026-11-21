<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Product;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\UserProductsController;
use App\Http\Controllers\Api\V1\UsersController;

// Authentication routes (public)
Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes
Route::prefix('v1')->middleware('auth:api')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/me', [AuthController::class, 'me']);

    // User management routes (managers only)
    Route::apiResource('users', UsersController::class);

    // Product routes (non-user-scoped)
    Route::apiResource('products', ProductController::class);

    // User products routes with scoped binding
    // The scoped() ensures that products are automatically filtered by the user in the URL
    Route::scopeBindings()->group(function () {
        Route::apiResource('users.products', UserProductsController::class);
    });
});

// TEMPORARY: delete later. Returns every product so we can see the seeded data.
Route::get('/products-temp', function () {
    return Product::all();
});