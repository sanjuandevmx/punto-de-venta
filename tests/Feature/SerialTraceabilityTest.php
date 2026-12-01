<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SerialTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto trazable',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 25,
            'barcode' => '770'.fake()->unique()->numerify('##########'),
        ], $attributes));
    }

    private function stock(Product $product, Warehouse $warehouse, int $quantity): void
    {
        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => $quantity,
        ]);
    }

    public function test_admin_can_open_traceability_pages_but_cashier_cannot_assign(): void
    {
        $product = $this->product();
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 1);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('inventory.serials.index'))->assertOk();
        $this->get(route('inventory.serials.create', [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
        ]))->assertOk();

        $this->actingAs(User::factory()->withRole('cajero')->create());
        $this->get(route('inventory.serials.index'))->assertForbidden();
        $this->get(route('inventory.serials.create', [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
        ]))->assertForbidden();
    }

    public function test_serial_assignment_reduces_pending_units_and_rejects_duplicates(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 3);

        $this->post(route('inventory.serials.store'), [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'serials' => [
                ['serial_number' => 'SN-001'],
                ['serial_number' => 'SN-002'],
            ],
        ])->assertRedirect(route('inventory.serials.index'));

        $this->assertDatabaseHas('product_serials', [
            'serial_number' => 'SN-001',
            'status' => ProductSerial::ACTIVO,
        ]);
        $this->assertDatabaseCount('product_serials', 2);

        $this->get(route('inventory.serials.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('totals.pending', 1)
                ->where('totals.assigned', 2),
            );

        $this->post(route('inventory.serials.store'), [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'serials' => [
                ['serial_number' => 'SN-001'],
                ['serial_number' => 'SN-003'],
            ],
        ])->assertSessionHasErrors('serials.0.serial_number');

        $this->assertDatabaseCount('product_serials', 2);
    }

    public function test_sale_links_selected_serials_to_the_sale(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 2);

        foreach (['SN-A1', 'SN-A2'] as $number) {
            ProductSerial::create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'serial_number' => $number,
                'status' => ProductSerial::ACTIVO,
            ]);
        }

        $this->post(route('sales.store'), [
            ...$this->salePayload($warehouse, $product),
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'serial_numbers' => ['SN-A1', 'SN-A2'],
            ]],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();

        foreach (['SN-A1', 'SN-A2'] as $number) {
            $this->assertDatabaseHas('product_serials', [
                'serial_number' => $number,
                'status' => ProductSerial::VENDIDO,
                'sale_id' => $sale->id,
            ]);
        }

        $this->get(route('inventory.serials.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('totals.sold', 2)
                ->where('serials.0.sale_folio', $sale->folio),
            );
    }

    public function test_transfer_moves_selected_serials_to_destination(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $main = Warehouse::main();
        $branch = Warehouse::create([
            'name' => 'Sucursal Serie',
            'code' => 'sucursal-serie',
            'type' => Warehouse::SUCURSAL,
            'active' => true,
        ]);

        $this->stock($product, $main, 1);

        $serial = ProductSerial::create([
            'product_id' => $product->id,
            'warehouse_id' => $main->id,
            'serial_number' => 'SN-TRANSFER',
            'status' => ProductSerial::ACTIVO,
        ]);

        $this->post(route('inventory.transfers.store'), [
            'product_id' => $product->id,
            'from_warehouse_id' => $main->id,
            'to_warehouse_id' => $branch->id,
            'quantity' => 1,
            'serial_numbers' => ['SN-TRANSFER'],
        ])->assertRedirect(route('inventory.index'));

        $this->assertDatabaseHas('product_serials', [
            'id' => $serial->id,
            'warehouse_id' => $branch->id,
            'status' => ProductSerial::ACTIVO,
        ]);
        $this->assertNotNull($serial->fresh()->inventory_transfer_id);
    }

    public function test_sale_without_enough_serials_is_allowed_and_stays_pending(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 1);

        ProductSerial::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'serial_number' => 'SN-UNICO',
            'status' => ProductSerial::ACTIVO,
        ]);

        $payload = $this->salePayload($warehouse, $product);
        $payload['items'][0]['quantity'] = 3;
        $payload['items'][0]['serial_numbers'] = ['SN-UNICO'];

        $this->post(route('sales.store'), $payload)->assertRedirect();

        $this->assertSame(-2, $product->fresh()->stock->quantity);
        $this->assertSame(ProductSerial::VENDIDO, ProductSerial::first()->status);
    }

    public function test_sale_rejects_serials_from_another_product(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $other = $this->product(['name' => 'Otro producto']);
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 1);

        ProductSerial::create([
            'product_id' => $other->id,
            'warehouse_id' => $warehouse->id,
            'serial_number' => 'SN-AJENO',
            'status' => ProductSerial::ACTIVO,
        ]);

        $payload = $this->salePayload($warehouse, $product);
        $payload['items'][0]['serial_numbers'] = ['SN-AJENO'];

        $this->post(route('sales.store'), $payload)
            ->assertSessionHasErrors('items');

        $this->assertDatabaseHas('product_serials', [
            'serial_number' => 'SN-AJENO',
            'status' => ProductSerial::ACTIVO,
            'sale_id' => null,
        ]);
    }

    public function test_transfer_requires_assigned_serials_to_travel_with_the_unit(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $main = Warehouse::main();
        $branch = Warehouse::create([
            'name' => 'Sucursal Obligatoria',
            'code' => 'sucursal-obligatoria',
            'type' => Warehouse::SUCURSAL,
            'active' => true,
        ]);

        $this->stock($product, $main, 1);
        ProductSerial::create([
            'product_id' => $product->id,
            'warehouse_id' => $main->id,
            'serial_number' => 'SN-OBLIGATORIO',
            'status' => ProductSerial::ACTIVO,
        ]);

        $payload = [
            'product_id' => $product->id,
            'from_warehouse_id' => $main->id,
            'to_warehouse_id' => $branch->id,
            'quantity' => 1,
        ];

        $this->post(route('inventory.transfers.store'), $payload)
            ->assertSessionHasErrors('serial_numbers');

        $this->assertDatabaseHas('product_serials', [
            'serial_number' => 'SN-OBLIGATORIO',
            'warehouse_id' => $main->id,
        ]);
    }

    public function test_sale_requires_assigned_serials_to_be_linked_to_the_sale(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();
        $this->stock($product, $warehouse, 1);

        ProductSerial::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'serial_number' => 'SN-VENTA-OBLIGATORIA',
            'status' => ProductSerial::ACTIVO,
        ]);

        $this->post(route('sales.store'), $this->salePayload($warehouse, $product))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseHas('product_serials', [
            'serial_number' => 'SN-VENTA-OBLIGATORIA',
            'status' => ProductSerial::ACTIVO,
            'sale_id' => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function salePayload(Warehouse $warehouse, Product $product): array
    {
        return [
            'folio' => 'VEN-SER-'.fake()->unique()->numerify('#####'),
            'warehouse_id' => $warehouse->id,
            'sale_date' => now()->toDateString(),
            'payment_method' => 'efectivo',
            'discount_percent' => 0,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ];
    }
}
