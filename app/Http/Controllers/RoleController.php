<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleUpdateRequest;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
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
            'roles' => Role::orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'description' => $role->description,
                    'permissions' => $role->permissionList(),
                ])
                ->all(),
            'modules' => config('permissions.modules'),
        ]);
    }

    /**
     * Replace the permissions assigned to a role.
     */
    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse
    {
        if ($role->slug === 'admin') {
            abort(403, __('El rol Administrador siempre tiene acceso completo.'));
        }

        $permissions = $request->input('permissions', []);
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

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Permisos actualizados correctamente.')]);

        return to_route('roles.index');
    }
}
