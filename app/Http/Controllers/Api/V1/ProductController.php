<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use App\Http\Filters\V1\ProductFilter;
use App\Http\Requests\Api\V1\StoreProductsRequest;
use App\Http\Requests\Api\V1\ReplaceProductRequest;
use App\Http\Requests\Api\V1\UpdateProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends APIController
{
    /**
     * GET /api/v1/products
     * Returns 15 products per page, transformed by ProductResource.
     */
    public function index(ProductFilter $filters): AnonymousResourceCollection
    {
        // Apply the filters from the URL (?status=A. ?product=*x*, ?include=author ...)
        return ProductResource::collection(
            Product::filter($filters)->paginate()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    // public function store(Request $request)
    // {
    //     //
    // }

    /**
     * Get /api/v1/products/{product}
     * Returns one product. Larave; loads it from the URL (route model binding)
     * and answers 404 by itself when it does not exist
     */
    public function show(Product $product)
    {
        // ?include=author: load the author of this product
        if ($this->include('author')) {
            return new ProductResource($product->load('author'));
        }
        return new ProductResource($product);
    }

    /**
     * POST /api/v1/products
     */
    public function store(StoreProductsRequest $request): JsonResponse
    {
        if (! $this->isAble('create', Product::class)) {
            return $this->notAuthorized('You are not authorized to create products');
        }

        $attributes = $request->mappedAttributes();
        unset($attributes['user_id']);
        $attributes['description'] = $attributes['description'] ?? '';

        $product = $request->user()->products()->create($attributes);

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, string $id)
    // {
    //     //
    // }

    /**
     * Delete /api/v1/products/{products}
     * Deletes the product. A missing product never reaches this method: Laravel answers 404.
     */
    public function destroy(Product $product): JsonResponse
    {
        if (! $this->isAble('delete', $product)) {
            return $this->notAuthorized('You are not authorized to delete that resource');
        }

        $product->delete();

        return $this->ok('Product successfully deleted');
    }

    /**
     * PUT /api/v1/products/{product}
     * Replaces the whole product: every field must be sent.
     */
    public function replace(ReplaceProductRequest $request, Product $product): ProductResource|JsonResponse
    {
        if (! $this->isAble('replace', $product)) {
            return $this->notAuthorized('You are not authorized to replace that resource');
        }

        $product->update($request->mappedAttributes([
            'data.product' => 'product',
            'data.description' => 'description',
            'data.status' => 'status',
            'relationships.user.data.id' => 'user_id',
        ]));

        return new ProductResource($product);
    }

    /**
     * PATCH /api/v1/products/{product}
     * Updates only the fields that were sent, but only if the policy allows it.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource|JsonResponse
    {
        // Ask ProductPolicy::update() (owner, or a user holding the broader ability)
        if ($this->isAble('update', $product)) {
            $product->update($request->mappedAttributes());

            return new ProductResource($product);

        }
        return $this->notAuthorized('You are not authorized to update that resource');

    }
}
