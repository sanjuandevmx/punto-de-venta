<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Show the user list.
     */
    public function index(): Response
    {
        $this->authorize('users.view');

        return Inertia::render('users/Index', [
            'users' => User::with('role')
                ->latest()
                ->get()
                ->map(fn (User $user): array => $this->userData($user))
                ->values()
                ->all(),
            'roles' => Role::orderBy('name')->get()->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
            ])->all(),
        ]);
    }

    /**
     * Show the form to create a user.
     */
    public function create(): Response
    {
        $this->authorize('users.create');

        return Inertia::render('users/Create', [
            'roles' => $this->roleOptions(),
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->validated(),
            'active' => $request->boolean('active', true),
        ]);

        AuditLog::record('user.created', 'users', $user, [
            'role' => $user->role->slug,
            'active' => $user->active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Usuario creado correctamente.')]);

        return to_route('users.index');
    }

    /**
     * Show the form to edit a user.
     */
    public function edit(User $user): Response
    {
        $this->authorize('users.update');

        return Inertia::render('users/Edit', [
            'user' => $this->userData($user->load('role')),
            'roles' => $this->roleOptions(),
        ]);
    }

    /**
     * Update the given user.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $changes = [];

        if (array_key_exists('active', $data) && ! $data['active'] && $user->is($request->user())) {
            abort(403, __('No puedes desactivar tu propia cuenta.'));
        }

        if (($data['active'] ?? true) === false && $this->isLastActiveAdmin($user)) {
            abort(403, __('Debe existir al menos un administrador activo.'));
        }

        foreach (['name', 'username', 'email', 'role_id', 'active'] as $field) {
            if (array_key_exists($field, $data) && $user->{$field} != $data[$field]) {
                $changes[] = $field;
            }
        }

        $user->fill($data);

        if (array_key_exists('password', $data)) {
            $user->password = $data['password'];
            $changes[] = 'password';
        }

        $user->save();

        if ($changes !== []) {
            AuditLog::record('user.updated', 'users', $user, ['changed' => $changes]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Usuario actualizado correctamente.')]);

        return to_route('users.index');
    }

    /**
     * Deactivate (rather than delete) a user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.deactivate');

        if ($user->is($request->user())) {
            abort(403, __('No puedes desactivar tu propia cuenta.'));
        }

        if ($this->isLastActiveAdmin($user)) {
            abort(403, __('Debe existir al menos un administrador activo.'));
        }

        $user->update(['active' => false]);

        AuditLog::record('user.deactivated', 'users', $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Usuario desactivado correctamente.')]);

        return to_route('users.index');
    }

    /**
     * Reactivate a deactivated user.
     */
    public function reactivate(User $user): RedirectResponse
    {
        $this->authorize('users.reactivate');

        $user->update(['active' => true]);

        AuditLog::record('user.reactivated', 'users', $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Usuario reactivado correctamente.')]);

        return to_route('users.index');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function roleOptions(): array
    {
        return Role::orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'active' => $user->active,
            'last_login_at' => $user->last_login_at?->toISOString(),
            'role' => $user->role ? [
                'id' => $user->role->id,
                'name' => $user->role->name,
                'slug' => $user->role->slug,
            ] : null,
            'created_at' => $user->created_at->toISOString(),
        ];
    }

    /**
     * Prevent removing the last active administrator.
     */
    private function isLastActiveAdmin(User $user): bool
    {
        if (! $user->hasRole('admin') || ! $user->active) {
            return false;
        }

        return User::whereHas('role', fn ($query) => $query->where('slug', 'admin'))
            ->where('active', true)
            ->whereKeyNot($user->id)
            ->doesntExist();
    }
}
