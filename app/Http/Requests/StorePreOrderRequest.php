<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('preorders.create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.serial_numbers' => ['sometimes', 'array'],
            'items.*.serial_numbers.*' => ['string', 'max:100', 'distinct'],
        ];
    }
}
