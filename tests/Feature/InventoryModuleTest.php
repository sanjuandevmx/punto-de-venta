<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\InventoryTransfer;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InventoryModuleTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto de inventario',
            'unit' => 'pza',
            'cost' => 10,
        ], $attributes));
    }

    private function warehouse(array $attributes = []): Warehouse
    {
        return Warehouse::create(array_merge([
            'name' => 'Sucursal Norte',
            'code' => 'sucursal-norte',
            'type' => Warehouse::SUCURSAL,
            'active' => true,
        ], $attributes));
    }

    public function test_admin_can_open_inventory_module_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('inventory.index'))->assertOk();
        $this->get(route('warehouses.index'))->assertOk();
        $this->get(route('warehouses.create'))->assertOk();
        $this->get(route('inventory.transfers.create'))->assertOk();
    }

    public function test_cashier_cannot_open_inventory_module_pages(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->get(route('inventory.index'))->assertForbidden();
        $this->get(route('warehouses.index'))->assertForbidden();
        $this->get(route('inventory.transfers.create'))->assertForbidden();
    }

    public function test_admin_can_manage_warehouses_but_not_the_main_one(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('warehouses.store'), [
            'name' => 'Sucursal Sur',
            'code' => 'sucursal-sur',
            'type' => Warehouse::SUCURSAL,
            'address' => 'Av. Principal 1',
        ])->assertRedirect(route('warehouses.index'));

        $warehouse = Warehouse::where('code', 'sucursal-sur')->firstOrFail();

        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
            'name' => 'Sucursal Sur',
            'active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'inventory',
            'action' => 'warehouse.created',
        ]);

        $this->patch(route('warehouses.update', $warehouse), [
            'name' => 'Sucursal Sur Actualizada',
            'code' => 'sucursal-sur',
            'type' => Warehouse::ALMACEN,
            'address' => 'Av. Principal 2',
        ])->assertRedirect(route('warehouses.index'));

        $this->assertSame('Sucursal Sur Actualizada', $warehouse->fresh()->name);
        $this->assertSame(Warehouse::ALMACEN, $warehouse->fresh()->type);

        $this->delete(route('warehouses.destroy', $warehouse))
            ->assertRedirect(route('warehouses.index'));
        $this->assertFalse($warehouse->fresh()->active);

        $main = Warehouse::main();

        $this->get(route('warehouses.edit', $main))->assertForbidden();
        $this->delete(route('warehouses.destroy', $main))->assertForbidden();
    }

    public function test_cashier_cannot_create_or_edit_warehouses(): void
    {
        $warehouse = $this->warehouse();

        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->post(route('warehouses.store'), [
            'name' => 'Almacén oculto',
            'code' => 'almacen-oculto',
            'type' => Warehouse::ALMACEN,
        ])->assertForbidden();

        $this->patch(route('warehouses.update', $warehouse), [
            'name' => 'Modificado',
            'code' => $warehouse->code,
            'type' => Warehouse::ALMACEN,
        ])->assertForbidden();

        $this->assertDatabaseMissing('warehouses', ['code' => 'almacen-oculto']);
        $this->assertSame('Sucursal Norte', $warehouse->fresh()->name);
    }

    public function test_transfer_moves_stock_between_warehouses_and_records_movements(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->product();
        $main = Warehouse::main();
        $branch = $this->warehouse();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $main->id,
            'quantity' => 10,
        ]);

        $this->actingAs($admin)->post(route('inventory.transfers.store'), [
            'product_id' => $product->id,
            'from_warehouse_id' => $main->id,
            'to_warehouse_id' => $branch->id,
            'quantity' => 4,
            'notes' => 'Asignación inicial',
        ])->assertRedirect(route('inventory.index'));

        $transfer = InventoryTransfer::firstOrFail();

        $this->assertDatabaseHas('inventory_stocks', [
            'product_id' => $product->id,
            'warehouse_id' => $main->id,
            'quantity' => 6,
        ]);
        $this->assertDatabaseHas('inventory_stocks', [
            'product_id' => $product->id,
            'warehouse_id' => $branch->id,
            'quantity' => 4,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'warehouse_id' => $main->id,
            'type' => InventoryMovement::SALIDA,
            'quantity' => 4,
            'previous_quantity' => 10,
            'new_quantity' => 6,
            'reference_type' => $transfer->getMorphClass(),
            'reference_id' => $transfer->id,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'warehouse_id' => $branch->id,
            'type' => InventoryMovement::ENTRADA,
            'quantity' => 4,
            'previous_quantity' => 0,
            'new_quantity' => 4,
            'reference_type' => $transfer->getMorphClass(),
            'reference_id' => $transfer->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'inventory',
            'action' => 'inventory.transfer.created',
        ]);
    }

    public function test_transfer_can_leave_negative_stock_and_it_can_be_filtered(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $branch = $this->warehouse();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $branch->id,
            'quantity' => -2,
        ]);

        $this->get(route('inventory.index', ['negative_only' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inventory/Index')
                ->where('totals.negative', 1)
                ->has('stocks', 1)
                ->where('stocks.0.quantity', -2)
                ->where('stocks.0.negative', true),
            );
    }

    public function test_transfer_rejects_same_warehouse_and_requires_permission(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->product();
        $main = Warehouse::main();

        $this->actingAs($admin)->post(route('inventory.transfers.store'), [
            'product_id' => $product->id,
            'from_warehouse_id' => $main->id,
            'to_warehouse_id' => $main->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('to_warehouse_id');

        $this->assertDatabaseCount('inventory_transfers', 0);

        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->post(route('inventory.transfers.store'), [
                'product_id' => $product->id,
                'from_warehouse_id' => $main->id,
                'to_warehouse_id' => $this->warehouse()->id,
                'quantity' => 1,
            ])
            ->assertForbidden();
    }
}
