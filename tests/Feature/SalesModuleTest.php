<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesModuleTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto de venta',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 25,
            'barcode' => '770'.fake()->unique()->numerify('##########'),
        ], $attributes));
    }

    public function test_cashier_can_use_the_pos_and_history(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->get(route('sales.index'))->assertOk();
        $this->get(route('sales.create'))->assertOk();
    }

    public function test_warehouse_role_cannot_use_the_pos(): void
    {
        $this->actingAs(User::factory()->withRole('almacen')->create());

        $this->get(route('sales.index'))->assertForbidden();
        $this->get(route('sales.create'))->assertForbidden();
    }

    public function test_sale_uses_server_prices_and_decrements_selected_warehouse(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->product(['price' => 25]);
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $payload = $this->salePayload($warehouse, $product, [
            'quantity' => 2,
            'unit_price' => 1,
        ]);
        $payload['subtotal'] = 1;
        $payload['total'] = 1;

        $this->actingAs($admin)->post(route('sales.store'), $payload)
            ->assertRedirect(route('sales.ticket', Sale::firstOrFail()));

        $sale = Sale::firstOrFail();

        $this->assertSame('50.00', $sale->subtotal);
        $this->assertSame('0.00', $sale->discount_amount);
        $this->assertSame('50.00', $sale->total);
        $this->assertSame($admin->id, $sale->user_id);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 25,
            'amount' => 50,
        ]);
        $this->assertSame(8, $product->stock->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'type' => InventoryMovement::SALIDA,
            'quantity' => 2,
            'previous_quantity' => 10,
            'new_quantity' => 8,
            'reference_type' => $sale->getMorphClass(),
            'reference_id' => $sale->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'sales',
            'action' => 'sale.created',
        ]);
    }

    public function test_sale_can_leave_negative_stock(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 5,
        ]);

        $this->post(route('sales.store'), $this->salePayload($warehouse, $product, [
            'quantity' => 8,
        ]))->assertRedirect();

        $this->assertSame(-3, $product->fresh()->stock->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'previous_quantity' => 5,
            'new_quantity' => -3,
        ]);
    }

    public function test_discount_is_calculated_on_the_server(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product(['price' => 25]);
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $payload = $this->salePayload($warehouse, $product, ['quantity' => 2]);
        $payload['discount_percent'] = 25;
        $payload['discount_amount'] = 1;
        $payload['total'] = 1;

        $this->post(route('sales.store'), $payload)->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame('50.00', $sale->subtotal);
        $this->assertSame('25.00', $sale->discount_percent);
        $this->assertSame('12.50', $sale->discount_amount);
        $this->assertSame('37.50', $sale->total);
    }

    public function test_sale_ticket_shows_information_and_is_permission_protected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product(['name' => 'Artículo del ticket']);
        $warehouse = Warehouse::main();

        $this->post(route('sales.store'), $this->salePayload($warehouse, $product));

        $sale = Sale::firstOrFail();

        $this->get(route('sales.ticket', $sale))
            ->assertOk()
            ->assertSee('TICKET DE VENTA')
            ->assertSee($sale->folio)
            ->assertSee('Artículo del ticket')
            ->assertSee('Efectivo')
            ->assertSee('TOTAL');

        $this->actingAs(User::factory()->withRole('almacen')->create())
            ->get(route('sales.ticket', $sale))
            ->assertForbidden();
    }

    public function test_products_can_be_searched_by_barcode_for_the_pos(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $product = $this->product([
            'name' => 'Leche entera',
            'barcode' => '7701234567890',
            'price' => 32.5,
        ]);

        $this->get(route('sales.products.search', ['q' => '7701234567890']))
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.price', '32.50');

        $this->get(route('sales.products.search', ['q' => 'Leche']))
            ->assertOk()
            ->assertJsonPath('products.0.id', $product->id);
    }

    public function test_invalid_payment_method_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $payload = $this->salePayload(Warehouse::main(), $this->product());
        $payload['payment_method'] = 'bitcoin';

        $this->post(route('sales.store'), $payload)
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('sales', 0);
    }

    /**
     * @param  array<string, mixed>  $itemOverrides
     * @return array<string, mixed>
     */
    private function salePayload(Warehouse $warehouse, Product $product, array $itemOverrides = []): array
    {
        return [
            'folio' => 'VEN-'.fake()->unique()->numerify('#####'),
            'warehouse_id' => $warehouse->id,
            'sale_date' => '2026-11-29',
            'payment_method' => 'efectivo',
            'discount_percent' => 0,
            'notes' => 'Venta de prueba',
            'items' => [
                array_merge([
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => 1,
                ], $itemOverrides),
            ],
        ];
    }
}
