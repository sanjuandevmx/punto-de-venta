<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property int $supplier_id
 * @property int $purchase_item_id
 * @property string $product_name_snapshot
 * @property string $supplier_name_snapshot
 * @property string $previous_cost
 * @property string $new_cost
 * @property string $variation_percent
 * @property Carbon $purchase_date
 * @property string $status
 * @property Carbon|null $acknowledged_at
 * @property Product $product
 * @property Supplier $supplier
 */
#[Fillable([
    'product_id',
    'supplier_id',
    'purchase_item_id',
    'product_name_snapshot',
    'supplier_name_snapshot',
    'previous_cost',
    'new_cost',
    'variation_percent',
    'purchase_date',
    'status',
    'acknowledged_at',
])]
class PriceAlert extends Model
{
    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_cost' => 'decimal:4',
            'new_cost' => 'decimal:4',
            'variation_percent' => 'decimal:4',
            'purchase_date' => 'date',
            'acknowledged_at' => 'datetime',
        ];
    }
}
