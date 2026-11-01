<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only view of users who have written products.
 */
class AuthorsController extends APIController
{
    /**
     * GET /api/v1/authors
     * Lists only users who own at least one product, 15 per page.
     */
    public function index(): AnonymousResourceCollection
    {
        // ?include=products: load each author's products in one extra query
        if ($this->include('products')) {
            return UserResource::collection(User::has('products')->with('products')->paginate());
        }

        return UserResource::collection(User::has('products')->paginate(15));
    }

    /**
     * GET /api/v1/authors/{author}
     * Returns one author (route model binding loads the User).
     */
    public function show(User $author): UserResource
    {
        // ?include=products: load the author's products
        if ($this->include('products')) {
            return new UserResource($author->load('products'));
        }
        abort_unless($author->products()->exists(), 404);

        return new UserResource($author);
    }
}
