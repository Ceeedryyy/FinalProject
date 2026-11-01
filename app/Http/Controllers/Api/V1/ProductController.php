<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends APIController
{
    /**
     * GET /api/v1/products
     * Returns 15 products per page, transformed by ProductResource.
     */
    public function index(): AnonymousResourceCollection
    {
        // ?include=author: eager load the authors in one extra query
        if ($this->include('author')) {
            return ProductResource::collection(Product::with('author')->paginate());
        }    

        return ProductResource::collection(Product::paginate());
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
     * Update the specified resource in storage.
     */
    // public function update(Request $request, string $id)
    // {
    //     //
    // }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
