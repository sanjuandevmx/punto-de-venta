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
 * @property int $purchase_id
 * @property int|null $purchase_item_id
 * @property string $invoice_number
 * @property string $product_name_snapshot
 * @property string|null $product_sku_snapshot
 * @property string $supplier_name_snapshot
 * @property Carbon $purchase_date
 * @property string $quantity
 * @property string $unit_of_measure
 * @property string $original_unit_price
 * @property string $discount_amount
 * @property string $discount_per_unit
 * @property string $net_unit_cost
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $gross_unit_cost
 * @property string $currency
 * @property string $exchange_rate
 * @property string|null $base_quantity
 * @property string|null $base_unit
 * @property string|null $unit_conversion_factor
 * @property string|null $normalized_net_unit_cost
 * @property string|null $normalized_gross_unit_cost
 * @property bool $conversion_available
 * @property string $status
 * @property Carbon|null $cancelled_at
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Product $product
 * @property Supplier $supplier
 * @property Purchase $purchase
 * @property PurchaseItem|null $purchaseItem
 */
#[Fillable([
    'product_id',
    'supplier_id',
    'purchase_id',
    'purchase_item_id',
    'invoice_number',
    'cfdi_uuid',
    'product_name_snapshot',
    'product_sku_snapshot',
    'supplier_name_snapshot',
    'purchase_date',
    'quantity',
    'unit_of_measure',
    'original_unit_price',
    'discount_amount',
    'discount_per_unit',
    'net_unit_cost',
    'tax_rate',
    'tax_amount',
    'gross_unit_cost',
    'currency',
    'exchange_rate',
    'base_quantity',
    'base_unit',
    'unit_conversion_factor',
    'normalized_net_unit_cost',
    'normalized_gross_unit_cost',
    'conversion_available',
    'status',
    'cancelled_at',
    'cancelled_by',
    'created_by',
    'source',
])]
class ProductPurchasePriceHistory extends Model
{
    protected $table = 'product_purchase_price_history';

    public const VALID = 'VIGENTE';

    public const CANCELLED = 'ANULADO';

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
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<PurchaseItem, $this>
     */
    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'quantity' => 'decimal:4',
            'original_unit_price' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'discount_per_unit' => 'decimal:4',
            'net_unit_cost' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'gross_unit_cost' => 'decimal:4',
            'exchange_rate' => 'decimal:6',
            'base_quantity' => 'decimal:4',
            'unit_conversion_factor' => 'decimal:6',
            'normalized_net_unit_cost' => 'decimal:4',
            'normalized_gross_unit_cost' => 'decimal:4',
            'conversion_available' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }
}
