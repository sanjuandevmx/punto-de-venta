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
            'email' => 'cashier@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::where('slug', 'cajero')->value('id'),
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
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
            'email' => 'inactive@example.com',
        ]);

        $this->post(route('login'), [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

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

    public function test_registration_assigns_the_default_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Registered User',
            'email' => 'registered@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'registered@example.com',
            'role_id' => Role::where('slug', config('permissions.default_role'))->value('id'),
        ]);
    }
}
