<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductSerialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('inventory.update');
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
            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(fn ($query) => $query->where('active', true)),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'serials' => ['required', 'array', 'min:1', 'max:200'],
            'serials.*.serial_number' => [
                'required',
                'string',
                'max:100',
                'distinct',
                Rule::unique('product_serials', 'serial_number'),
            ],
        ];
    }
}
