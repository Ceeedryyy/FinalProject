<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

/**
 * Validates the body of POST /users
 */
class StoreUserRequest extends FormRequest
{
    /**
     * Authorization is handled by the controller policy check
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for creating a user.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'is_manager' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation - hash the password.
     */
    protected function passedValidation(): void
    {
        $this->merge([
            'password' => Hash::make($this->password),
        ]);
    }
}
