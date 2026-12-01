<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sale_id
 * @property int $product_id
 * @property int $quantity
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $unit_price
 * @property string $amount
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Sale $sale
 * @property Product $product
 */
#[Fillable(['sale_id', 'product_id', 'quantity', 'tax_rate', 'tax_amount', 'unit_price', 'amount'])]
class SaleItem extends Model
{
    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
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
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }
}
