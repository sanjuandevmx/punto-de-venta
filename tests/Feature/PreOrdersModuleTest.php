<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\PreOrder;
use App\Models\PreOrderAuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PreOrdersModuleTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto preventa',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 25,
            'barcode' => '770'.fake()->unique()->numerify('##########'),
        ], $attributes));
    }

    private function payload(Warehouse $warehouse, Product $product, int $quantity = 2): array
    {
        return [
            'warehouse_id' => $warehouse->id,
            'notes' => 'Pedido de prueba',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => $quantity,
                'tax_rate' => 16,
            ]],
        ];
    }

    public function test_cashier_can_create_pre_orders_but_cannot_process_them(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $this->actingAs($cashier);

        $this->get(route('pre-orders.create'))->assertOk();
        $this->get(route('pre-orders.index'))->assertOk();
        $this->get(route('pre-orders.process', PreOrder::create([
            'folio' => 'PO-TEST-001',
            'user_id' => $cashier->id,
            'warehouse_id' => Warehouse::main()->id,
            'status' => PreOrder::PENDIENTE,
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
        ])))->assertForbidden();
    }

    public function test_sales_manager_can_open_pending_pre_orders_but_cannot_create(): void
    {
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $this->actingAs($manager);

        $this->get(route('pre-orders.index'))->assertOk();
        $this->get(route('pre-orders.create'))->assertForbidden();
    }

    public function test_creating_a_pre_order_does_not_touch_inventory_and_records_audit(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product))
            ->assertRedirect();

        $order = PreOrder::firstOrFail();

        $this->assertStringStartsWith('PO-', $order->folio);
        $this->assertSame(PreOrder::PENDIENTE, $order->status);
        $this->assertSame($cashier->id, $order->user_id);
        $this->assertSame('50.00', $order->subtotal);
        $this->assertSame('8.00', $order->tax);
        $this->assertSame('58.00', $order->total);
        $this->assertDatabaseHas('pre_order_items', [
            'pre_order_id' => $order->id,
            'product_name_snapshot' => 'Producto preventa',
            'unit_price' => 25,
            'quantity' => 2,
        ]);
        $this->assertSame(10, $product->fresh()->stock->quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseHas('pre_order_audit_logs', [
            'pre_order_id' => $order->id,
            'user_id' => $cashier->id,
            'action' => 'created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $cashier->id,
            'module' => 'preorders',
            'action' => 'preorder.created',
        ]);
    }

    public function test_pre_order_requires_at_least_one_product(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->post(route('pre-orders.store'), [
            'warehouse_id' => Warehouse::main()->id,
            'items' => [],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pre_orders', 0);
    }

    public function test_cashier_can_generate_multiple_independent_pre_orders(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->actingAs($cashier);
        $this->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $this->post(route('pre-orders.store'), $this->payload($warehouse, $product, 1));

        $this->assertDatabaseCount('pre_orders', 2);
        $this->assertSame(2, PreOrderAuditLog::where('action', 'created')->count());
        $this->assertNotSame(
            PreOrder::orderBy('id')->first()->folio,
            PreOrder::orderBy('id', 'desc')->first()->folio,
        );
    }

    public function test_pre_order_receipt_shows_warning_and_folio(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));

        $order = PreOrder::firstOrFail();

        $this->get(route('pre-orders.receipt', $order))
            ->assertOk()
            ->assertSee('PRE-ORDEN')
            ->assertSee($order->folio)
            ->assertSee('ESTE DOCUMENTO NO ES UN COMPROBANTE DE VENTA');
    }

    public function test_manager_can_search_pre_order_by_folio(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $order = PreOrder::firstOrFail();

        $this->actingAs($manager)
            ->get(route('pre-orders.find', ['folio' => $order->folio]))
            ->assertRedirect(route('pre-orders.show', $order));

        $this->get(route('pre-orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.folio', $order->folio)
                ->has('items', 1),
            );
    }

    public function test_processing_marks_order_in_process_and_prevents_another_manager(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $other = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $order = PreOrder::firstOrFail();

        $this->actingAs($manager)
            ->get(route('pre-orders.process', $order))
            ->assertOk();

        $this->assertSame(PreOrder::EN_PROCESO, $order->fresh()->status);
        $this->assertSame($manager->id, $order->fresh()->processing_by);

        $this->actingAs($other)
            ->get(route('pre-orders.process', $order))
            ->assertSessionHasErrors('pre_order');
    }

    public function test_completion_creates_sale_decrements_stock_once_and_closes_order(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $order = PreOrder::firstOrFail();

        $product->update(['price' => 99]);

        $this->actingAs($manager)
            ->post(route('pre-orders.complete', $order), ['payment_method' => 'efectivo'])
            ->assertRedirect(route('pre-orders.confirmation', $order));

        $sale = Sale::firstOrFail();

        $this->assertSame($order->id, $sale->pre_order_id);
        $this->assertSame($manager->id, $sale->user_id);
        $this->assertSame('58.00', $sale->total);
        $this->assertSame('25.00', $sale->items->first()->unit_price);
        $this->assertSame('8.00', $sale->taxes);
        $this->assertSame(8, $product->fresh()->stock->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertSame(PreOrder::COMPLETADA, $order->fresh()->status);
        $this->assertSame($sale->id, $order->fresh()->sale_id);
        $this->assertDatabaseHas('pre_order_audit_logs', [
            'pre_order_id' => $order->id,
            'action' => 'completed',
        ]);
    }

    public function test_completed_order_cannot_be_processed_twice(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $order = PreOrder::firstOrFail();

        $this->actingAs($manager)
            ->post(route('pre-orders.complete', $order), ['payment_method' => 'efectivo'])
            ->assertRedirect();

        $this->post(route('pre-orders.complete', $order), ['payment_method' => 'tarjeta'])
            ->assertSessionHasErrors('pre_order');

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_cancelled_order_cannot_be_formalized(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));
        $order = PreOrder::firstOrFail();

        $this->actingAs($manager)
            ->post(route('pre-orders.cancel', $order), ['reason' => 'Cliente desistió'])
            ->assertRedirect();

        $this->assertSame(PreOrder::CANCELADA, $order->fresh()->status);

        $this->post(route('pre-orders.complete', $order), ['payment_method' => 'efectivo'])
            ->assertSessionHasErrors('pre_order');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_pre_orders_are_not_counted_as_sales_and_direct_sales_still_work(): void
    {
        $cashier = User::factory()->withRole('cajero')->create();
        $manager = User::factory()->withRole('encargado-ventas')->create();
        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $this->actingAs($cashier)
            ->post(route('pre-orders.store'), $this->payload($warehouse, $product));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.sales_count', 0),
            );

        $this->post(route('sales.store'), [
            'folio' => 'VEN-DIRECTA-001',
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'payment_method' => 'efectivo',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseCount('sales', 1);
        $this->assertSame(9, $product->fresh()->stock->quantity);
    }
}
