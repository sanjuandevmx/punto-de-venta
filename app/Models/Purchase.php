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
 * @property int $supplier_id
 * @property int|null $user_id
 * @property Carbon $purchase_date
 * @property string $subtotal
 * @property string $taxes
 * @property string $total
 * @property string $currency
 * @property string $exchange_rate
 * @property string|null $notes
 * @property string $status
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Supplier $supplier
 * @property User|null $user
 */
#[Fillable(['folio', 'supplier_id', 'user_id', 'purchase_date', 'subtotal', 'taxes', 'total', 'notes', 'currency', 'exchange_rate', 'status', 'cfdi_uuid', 'cfdi_version', 'cfdi_series', 'cfdi_folio', 'cfdi_original_total', 'xml_file_path', 'xml_file_hash', 'import_source', 'imported_by', 'imported_at', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class Purchase extends Model
{
    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PurchaseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /**
     * @return HasOne<PurchaseCfdi, $this>
     */
    public function cfdi(): HasOne
    {
        return $this->hasOne(PurchaseCfdi::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === 'ANULADO';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'taxes' => 'decimal:2',
            'total' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'cancelled_at' => 'datetime',
        ];
    }
}
