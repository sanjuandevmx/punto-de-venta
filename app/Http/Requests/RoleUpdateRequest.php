<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleUpdateRequest extends FormRequest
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
        $allowed = [];

        foreach (config('permissions.modules') as $name => $module) {
            foreach ($module['abilities'] as $ability => $label) {
                $allowed[] = "{$name}.{$ability}";
            }
        }

        return [
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allowed)],
        ];
    }
}
