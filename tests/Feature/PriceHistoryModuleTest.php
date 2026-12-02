<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\ProductPurchasePriceHistory;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceHistoryModuleTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Aceite vegetal 1 litro',
            'sku' => 'ACE-001',
            'barcode' => '7701234567890',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 35,
        ], $attributes));
    }

    private function purchasePayload(Supplier $supplier, Product $product, array $itemOverrides = [], array $overrides = []): array
    {
        return array_merge([
            'folio' => 'FAC-'.fake()->unique()->numerify('#####'),
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-01',
            'items' => [
                array_merge([
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_cost' => 30,
                    'tax_rate' => 16,
                ], $itemOverrides),
            ],
        ], $overrides);
    }

    public function test_purchase_confirmation_creates_a_price_history_record_per_item(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor Aceites', 'active' => true]);
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product, [
            'discount_amount' => 4,
        ]))->assertRedirect();

        $this->assertDatabaseCount('product_purchase_price_history', 1);

        $history = ProductPurchasePriceHistory::firstOrFail();

        $this->assertSame($product->id, $history->product_id);
        $this->assertSame($supplier->id, $history->supplier_id);
        $this->assertSame('Aceite vegetal 1 litro', $history->product_name_snapshot);
        $this->assertSame('ACE-001', $history->product_sku_snapshot);
        $this->assertSame('Proveedor Aceites', $history->supplier_name_snapshot);
        $this->assertSame('30.0000', $history->original_unit_price);
        $this->assertSame('4.0000', $history->discount_amount);
        $this->assertSame('2.0000', $history->discount_per_unit);
        $this->assertSame('28.0000', $history->net_unit_cost);
        $this->assertSame('4.4800', $history->tax_amount);
        $this->assertSame('32.4800', $history->gross_unit_cost);
        $this->assertSame('16.0000', $history->tax_rate);
        $this->assertSame('VIGENTE', $history->status);
    }

    public function test_historical_snapshots_do_not_change_when_catalog_changes(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor Original', 'active' => true]);
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product));

        $history = ProductPurchasePriceHistory::firstOrFail();
        $originalNet = $history->net_unit_cost;

        $product->update(['name' => 'Nombre cambiado', 'sku' => 'NEW-SKU', 'price' => 999]);
        $supplier->update(['name' => 'Proveedor Renombrado']);

        $history->refresh();

        $this->assertSame('Aceite vegetal 1 litro', $history->product_name_snapshot);
        $this->assertSame('ACE-001', $history->product_sku_snapshot);
        $this->assertSame('Proveedor Original', $history->supplier_name_snapshot);
        $this->assertSame($originalNet, $history->net_unit_cost);
    }

    public function test_rebuild_is_idempotent_and_creates_one_record_per_purchase_item(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor', 'active' => true]);
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product, [
            'quantity' => 1,
        ], ['items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 30, 'tax_rate' => 16],
            ['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => 28, 'tax_rate' => 8],
        ]]));

        $this->assertDatabaseCount('product_purchase_price_history', 2);

        $this->artisan('price-history:rebuild')->assertSuccessful();
        $this->artisan('price-history:rebuild')->assertSuccessful();

        $this->assertDatabaseCount('product_purchase_price_history', 2);
    }

    public function test_price_increase_generates_alert_without_blocking_purchase(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor', 'active' => true]);
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product, ['unit_cost' => 20]));
        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product, ['unit_cost' => 25]));

        $this->assertSame(2, ProductPurchasePriceHistory::count());

        $alert = PriceAlert::firstOrFail();

        $this->assertSame($product->id, $alert->product_id);
        $this->assertSame('20.0000', $alert->previous_cost);
        $this->assertSame('25.0000', $alert->new_cost);
        $this->assertSame('25.0000', $alert->variation_percent);
    }

    public function test_cancelled_purchase_marks_history_as_cancelled_and_restores_stock(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor', 'active' => true]);
        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 5,
        ]);

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product));
        $this->assertSame(7, $product->fresh()->stock->quantity);

        $purchase = Purchase::firstOrFail();

        $this->post(route('purchases.cancel', $purchase), ['reason' => 'Anulación de prueba'])
            ->assertRedirect(route('purchases.index'));

        $this->assertSame('ANULADO', $purchase->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock->quantity);
        $this->assertSame(ProductPurchasePriceHistory::CANCELLED, ProductPurchasePriceHistory::firstOrFail()->status);
    }

    public function test_price_history_requires_permission(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->get(route('price-history.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('price-history.index'))
            ->assertOk();
    }

    public function test_excel_export_is_a_real_xlsx_file(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $supplier = Supplier::create(['name' => 'Proveedor', 'active' => true]);
        $product = $this->product();

        $this->post(route('purchases.store'), $this->purchasePayload($supplier, $product));

        $response = $this->get(route('price-history.export', ['type' => 'historico-precios-producto']));

        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringStartsWith('PK', $content);
    }
}
