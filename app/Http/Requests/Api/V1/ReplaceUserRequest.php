<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Validates the body of PUT /users/{user}
 */
class ReplaceUserRequest extends FormRequest
{
    /**
     * Authorization is handled by the controller policy check
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * PUT replaces the whole resource, so all fields are required.
     */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'password' => ['required', 'string', 'min:8'],
            'is_manager' => ['required', 'boolean'],
        ];
    }

    /**
     * Hash the password after validation.
     */
    protected function passedValidation(): void
    {
        $this->merge([
            'password' => Hash::make($this->password),
        ]);
    }
}
