<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $cfdi_purchase_draft_id
 * @property int|null $purchase_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $field
 */
#[Fillable(['cfdi_purchase_draft_id', 'purchase_id', 'user_id', 'action', 'field', 'old_value', 'new_value'])]
class CfdiImportAudit extends Model
{
    /**
     * @return BelongsTo<CfdiPurchaseDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(CfdiPurchaseDraft::class, 'cfdi_purchase_draft_id');
    }

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_value' => 'array',
            'new_value' => 'array',
        ];
    }
}
