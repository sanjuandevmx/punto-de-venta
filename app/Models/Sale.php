<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $folio
 * @property int|null $pre_order_id
 * @property int $warehouse_id
 * @property int|null $user_id
 * @property Carbon $sale_date
 * @property string $subtotal
 * @property string $taxes
 * @property string $discount_percent
 * @property string $discount_amount
 * @property string $total
 * @property string $payment_method
 * @property string $status
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Warehouse $warehouse
 * @property User|null $user
 */
#[Fillable([
    'folio',
    'pre_order_id',
    'warehouse_id',
    'user_id',
    'sale_date',
    'subtotal',
    'taxes',
    'discount_percent',
    'discount_amount',
    'total',
    'payment_method',
    'notes',
    'status',
    'cancelled_at',
    'cancellation_reason',
])]
class Sale extends Model
{
    /**
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PreOrder, $this>
     */
    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PreOrder::class);
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * @return HasMany<SaleReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelada';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'taxes' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }
}
