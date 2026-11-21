<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Validates the body of PATCH /users/{user}
 */
class UpdateUserRequest extends FormRequest
{
    /**
     * Authorization is handled by the controller policy check
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * PATCH updates only the fields that were sent.
     */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'password' => ['sometimes', 'string', 'min:8'],
            'is_manager' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Hash the password if it was sent.
     */
    protected function passedValidation(): void
    {
        if ($this->has('password')) {
            $this->merge([
                'password' => Hash::make($this->password),
            ]);
        }
    }
}
