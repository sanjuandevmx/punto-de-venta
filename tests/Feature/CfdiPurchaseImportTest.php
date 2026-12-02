<?php

namespace Tests\Feature;

use App\Models\CfdiPurchaseDraft;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CfdiPurchaseImportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(): User
    {
        config(['pos.company_rfc' => 'EMP010101ABC']);

        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        return $user;
    }

    private function xml(): string
    {
        return file_get_contents(base_path('tests/Fixtures/cfdi4.xml')) ?: '';
    }

    public function test_xml_import_creates_draft_without_registering_purchase_or_touching_inventory(): void
    {
        $this->actingAdmin();

        Supplier::create(['name' => 'Proveedor XML', 'rfc' => 'PRU010101ABC', 'active' => true]);
        $product = Product::create([
            'name' => 'Aceite vegetal 1 litro',
            'sku' => 'ACE-001',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 35,
            'active' => true,
        ]);

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'quantity' => 5,
        ]);

        $this->post(route('purchases.import.process'), [
            'xml' => UploadedFile::fake()->createWithContent('factura.xml', $this->xml()),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('purchases', 0);
        $this->assertSame(5, $product->fresh()->stock->quantity);

        $draft = CfdiPurchaseDraft::firstOrFail();

        $this->assertSame('draft', $draft->status);
        $this->assertSame('12345678-1234-1234-1234-123456789ABC', $draft->cfdi_uuid);
        $this->assertSame('28', (string) $draft->edited_payload['concepts'][0]['unit_value']);
        $this->assertSame($product->id, $draft->edited_payload['concepts'][0]['product_id']);
        $this->assertNotNull($draft->edited_payload['concepts'][0]['supplier_id'] ?? $draft->edited_payload['supplier_id'] ?? null);
        $this->assertTrue(Storage::disk('local')->exists($draft->original_xml_path));
        $this->assertSame($this->xml(), Storage::disk('local')->get($draft->original_xml_path));
    }

    public function test_confirming_cfdi_creates_purchase_inventory_and_price_history_transactionally(): void
    {
        $admin = $this->actingAdmin();

        $supplier = Supplier::create(['name' => 'Proveedor XML', 'rfc' => 'PRU010101ABC', 'active' => true]);
        $product = Product::create([
            'name' => 'Aceite vegetal 1 litro',
            'sku' => 'ACE-001',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 35,
            'active' => true,
        ]);

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => Warehouse::main()->id,
            'quantity' => 5,
        ]);

        $this->post(route('purchases.import.process'), [
            'xml' => UploadedFile::fake()->createWithContent('factura.xml', $this->xml()),
        ]);

        $draft = CfdiPurchaseDraft::firstOrFail();

        $this->get(route('purchases.import.review', $draft))->assertOk();

        $this->post(route('purchases.import.confirm', $draft), ['differences_confirmed' => true])
            ->assertRedirect();

        $purchase = Purchase::firstOrFail();

        $this->assertSame('A-1001', $purchase->folio);
        $this->assertSame('12345678-1234-1234-1234-123456789ABC', $purchase->cfdi_uuid);
        $this->assertSame('cfdi_xml', $purchase->import_source);
        $this->assertSame($admin->id, $purchase->imported_by);
        $this->assertSame($supplier->id, $purchase->supplier_id);
        $this->assertSame(7, $product->fresh()->stock->quantity);
        $this->assertSame('confirmed', $draft->fresh()->status);

        $this->assertDatabaseHas('purchase_cfdi', [
            'purchase_id' => $purchase->id,
            'uuid' => '12345678-1234-1234-1234-123456789ABC',
            'emitter_rfc' => 'PRU010101ABC',
            'receiver_rfc' => 'EMP010101ABC',
        ]);

        $this->assertDatabaseHas('product_purchase_price_history', [
            'product_id' => $product->id,
            'purchase_id' => $purchase->id,
            'cfdi_uuid' => '12345678-1234-1234-1234-123456789ABC',
            'original_unit_price' => 28,
            'discount_amount' => 4,
            'net_unit_cost' => 26,
            'gross_unit_cost' => 30.16,
            'tax_amount' => 4.16,
            'currency' => 'MXN',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'quantity' => 2,
            'new_quantity' => 7,
            'reference_type' => $purchase->getMorphClass(),
            'reference_id' => $purchase->id,
        ]);
    }

    public function test_duplicate_cfdi_uuid_is_rejected(): void
    {
        $this->actingAdmin();

        Supplier::create(['name' => 'Proveedor XML', 'rfc' => 'PRU010101ABC', 'active' => true]);
        Product::create(['name' => 'Aceite vegetal 1 litro', 'sku' => 'ACE-001', 'unit' => 'pza', 'cost' => 10, 'price' => 35, 'active' => true]);

        $payload = ['xml' => UploadedFile::fake()->createWithContent('factura.xml', $this->xml())];

        $this->post(route('purchases.import.process'), $payload);
        $draft = CfdiPurchaseDraft::firstOrFail();
        $this->post(route('purchases.import.confirm', $draft), ['differences_confirmed' => true]);

        $this->post(route('purchases.import.process'), [
            'xml' => UploadedFile::fake()->createWithContent('factura-2.xml', $this->xml()),
        ])->assertSessionHasErrors('xml');

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_invalid_xml_is_rejected(): void
    {
        $this->actingAdmin();

        $this->post(route('purchases.import.process'), [
            'xml' => UploadedFile::fake()->createWithContent('broken.xml', '<cfdi:Comprobante'),
        ])->assertSessionHasErrors('xml');

        $this->assertDatabaseCount('cfdi_purchase_drafts', 0);
    }

    public function test_import_requires_permission(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create());

        $this->get(route('purchases.import'))->assertForbidden();
        $this->post(route('purchases.import.process'), [
            'xml' => UploadedFile::fake()->createWithContent('factura.xml', $this->xml()),
        ])->assertForbidden();
    }
}
