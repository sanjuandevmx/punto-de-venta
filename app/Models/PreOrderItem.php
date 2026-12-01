<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pre_order_id
 * @property int $product_id
 * @property string $product_name_snapshot
 * @property string|null $sku_snapshot
 * @property int $quantity
 * @property string $unit_price
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $subtotal
 * @property string $total
 * @property array<int, string>|null $serial_numbers
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property PreOrder $preOrder
 * @property Product $product
 */
#[Fillable([
    'pre_order_id',
    'product_id',
    'product_name_snapshot',
    'sku_snapshot',
    'quantity',
    'unit_price',
    'tax_rate',
    'tax_amount',
    'subtotal',
    'total',
    'serial_numbers',
])]
class PreOrderItem extends Model
{
    /**
     * @return BelongsTo<PreOrder, $this>
     */
    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PreOrder::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return Attribute<array<int, string>|null, array<int, string>|null>
     */
    protected function serialNumbers(): Attribute
    {
        return Attribute::make(
            get: fn ($value): ?array => $value ? json_decode((string) $value, true) : null,
            set: fn ($value): ?string => $value === null ? null : (json_encode($value) ?: null),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }
}
