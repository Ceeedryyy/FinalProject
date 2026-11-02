<?php

namespace App\Http\Requests\Api\V1;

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
     */
    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.product' => ['required', 'string'],
            'data.description' => ['required', 'string'],
            'data.status' => ['required', 'string', 'in:A,C,H,X'],
            'relationships' => ['required', 'array'],
            'relationships.user' => ['required', 'array'],
            'relationships.user.data' => ['required', 'array'],
            'relationships.user.data.id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
