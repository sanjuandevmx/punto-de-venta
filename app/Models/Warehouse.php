<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string $type
 * @property string|null $address
 * @property bool $active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name', 'code', 'type', 'address', 'active'])]
class Warehouse extends Model
{
    public const MATRIZ = 'matriz';

    public const SUCURSAL = 'sucursal';

    public const ALMACEN = 'almacen';

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return [self::SUCURSAL, self::ALMACEN];
    }

    public static function main(): self
    {
        /** @var self $warehouse */
        $warehouse = static::query()
            ->where('code', config('pos.warehouse', 'matriz'))
            ->orWhere('type', self::MATRIZ)
            ->firstOrFail();

        return $warehouse;
    }

    public function isMain(): bool
    {
        return $this->type === self::MATRIZ || $this->code === config('pos.warehouse', 'matriz');
    }

    /**
     * @return HasMany<InventoryStock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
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
            'active' => 'boolean',
        ];
    }
}
