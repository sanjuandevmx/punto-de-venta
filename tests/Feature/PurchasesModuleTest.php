<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchasesModuleTest extends TestCase
{
    use RefreshDatabase;

    private function supplier(array $attributes = []): Supplier
    {
        return Supplier::create(array_merge([
            'name' => 'Proveedor prueba',
            'rfc' => 'PRU010101ABC',
        ], $attributes));
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto prueba',
            'unit' => 'pza',
            'cost' => 10,
        ], $attributes));
    }

    public function test_admin_can_open_the_module_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('suppliers.index'))->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('purchases.index'))->assertOk();
        $this->get(route('purchases.create'))->assertOk();
        $this->get(route('inventory.index'))->assertOk();
    }

    public function test_cashier_cannot_open_purchases_or_inventory(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->get(route('suppliers.index'))->assertForbidden();
        $this->get(route('purchases.index'))->assertForbidden();
        $this->get(route('purchases.create'))->assertForbidden();
        $this->get(route('inventory.index'))->assertForbidden();
    }

    public function test_cashier_cannot_register_a_supplier_a_product_or_a_purchase(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());
        $supplier = $this->supplier();
        $product = $this->product();

        $this->post(route('suppliers.store'), ['name' => 'Proveedor oculto'])->assertForbidden();
        $this->post(route('products.store'), ['name' => 'Producto oculto', 'unit' => 'pza'])->assertForbidden();
        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product))->assertForbidden();

        $this->assertDatabaseMissing('suppliers', ['name' => 'Proveedor oculto']);
        $this->assertDatabaseMissing('products', ['name' => 'Producto oculto']);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_admin_can_register_suppliers_and_products_with_audit(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('suppliers.store'), [
            'name' => 'Distribuidora Norte',
            'rfc' => 'DIN010101ABC',
            'contact_name' => 'Ana',
            'email' => 'ana@example.com',
        ])->assertRedirect(route('suppliers.index'));

        $this->post(route('products.store'), [
            'name' => 'Laptop',
            'sku' => 'LAP-001',
            'unit' => 'pza',
            'cost' => 9500,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('suppliers', ['rfc' => 'DIN010101ABC', 'active' => true]);
        $this->assertDatabaseHas('products', ['sku' => 'LAP-001', 'cost' => 9500]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'purchases',
            'action' => 'supplier.created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'products',
            'action' => 'product.created',
        ]);
    }

    public function test_purchase_totals_are_calculated_on_the_server(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = $this->supplier();
        $first = $this->product(['name' => 'Producto A', 'cost' => 10]);
        $second = $this->product(['name' => 'Producto B', 'cost' => 7.5]);

        $payload = $this->purchasePayload($supplier, $first);
        $payload['subtotal'] = 1;
        $payload['taxes'] = 1;
        $payload['total'] = 1;
        $payload['items'][] = [
            'product_id' => $second->id,
            'quantity' => 2,
            'unit_cost' => 7.50,
            'tax_rate' => 8,
        ];

        $this->actingAs($admin)->post(route('purchases.store'), $payload)
            ->assertRedirect(route('purchases.ticket', Purchase::firstOrFail()));

        $purchase = Purchase::firstOrFail();

        $this->assertSame('45.00', $purchase->subtotal);
        $this->assertSame('6.00', $purchase->taxes);
        $this->assertSame('51.00', $purchase->total);
        $this->assertSame($admin->id, $purchase->user_id);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $first->id,
            'quantity' => 3,
            'unit_cost' => 10,
            'tax_rate' => 16,
            'tax_amount' => 4.80,
            'amount' => 30,
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $second->id,
            'tax_amount' => 1.20,
            'amount' => 15,
        ]);
    }

    public function test_saving_a_purchase_increases_matrix_inventory_and_records_movements(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = $this->supplier();
        $product = $this->product(['cost' => 20]);

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'quantity' => 5,
        ]);

        $this->actingAs($admin)->post(route('purchases.store'), $this->purchasePayload($supplier, $product, [
            'quantity' => 3,
            'unit_cost' => 18,
        ]))->assertRedirect();

        $purchase = Purchase::firstOrFail();

        $this->assertSame(8, $product->fresh()->stock->quantity);
        $this->assertDatabaseHas('inventory_stocks', [
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'quantity' => 8,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'type' => 'entrada',
            'quantity' => 3,
            'previous_quantity' => 5,
            'new_quantity' => 8,
            'reference_type' => $purchase->getMorphClass(),
            'reference_id' => $purchase->id,
            'user_id' => $admin->id,
        ]);
        $this->assertSame('18.00', $product->fresh()->cost);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'purchases',
            'action' => 'purchase.created',
        ]);
        $this->assertCount(1, InventoryMovement::all());
    }

    public function test_purchase_creates_the_matrix_stock_row_when_it_does_not_exist(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $supplier = $this->supplier();
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product))->assertRedirect();

        $this->assertDatabaseHas('inventory_stocks', [
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'quantity' => 3,
        ]);
    }

    public function test_ticket_shows_invoice_data_and_is_permission_protected(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = $this->supplier(['name' => 'Proveedor del ticket', 'rfc' => 'TIC010101ABC']);
        $product = $this->product(['name' => 'Artículo del ticket']);

        $this->actingAs($admin)->post(route('purchases.store'), $this->purchasePayload($supplier, $product));
        $purchase = Purchase::firstOrFail();

        $this->get(route('purchases.ticket', $purchase))
            ->assertOk()
            ->assertSee('TICKET DE COMPRA')
            ->assertSee($purchase->folio)
            ->assertSee('Proveedor del ticket')
            ->assertSee('Artículo del ticket')
            ->assertSee('TOTAL');

        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->get(route('purchases.ticket', $purchase))
            ->assertForbidden();
    }

    public function test_purchase_form_only_receives_the_product_search_configuration(): void
    {
        $this->product(['name' => 'Producto que no debe listarse']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('purchases.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('purchases/Create')
                ->missing('products')
                ->where('productSearchFields.name', 'Nombre'),
            );
    }

    public function test_products_can_be_searched_by_name_sku_and_description(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $target = $this->product([
            'name' => 'Café en grano',
            'sku' => 'CAF-001',
            'description' => 'Tueste oscuro en grano entero',
            'unit' => 'kg',
        ]);
        $this->product(['name' => 'Té verde', 'sku' => 'TE-001']);

        $this->get(route('products.search', ['q' => 'CAF-001']))
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $target->id)
            ->assertJsonPath('products.0.sku', 'CAF-001')
            ->assertJsonPath('products.0.search_fields.description', 'Tueste oscuro en grano entero');

        $this->get(route('products.search', ['q' => 'Tueste oscuro']))
            ->assertOk()
            ->assertJsonPath('products.0.id', $target->id);

        $this->get(route('products.search', ['q' => 'grano']))
            ->assertOk()
            ->assertJsonPath('products.0.id', $target->id);

        $this->get(route('products.search', ['q' => 'Producto inexistente']))
            ->assertOk()
            ->assertJsonCount(0, 'products');
    }

    public function test_product_search_is_permission_protected(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->get(route('products.search', ['q' => 'café']))
            ->assertForbidden();
    }

    public function test_product_can_be_created_from_the_purchase_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson(route('products.quick'), [
                'name' => 'Producto rápido',
                'sku' => 'RAP-001',
                'unit' => 'caja',
                'cost' => 12.5,
                'description' => 'Creado desde la compra',
            ])
            ->assertCreated()
            ->assertJsonPath('product.name', 'Producto rápido')
            ->assertJsonPath('product.sku', 'RAP-001')
            ->assertJsonPath('product.cost', '12.50')
            ->assertJsonPath('product.stock', 0);

        $this->assertDatabaseHas('products', [
            'name' => 'Producto rápido',
            'sku' => 'RAP-001',
            'unit' => 'caja',
            'cost' => 12.5,
            'active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'module' => 'products',
            'action' => 'product.created',
        ]);
    }

    public function test_quick_product_creation_is_permission_protected(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->postJson(route('products.quick'), [
                'name' => 'Producto oculto',
                'unit' => 'pza',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('products', ['name' => 'Producto oculto']);
    }

    /**
     * @param  array<string, mixed>  $itemOverrides
     * @return array<string, mixed>
     */
    private function purchasePayload(Supplier $supplier, Product $product, array $itemOverrides = []): array
    {
        return [
            'folio' => 'FAC-'.fake()->unique()->numerify('#####'),
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-11-28',
            'notes' => 'Factura de prueba',
            'items' => [
                array_merge([
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'unit_cost' => 10,
                    'tax_rate' => 16,
                ], $itemOverrides),
            ],
        ];
    }
}
