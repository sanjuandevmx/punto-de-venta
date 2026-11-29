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
 * @property int $supplier_id
 * @property int|null $user_id
 * @property Carbon $purchase_date
 * @property string $subtotal
 * @property string $taxes
 * @property string $total
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Supplier $supplier
 * @property User|null $user
 */
#[Fillable(['folio', 'supplier_id', 'user_id', 'purchase_date', 'subtotal', 'taxes', 'total', 'notes'])]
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'taxes' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }
}
