<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Collection<int, RolePermission> $permissions
 */
#[Fillable(['name', 'slug', 'description'])]
class Role extends Model
{
    /**
     * Create any missing default role together with its initial permissions.
     * Existing permission choices are never overwritten.
     */
    public static function ensureDefaults(): void
    {
        foreach (config('permissions.roles') as $slug => $definition) {
            $role = static::firstOrCreate([
                'slug' => $slug,
            ], [
                'name' => $definition['label'],
                'description' => $definition['description'] ?? null,
            ]);

            if ($role->wasRecentlyCreated) {
                foreach ($definition['permissions'] as $permission) {
                    $role->permissions()->create(['permission' => $permission]);
                }

                $role->unsetRelation('permissions');
            }
        }
    }

    /**
     * Get the role assigned to newly registered users.
     */
    public static function default(): self
    {
        static::ensureDefaults();

        return static::where('slug', config('permissions.default_role'))->firstOrFail();
    }

    /**
     * Get a default role by slug, creating the defaults when needed.
     */
    public static function ensureDefaultsOrFail(string $slug): self
    {
        static::ensureDefaults();

        return static::where('slug', $slug)->firstOrFail();
    }

    /**
     * @return HasMany<RolePermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Determine whether this role grants an ability. Wildcards such as
     * "sales.*" and "*" are supported.
     */
    public function hasPermission(string $permission): bool
    {
        /** @var Collection<int, string> $granted */
        $granted = $this->permissions->pluck('permission');

        if ($granted->contains('*') || $granted->contains($permission)) {
            return true;
        }

        return $granted->contains(Str::before($permission, '.').'.*');
    }

    /**
     * @return array<int, string>
     */
    public function permissionList(): array
    {
        /** @var array<int, string> $permissions */
        $permissions = $this->permissions->pluck('permission')->all();

        return $permissions;
    }
}
