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
     * Validation rules for updating a product. "sometimes" means:
     * validate the field only when it was sent.
     */
    public function rules(): array
    {
        $productOwnerId = $this->route('product')->user_id;
        $userRelationshipRules = ['sometimes', 'integer', 'exists:users,id'];

        if (! $this->user()->tokenCan(Abilities::UpdateProduct)) {
            $userRelationshipRules[] = Rule::in([$productOwnerId]);
        }

        return [
            'data.attributes.product' => 'sometimes|string',
            'data.attributes.description' => "sometimes|string",
            'data.attributes.status' => 'sometimes|string|in:A,C,H,X',
            'data.relationships.user.data.id' => $userRelationshipRules,
        ];
    }
}
