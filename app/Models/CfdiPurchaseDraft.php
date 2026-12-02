<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $status
 * @property array<string, mixed> $original_payload
 * @property array<string, mixed> $edited_payload
 * @property string $original_xml_path
 * @property string $original_xml_hash
 * @property string $filename
 * @property int|null $file_size
 * @property string|null $cfdi_uuid
 * @property int|null $supplier_id
 * @property int|null $purchase_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property User $user
 */
#[Fillable([
    'user_id',
    'status',
    'original_payload',
    'edited_payload',
    'original_xml_path',
    'original_xml_hash',
    'filename',
    'file_size',
    'cfdi_uuid',
    'cfdi_series',
    'cfdi_folio',
    'supplier_id',
    'purchase_id',
    'confirmed_by',
    'confirmed_at',
])]
class CfdiPurchaseDraft extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_payload' => 'array',
            'edited_payload' => 'array',
            'file_size' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }
}
