<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only view of users who have written products.
 */
class AuthorsController extends Controller
{
    /**
     * GET /api/v1/authors
     * Lists only users who own at least one product, 15 per page.
     */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::has('products')->paginate(15));
    }

    /**
     * GET /api/v1/authors/{author}
     * Returns one author (route model binding loads the User).
     */
    public function show(User $author): UserResource
    {
        abort_unless($author->products()->exists(), 404);

        return new UserResource($author);
    }
}
