<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UsersModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_user_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('users.index'))->assertOk();
    }

    public function test_cashier_cannot_view_the_user_list(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_cashier_cannot_create_users_even_when_posting_directly(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->post(route('users.store'), [
            'name' => 'New User',
            'username' => 'newuser',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('slug', 'cajero')->value('id'),
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_admin_can_create_a_user_and_the_actor_is_audited(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Cashier',
            'username' => 'cashier',
            'email' => 'cashier@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('slug', 'cajero')->value('id'),
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'cashier',
            'email' => 'cashier@example.com',
            'role_id' => Role::where('slug', 'cajero')->value('id'),
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user.created',
            'module' => 'users',
        ]);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'username' => 'inactiveuser',
        ]);

        $this->post(route('login'), [
            'username' => 'inactiveuser',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        $user = User::factory()->withRole('cajero')->create();

        $this->actingAs($user);
        $user->update(['active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_permissions_are_matched_from_the_role_on_the_backend(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $supervisor = User::factory()->withRole('supervisor')->create();

        $this->assertTrue(Gate::forUser($cashier)->allows('sales.create'));
        $this->assertFalse(Gate::forUser($cashier)->allows('users.view'));
        $this->assertTrue(Gate::forUser($supervisor)->allows('sales.view'));
        $this->assertFalse(Gate::forUser($supervisor)->allows('sales.create'));
    }

    public function test_admin_can_update_role_permissions_and_it_is_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $role = Role::where('slug', 'supervisor')->firstOrFail();

        $this->actingAs($admin)->patch(route('roles.update', $role), [
            'permissions' => ['sales.view', 'reports.view'],
        ])->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $role->id,
            'permission' => 'sales.view',
        ]);

        $this->assertDatabaseMissing('role_permissions', [
            'role_id' => $role->id,
            'permission' => 'inventory.view',
        ]);

        $this->assertTrue(AuditLog::where('action', 'role.permissions_updated')->exists());
    }

    public function test_admin_role_permissions_cannot_be_replaced(): void
    {
        $admin = User::factory()->admin()->create();
        $role = Role::where('slug', 'admin')->firstOrFail();

        $this->actingAs($admin)->patch(route('roles.update', $role), [
            'permissions' => ['sales.view'],
        ])->assertForbidden();

        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $role->id,
            'permission' => '*',
        ]);
    }

    public function test_admin_can_create_a_role_with_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('roles.store'), [
            'name' => 'Auditor',
            'slug' => 'Auditor Interno',
            'description' => 'Solo lectura de reportes',
            'permissions' => ['reports.view', 'sales.view'],
        ])->assertRedirect(route('roles.index'));

        $role = Role::where('slug', 'auditor-interno')->firstOrFail();

        $this->assertSame('Auditor', $role->name);
        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $role->id,
            'permission' => 'reports.view',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'users',
            'action' => 'role.created',
        ]);
    }

    public function test_admin_can_rename_a_role_without_changing_its_slug(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $role = Role::where('slug', 'supervisor')->firstOrFail();

        $this->patch(route('roles.update', $role), [
            'name' => 'Supervisor General',
            'description' => 'Supervisión ampliada',
        ])->assertRedirect(route('roles.index'));

        $this->assertSame('Supervisor General', $role->fresh()->name);
        $this->assertSame('supervisor', $role->fresh()->slug);
        $this->assertTrue(AuditLog::where('action', 'role.updated')->exists());
    }

    public function test_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $role = Role::where('slug', 'admin')->firstOrFail();

        $this->patch(route('roles.update', $role), [
            'name' => 'Super Admin',
        ])->assertForbidden();

        $this->delete(route('roles.destroy', $role))->assertForbidden();

        $this->assertSame('Administrador', $role->fresh()->name);
    }

    public function test_role_with_users_cannot_be_deleted_but_empty_role_can(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $assigned = Role::create([
            'name' => 'Con usuarios',
            'slug' => 'con-usuarios',
        ]);
        User::factory()->create(['role_id' => $assigned->id]);

        $this->delete(route('roles.destroy', $assigned))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $assigned->id]);

        $empty = Role::create([
            'name' => 'Sin usuarios',
            'slug' => 'sin-usuarios',
        ]);

        $this->delete(route('roles.destroy', $empty))
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $empty->id]);
        $this->assertTrue(AuditLog::where('action', 'role.deleted')->exists());
    }

    public function test_cashier_cannot_manage_roles(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $role = Role::where('slug', 'supervisor')->firstOrFail();

        $this->get(route('roles.create'))->assertForbidden();
        $this->post(route('roles.store'), [
            'name' => 'Rol oculto',
            'slug' => 'rol-oculto',
        ])->assertForbidden();
        $this->delete(route('roles.destroy', $role))->assertForbidden();

        $this->assertDatabaseMissing('roles', ['slug' => 'rol-oculto']);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->post('/register', [
            'name' => 'Registered User',
            'email' => 'registered@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', [
            'email' => 'registered@example.com',
        ]);
    }
}
