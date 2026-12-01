<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $warehouse_id
 * @property string $serial_number
 * @property string $status
 * @property int|null $sale_id
 * @property int|null $sale_item_id
 * @property int|null $inventory_transfer_id
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Product $product
 * @property Warehouse|null $warehouse
 * @property Sale|null $sale
 * @property SaleItem|null $saleItem
 * @property InventoryTransfer|null $transfer
 */
#[Fillable([
    'product_id',
    'warehouse_id',
    'serial_number',
    'status',
    'sale_id',
    'sale_item_id',
    'inventory_transfer_id',
    'notes',
])]
class ProductSerial extends Model
{
    public const ACTIVO = 'activo';

    public const VENDIDO = 'vendido';

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<SaleItem, $this>
     */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    /**
     * @return BelongsTo<InventoryTransfer, $this>
     */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(InventoryTransfer::class, 'inventory_transfer_id');
    }

    public function isSold(): bool
    {
        return $this->status === self::VENDIDO;
    }
}
