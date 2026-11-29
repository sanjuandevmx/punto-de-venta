<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $module
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property User|null $user
 */
#[Fillable(['user_id', 'module', 'action', 'subject_type', 'subject_id', 'properties', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    /**
     * Record an operation and the user who performed it.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        string $action,
        string $module,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
    ): self {
        $actor ??= Auth::user();

        return static::create([
            'user_id' => $actor?->id,
            'module' => $module,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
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
            'properties' => 'array',
        ];
    }
}
