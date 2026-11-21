<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\ReplaceUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * User management endpoints (managers only)
 */
class UsersController extends APIController
{
    /**
     * GET /api/v1/users
     * Lists all users (managers only).
     */
    public function index(): AnonymousResourceCollection|JsonResponse
    {
        if (! $this->isAble('viewAny', User::class)) {
            return $this->notAuthorized('You are not authorized to view users');
        }

        return UserResource::collection(User::paginate());
    }

    /**
     * GET /api/v1/users/{user}
     * Shows a specific user (managers only).
     */
    public function show(User $user): UserResource|JsonResponse
    {
        if (! $this->isAble('view', $user)) {
            return $this->notAuthorized('You are not authorized to view this user');
        }

        return new UserResource($user);
    }

    /**
     * POST /api/v1/users
     * Creates a new user (managers only).
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        if (! $this->isAble('create', User::class)) {
            return $this->notAuthorized('You are not authorized to create users');
        }

        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/v1/users/{user}
     * Replaces a user (managers only).
     */
    public function replace(ReplaceUserRequest $request, User $user): UserResource|JsonResponse
    {
        if (! $this->isAble('replace', $user)) {
            return $this->notAuthorized('You are not authorized to replace this user');
        }

        $user->update($request->validated());

        return new UserResource($user);
    }

    /**
     * PATCH /api/v1/users/{user}
     * Updates a user (managers only).
     */
    public function update(UpdateUserRequest $request, User $user): UserResource|JsonResponse
    {
        if (! $this->isAble('update', $user)) {
            return $this->notAuthorized('You are not authorized to update this user');
        }

        $user->update($request->validated());

        return new UserResource($user);
    }

    /**
     * DELETE /api/v1/users/{user}
     * Deletes a user (managers only).
     */
    public function destroy(User $user): JsonResponse
    {
        if (! $this->isAble('delete', $user)) {
            return $this->notAuthorized('You are not authorized to delete this user');
        }

        $user->delete();

        return $this->ok('User successfully deleted');
    }
}
