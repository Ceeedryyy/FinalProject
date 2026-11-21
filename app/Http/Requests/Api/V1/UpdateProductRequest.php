<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Validation\Rule;

/**
 * Validates the body of PATCH /products/{product}: only the fields sent are checked.
 */

class UpdateProductRequest extends BaseProductRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate rules for updating a product.
     */
    public function rules(): array
    {
        $user = $this->user();
        
        // If no user (e.g., during documentation generation), allow sometimes
        $userRelationshipRules = (!$user || $user->tokenCan(Abilities::UpdateProduct))
            ? ['sometimes', 'integer', 'exists:users,id']
            : ['prohibited'];

        return [
            'data.attributes.product' => 'sometimes|string',
            'data.attributes.description' => "sometimes|string",
            'data.attributes.status' => 'sometimes|string|in:A,C,H,X',
            'data.relationships.user.data.id' => $userRelationshipRules,
        ];
    }
}
