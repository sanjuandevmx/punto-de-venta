<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property string $from_unit
 * @property string $to_unit
 * @property string $factor
 * @property Product $product
 */
#[Fillable(['product_id', 'from_unit', 'to_unit', 'factor'])]
class ProductUnitConversion extends Model
{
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
        return ['factor' => 'decimal:6'];
    }
}
