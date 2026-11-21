<?php 

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthorsController;
use App\Http\Controllers\Api\V1\UserProductsController; 


// Public routes: no token needed
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes: the auth:api mmiddleware rejects requests without a valid token (401)
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
    // GET /products (list), GET /products/{product}, and POST /products (create).
    Route::apiResource('products', ProductController::class)->only(['index', 'show', 'store', 'destroy']);

    //PUT replaces the whole product (our own method name: replace)
    Route::put('products/{product}',[ProductController::class, 'replace']);

    // PATCH updates only the fields that were sent
    Route::patch('products/{product}', [ProductController::class, 'update']);

    // Auhtors are read only: list and show
    Route::apiResource('authors', AuthorsController::class)->only(['index', 'show']); 
    
    // Products of one user: GET /users/{user}/products
    Route::apiResource('users.products', UserProductsController::class)
        ->only(['index', 'store', 'destroy'])
        ->scoped(); // the product must belong to the user in the URL (otherwise 404)

    // PUT and PATCH use our own method names, so they are registered by hand
    Route::put('users/{user}/products/{product}', [UserProductsController::class, 'replace'])
        ->scopeBindings();

    Route::patch('users/{user}/products/{product}', [UserProductsController::class, 'update'])
        ->scopeBindings();

    // Both POST and PUT replace a product; POST is supported for nested clients.
    Route::post('users/{user}/products/{product}', [UserProductsController::class, 'replace'])
        ->scopeBindings();

    Route::put('users/{user}/products/{product}', [UserProductsController::class, 'replace'])
        ->scopeBindings();

    // PATCH updates only the fields that were sent
    Route::patch('users/{user}/products/{product}', [UserProductsController::class, 'update'])
        ->scopeBindings();
});