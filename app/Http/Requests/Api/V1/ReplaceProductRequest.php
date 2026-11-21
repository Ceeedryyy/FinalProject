<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/**
 * Validates the body of PUT /products/{product}: every field is required.
 */

class ReplaceProductRequest extends BaseProductRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * PUT replaces the whole resource, so nothing may be missing.
     * When under /users/{user}/products, the user_id comes from the URL.
     */
    public function rules(): array
    {
        // For user-scoped routes, simpler validation
        if ($this->route('user') !== null) {
            return [
                'data' => ['required', 'array'],
                'data.attributes' => ['required', 'array'],
                'data.attributes.product' => ['required', 'string'],
                'data.attributes.description' => ['required', 'string'],
                'data.attributes.status' => ['required', 'string', 'in:A,C,H,X'],
            ];
        }

        // For non-scoped routes, require full relationship data
        return [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.product' => ['required', 'string'],
            'data.attributes.description' => ['required', 'string'],
            'data.attributes.status' => ['required', 'string', 'in:A,C,H,X'],
            'data.relationships' => ['required', 'array'],
            'data.relationships.user' => ['required', 'array'],
            'data.relationships.user.data' => ['required', 'array'],
            'data.relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
