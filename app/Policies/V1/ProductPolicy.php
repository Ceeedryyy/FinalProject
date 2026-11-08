<?php

namespace App\Policies\V1;

use App\Models\Product;
use App\Models\User;
use App\Permissions\V1\Abilities;

/**
 * Authorization rules for products. Each method returns true (allowed) or false (denied)
 * The rules read the abilities stored in the user's JWT.
 */

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->tokenCan(Abilities::CreateProduct)
            || $user->tokenCan(Abilities::CreateOwnProduct);
    }

    /**
     * May this user update a product with PATCH?
     */
    public function update(User $user, Product $product): bool
    {
        //Broad ability: any product
        if ($user->tokenCan(Abilities::UpdateProduct)) {
            return true;
        }

        // "Own" ability: only a product the user owns
        if ($user->tokenCan(Abilities::UpdateOwnProduct)) {
            return $user->id === $product->user_id;
        }

        return false;
    }

    /**
     * May this user replace a product with PUT? Replacement is manager-only.
     */
    public function replace(User $user, Product $product): bool
    {
        return $user->tokenCan(Abilities::ReplaceProduct);
    }

    /**
     * May this user delete this product?
     */
    public function delete(User $user, Product $product): bool
    {
        if ($user->tokenCan(Abilities::DeleteProduct)) {
            return true;
        }

        return $user->tokenCan(Abilities::DeleteOwnProduct)
            && $user->id === $product->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return false;
    }
}
