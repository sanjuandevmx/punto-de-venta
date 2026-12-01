<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $folio
 * @property int|null $user_id
 * @property int $warehouse_id
 * @property string $status
 * @property string $subtotal
 * @property string $tax
 * @property string $total
 * @property string|null $notes
 * @property int|null $sale_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property User|null $user
 * @property Warehouse $warehouse
 * @property Sale|null $sale
 */
#[Fillable([
    'folio',
    'user_id',
    'warehouse_id',
    'status',
    'subtotal',
    'tax',
    'total',
    'notes',
    'processing_by',
    'processing_at',
    'completed_by',
    'completed_at',
    'sale_id',
    'cancelled_by',
    'cancelled_at',
    'expires_at',
])]
class PreOrder extends Model
{
    public const PENDIENTE = 'PENDIENTE';

    public const EN_PROCESO = 'EN_PROCESO';

    public const COMPLETADA = 'COMPLETADA';

    public const CANCELADA = 'CANCELADA';

    public const VENCIDA = 'VENCIDA';

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::PENDIENTE,
            self::EN_PROCESO,
            self::COMPLETADA,
            self::CANCELADA,
            self::VENCIDA,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * @return HasMany<PreOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PreOrderItem::class);
    }

    /**
     * @return HasMany<PreOrderAuditLog, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(PreOrderAuditLog::class);
    }

    /**
     * @return HasOne<Sale, $this>
     */
    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    public function isProcessable(): bool
    {
        return in_array($this->status, [self::PENDIENTE, self::EN_PROCESO], true)
            && ! $this->sale_id;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'processing_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
