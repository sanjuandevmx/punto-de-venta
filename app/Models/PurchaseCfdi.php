<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_id
 * @property string $uuid
 * @property string $version
 */
#[Fillable([
    'purchase_id',
    'version',
    'series',
    'folio',
    'uuid',
    'issue_date',
    'certification_date',
    'currency',
    'exchange_rate',
    'subtotal',
    'discount',
    'taxes_transferred',
    'taxes_withheld',
    'original_total',
    'type',
    'payment_method',
    'payment_form',
    'expedition_place',
    'emitter_rfc',
    'emitter_name',
    'emitter_tax_regime',
    'emitter_postal_code',
    'receiver_rfc',
    'receiver_name',
    'receiver_tax_regime',
    'receiver_postal_code',
    'cfdi_use',
    'original_payload',
    'edited_payload',
])]
class PurchaseCfdi extends Model
{
    protected $table = 'purchase_cfdi';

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
            'issue_date' => 'datetime',
            'certification_date' => 'datetime',
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:4',
            'discount' => 'decimal:4',
            'taxes_transferred' => 'decimal:4',
            'taxes_withheld' => 'decimal:4',
            'original_total' => 'decimal:4',
            'original_payload' => 'array',
            'edited_payload' => 'array',
        ];
    }
}
