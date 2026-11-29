<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsModuleTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Producto del reporte',
            'unit' => 'pza',
            'cost' => 10,
            'price' => 25,
        ], $attributes));
    }

    public function test_admin_can_open_reports_and_print_view(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('reports.index'))->assertOk();
        $this->get(route('reports.print'))->assertOk();
    }

    public function test_cashier_and_warehouse_role_cannot_open_reports(): void
    {
        $this->actingAs(User::factory()->withRole('cajero')->create())
            ->get(route('reports.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->withRole('almacen')->create())
            ->get(route('reports.index'))
            ->assertForbidden();
    }

    public function test_monthly_report_summarizes_completed_sales(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();

        $this->createSale($warehouse, $product, 2, [
            'folio' => 'VEN-REP-001',
            'sale_date' => now()->toDateString(),
        ]);
        $this->createSale($warehouse, $product, 1, [
            'folio' => 'VEN-REP-002',
            'sale_date' => now()->toDateString(),
            'payment_method' => 'tarjeta',
            'discount_percent' => 20,
        ]);

        $this->get(route('reports.index', ['period' => 'mensual']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/Index')
                ->where('filters.period', 'mensual')
                ->where('summary.sales_count', 2)
                ->where('summary.total_sold', 70)
                ->where('summary.products_sold', 3)
                ->where('summary.distinct_products', 1)
                ->where('summary.discounts', 5)
                ->where('summary.cancellations_count', 0)
                ->where('summary.returns_count', 0)
                ->where('top_products.0.quantity', 3)
                ->where('by_warehouse.0.total', 70)
                ->where('by_payment_method.0.label', 'Efectivo'),
            );
    }

    public function test_report_can_be_filtered_by_period_warehouse_and_user(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        $product = $this->product();
        $main = Warehouse::main();
        $branch = Warehouse::create([
            'name' => 'Sucursal Reportes',
            'code' => 'sucursal-reportes',
            'type' => Warehouse::SUCURSAL,
            'active' => true,
        ]);

        $this->createSale($main, $product, 1, [
            'folio' => 'VEN-FIL-001',
            'sale_date' => now()->subDays(40)->toDateString(),
        ]);
        $this->createSale($branch, $product, 2, [
            'folio' => 'VEN-FIL-002',
            'sale_date' => now()->toDateString(),
            'payment_method' => 'transferencia',
        ]);

        $this->get(route('reports.index', [
            'period' => 'diario',
            'warehouse_id' => $branch->id,
            'user_id' => $user->id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.sales_count', 1)
                ->where('summary.total_sold', 50)
                ->where('by_warehouse.0.name', 'Sucursal Reportes'),
            );

        $this->get(route('reports.index', [
            'period' => 'personalizado',
            'from' => now()->subDays(60)->toDateString(),
            'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.sales_count', 2)
                ->where('summary.total_sold', 75),
            );
    }

    public function test_cancelled_sale_restores_stock_and_is_reported(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();

        InventoryStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
        ]);

        $sale = $this->createSale($warehouse, $product, 4);

        InventoryStock::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->update(['quantity' => 6]);

        $this->post(route('sales.cancel', $sale), ['reason' => 'Error de captura'])
            ->assertRedirect(route('sales.index'));

        $this->assertSame('cancelada', $sale->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock->quantity);

        $this->get(route('reports.index', ['period' => 'mensual']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.sales_count', 0)
                ->where('summary.cancellations_count', 1)
                ->where('summary.cancellations_total', 100),
            );
    }

    public function test_return_restores_stock_and_is_reported(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $warehouse = Warehouse::main();
        $sale = $this->createSale($warehouse, $product, 4);
        $item = $sale->items->first();

        $this->post(route('sales.returns.store', $sale), [
            'reason' => 'Producto defectuoso',
            'items' => [
                ['sale_item_id' => $item->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('sales.index'));

        $this->assertSame(2, $product->fresh()->stock->quantity);

        $this->post(route('sales.returns.store', $sale), [
            'items' => [
                ['sale_item_id' => $item->id, 'quantity' => 3],
            ],
        ])->assertSessionHasErrors('items.0.quantity');

        $this->get(route('reports.index', ['period' => 'mensual']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.returns_count', 1)
                ->where('summary.returns_total', 50),
            );
    }

    public function test_print_view_shows_the_report(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = $this->product();
        $this->createSale(Warehouse::main(), $product, 1, [
            'folio' => 'VEN-PRINT-001',
        ]);

        $this->get(route('reports.print', ['period' => 'mensual']))
            ->assertOk()
            ->assertSee('Reporte de ventas')
            ->assertSee('VEN-PRINT-001')
            ->assertSee('Productos más vendidos')
            ->assertSee('Cancelaciones y devoluciones');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createSale(
        Warehouse $warehouse,
        Product $product,
        int $quantity,
        array $attributes = [],
    ): Sale {
        $values = array_merge([
            'folio' => 'VEN-'.fake()->unique()->numerify('#####'),
            'warehouse_id' => $warehouse->id,
            'user_id' => auth()->id(),
            'sale_date' => now()->toDateString(),
            'payment_method' => 'efectivo',
            'discount_percent' => 0,
            'status' => 'completada',
        ], $attributes);

        $subtotal = (float) $product->price * $quantity;
        $discount = round($subtotal * (float) $values['discount_percent'] / 100, 2);

        $sale = Sale::create(array_merge($values, [
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'total' => round($subtotal - $discount, 2),
        ]));

        $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->price,
            'amount' => $product->price * $quantity,
        ]);

        return $sale;
    }
}
