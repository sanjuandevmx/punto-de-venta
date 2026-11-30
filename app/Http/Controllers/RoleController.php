<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleUpdateRequest;
use App\Http\Requests\StoreRoleRequest;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Show the permission matrix for every role.
     */
    public function index(): Response
    {
        $this->authorize('users.view');

        return Inertia::render('roles/Index', [
            'roles' => Role::withCount('users')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'description' => $role->description,
                    'permissions' => $role->permissionList(),
                    'users_count' => $role->users_count,
                ])
                ->all(),
            'modules' => config('permissions.modules'),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('users.create');

        return Inertia::render('roles/Create', [
            'modules' => config('permissions.modules'),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $permissions = $data['permissions'] ?? [];

        $role = Role::create([
            'name' => $data['name'],
            'slug' => Str::lower(Str::slug($data['slug'])),
            'description' => $data['description'] ?? null,
        ]);

        foreach ($permissions as $permission) {
            $role->permissions()->create(['permission' => $permission]);
        }

        AuditLog::record('role.created', 'users', $role, [
            'slug' => $role->slug,
            'permissions' => $permissions,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rol creado correctamente.')]);

        return to_route('roles.index');
    }

    /**
     * Replace the permissions assigned to a role.
     */
    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse
    {
        if ($role->slug === 'admin') {
            abort(403, __('El rol Administrador siempre tiene acceso completo.'));
        }

        $data = $request->validated();
        $changes = [];

        foreach (['name', 'description'] as $field) {
            if (array_key_exists($field, $data) && $role->{$field} !== $data[$field]) {
                $changes[] = $field;
            }
        }

        if ($changes !== []) {
            $role->fill($data)->save();

            AuditLog::record('role.updated', 'users', $role, [
                'changed' => $changes,
            ]);
        }

        if (array_key_exists('permissions', $data)) {
            $permissions = $data['permissions'];
            $previous = $role->permissionList();

            $role->permissions()->whereNotIn('permission', $permissions)->delete();

            foreach ($permissions as $permission) {
                $role->permissions()->firstOrCreate(['permission' => $permission]);
            }

            if ($previous !== $permissions) {
                AuditLog::record('role.permissions_updated', 'users', $role, [
                    'before' => $previous,
                    'after' => $permissions,
                ]);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rol actualizado correctamente.')]);

        return to_route('roles.index');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('users.update');

        if ($role->slug === 'admin') {
            abort(403, __('El rol Administrador no se puede eliminar.'));
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'El rol tiene usuarios asignados; reasígnalos antes de eliminarlo.',
            ]);
        }

        $attributes = ['name' => $role->name, 'slug' => $role->slug];
        $role->delete();

        AuditLog::record('role.deleted', 'users', null, $attributes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rol eliminado correctamente.')]);

        return to_route('roles.index');
    }
}
