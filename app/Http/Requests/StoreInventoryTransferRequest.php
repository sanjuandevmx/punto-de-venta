<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('inventory.create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'from_warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'to_warehouse_id' => [
                'required',
                'integer',
                'different:from_warehouse_id',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'serial_numbers' => ['sometimes', 'array'],
            'serial_numbers.*' => ['string', 'max:100', 'distinct'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
