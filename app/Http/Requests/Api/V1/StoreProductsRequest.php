<?php

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Validates the body of POST /products and POST /users/{user}/products.
 */

class StoreProductsRequest extends BaseProductRequest
{
    /**
     * Who may send this request is decided later by ProductPolicy (Step 19)
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for creating a product.
     */
    public function rules(): array
    {
        $user = $this->user();
        $userIdAttribute = 'data.relationships.user.data.id';
        $routeUser = $this->route('user');

        if ($routeUser !== null) {
            $userIdRules = [
                'sometimes',
                'integer',
                'exists:users,id',
                Rule::in([$routeUser->getKey()]),
            ];
        } else {
            $userIdRules = ['required', 'integer', 'exists:users,id'];

            if ($user->tokenCan(Abilities::CreateOwnProduct)) {
                $userIdRules[] = 'size:'.$user->getKey();
            } else {
                $userIdRules[] = Rule::in([$user->getKey()]);
            }
        }

        $rules = [
            'data' => ['required', 'array'],
            'data.attributes' => ['required', 'array'],
            'data.attributes.product' => ['required', 'string'],
            'data.attributes.description' => ['required', 'string'],
            'data.attributes.status' => ['required', 'string', 'in:A,C,H,X'],
            $userIdAttribute => $userIdRules,
        ];

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $routeUser = $this->route('user');
                $authenticatedUser = $this->user();

                if (
                    $routeUser !== null
                    && $authenticatedUser->tokenCan(Abilities::CreateOwnProduct)
                    && $routeUser->getKey() !== $authenticatedUser->getKey()
                ) {
                    $validator->errors()->add(
                        'user',
                        'The user field must be '.$authenticatedUser->getKey().'.',
                    );
                }
            },
        ];
    }
}
