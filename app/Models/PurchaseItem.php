<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_id
 * @property int $product_id
 * @property int $quantity
 * @property string $unit_cost
 * @property string|null $original_unit_price
 * @property string $discount_amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $amount
 * @property Purchase $purchase
 * @property Product $product
 */
#[Fillable(['purchase_id', 'product_id', 'quantity', 'unit_cost', 'original_unit_price', 'discount_amount', 'tax_rate', 'tax_amount', 'gross_amount', 'amount', 'currency', 'original_description', 'sat_product_code', 'product_identification', 'original_unit', 'sat_unit_code', 'original_quantity', 'original_unit_value', 'original_amount', 'original_discount', 'original_tax_breakdown', 'commercial_quantity', 'inventory_unit', 'inventory_quantity', 'conversion_factor', 'original_payload'])]
class PurchaseItem extends Model
{
    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'original_unit_price' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'gross_amount' => 'decimal:4',
            'amount' => 'decimal:2',
            'original_quantity' => 'decimal:4',
            'original_unit_value' => 'decimal:4',
            'original_amount' => 'decimal:4',
            'original_discount' => 'decimal:4',
            'original_tax_breakdown' => 'array',
            'commercial_quantity' => 'decimal:4',
            'inventory_quantity' => 'integer',
            'conversion_factor' => 'decimal:6',
            'original_payload' => 'array',
        ];
    }
}
