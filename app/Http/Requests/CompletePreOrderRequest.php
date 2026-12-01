<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompletePreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('preorders.process');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(array_keys(config('pos.payment_methods', [])))],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
