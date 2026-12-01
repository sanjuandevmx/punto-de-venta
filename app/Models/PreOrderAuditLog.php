<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pre_order_id
 * @property int|null $user_id
 * @property string $action
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property PreOrder $preOrder
 * @property User|null $user
 */
#[Fillable(['pre_order_id', 'user_id', 'action', 'old_values', 'new_values'])]
class PreOrderAuditLog extends Model
{
    /**
     * @return BelongsTo<PreOrder, $this>
     */
    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PreOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Attribute<array<string, mixed>|null, array<string, mixed>|null>
     */
    protected function oldValues(): Attribute
    {
        return $this->jsonAttribute('old_values');
    }

    /**
     * @return Attribute<array<string, mixed>|null, array<string, mixed>|null>
     */
    protected function newValues(): Attribute
    {
        return $this->jsonAttribute('new_values');
    }

    /**
     * @return Attribute<array<string, mixed>|null, array<string, mixed>|null>
     */
    private function jsonAttribute(string $field): Attribute
    {
        return Attribute::make(
            get: fn ($value): ?array => $value ? json_decode((string) $value, true) : null,
            set: fn ($value): ?string => $value === null ? null : (json_encode($value) ?: null),
        );
    }
}
