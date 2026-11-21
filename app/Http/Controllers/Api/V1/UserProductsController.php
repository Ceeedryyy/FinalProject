<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Filters\V1\ProductFilter;
use App\Http\Requests\Api\V1\ReplaceProductRequest;
use App\Http\Requests\Api\V1\StoreProductsRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Products that belong to a one user: /api/v1/users/{user}/products
 */
class UserProductsController extends APIController
{
    /**
     * GET /api/v1/users/{user}/products
     * Lists only this user's products. All ProductFilter parameters work here too.
     */
    public function index(User $user, ProductFilter $filters): AnonymousResourceCollection
    {
        return ProductResource::collection(
            $user->products()->filter($filters)->paginate()
        );
    }

    /**
     * POST /api/v1/users/{user}/products
     * Creates a product for the user named in the URL.
     * The user_id comes from the URL, not from the request body.
     */
    public function store(StoreProductsRequest $request, User $user): ProductResource|JsonResponse
    {
        if (! $this->isAble('create', Product::class)) {
            return $this->notAuthorized('You are not authorized to create that resource.');
        }

        // Create product with user_id from the URL
        $attributes = $request->mappedAttributes();
        unset($attributes['user_id']); // Remove any user_id from request body
        
        $product = $user->products()->create($attributes);

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/v1/users/{user}/products/{product}
     * Replaces the whole product (managers only).
     * Scoped binding ensures the product belongs to the user in the URL.
     */
    public function replace(ReplaceProductRequest $request, User $user, Product $product): ProductResource|JsonResponse
    {
        if (! $this->isAble('replace', $product)) {
            return $this->notAuthorized('You are not authorized to replace that resource.');
        }

        $product->update($request->mappedAttributes());

        return new ProductResource($product);
    }

    /**
     * PATCH /api/v1/users/{user}/products/{product}
     * Updates only the fields that were sent.
     * Scoped binding ensures the product belongs to the user in the URL.
     */
    public function update(UpdateProductRequest $request, User $user, Product $product): ProductResource|JsonResponse
    {
        if (! $this->isAble('update', $product)) {
            return $this->notAuthorized('You are not authorized to update that resource.');
        }

        $product->update($request->mappedAttributes());

        return new ProductResource($product);
    }

    /**
     * DELETE /api/v1/users/{user}/products/{product}
     * Deletes the product. The scoped binding returns 404 if it is not this user's product.
     */
    public function destroy(User $user, Product $product): JsonResponse
    {
        if (! $this->isAble('delete', $product)) {
            return $this->notAuthorized('You are not authorized to delete that resource.');
        }

        $product->delete();

        return $this->ok('Product successfully deleted');
    }
}
