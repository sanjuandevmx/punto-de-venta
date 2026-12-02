<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $sku
 * @property string|null $barcode
 * @property string|null $description
 * @property string $unit
 * @property string $cost
 * @property string $price
 * @property bool $active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property InventoryStock|null $stock
 */
#[Fillable(['name', 'sku', 'barcode', 'sat_product_code', 'sat_unit_code', 'description', 'unit', 'cost', 'price', 'active'])]
class Product extends Model
{
    /**
     * Stock held in the main warehouse.
     *
     * @return HasOne<InventoryStock, $this>
     */
    public function stock(): HasOne
    {
        return $this->hasOne(InventoryStock::class)
            ->where('warehouse_id', Warehouse::main()->id);
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }
}
