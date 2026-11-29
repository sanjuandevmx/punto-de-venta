<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('users.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Remove empty password fields so they do not trigger validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('password') === null) {
            $this->offsetUnset('password');
            $this->offsetUnset('password_confirmation');
        }
    }
}
