<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelSaleRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SaleController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(): Response
    {
        $this->authorize('sales.view');

        return Inertia::render('sales/Index', [
            'paymentMethods' => config('pos.payment_methods', []),
            'sales' => Sale::query()
                ->with(['warehouse', 'user'])
                ->withCount('items')
                ->latest()
                ->take(100)
                ->get()
                ->map(fn (Sale $sale): array => [
                    'id' => $sale->id,
                    'folio' => $sale->folio,
                    'sale_date' => $sale->sale_date->toDateString(),
                    'warehouse' => $sale->warehouse->name,
                    'user' => $sale->user_id ? $sale->user->name : 'Sistema',
                    'payment_method' => $sale->payment_method,
                    'status' => $sale->status,
                    'subtotal' => $sale->subtotal,
                    'discount_amount' => $sale->discount_amount,
                    'total' => $sale->total,
                    'items_count' => $sale->items_count,
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('sales.create');

        return Inertia::render('sales/Pos', [
            'warehouses' => Warehouse::where('active', true)
                ->orderByRaw("type = 'matriz' DESC")
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'type'])
                ->map(fn (Warehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'code' => $warehouse->code,
                    'type' => $warehouse->type,
                ])
                ->all(),
            'paymentMethods' => config('pos.payment_methods', []),
            'productSearchFields' => config('pos.product_search_fields', []),
            'stocks' => DB::table('inventory_stocks')
                ->get(['product_id', 'warehouse_id', 'quantity'])
                ->map(fn ($stock): array => [
                    'product_id' => (int) $stock->product_id,
                    'warehouse_id' => (int) $stock->warehouse_id,
                    'quantity' => (int) $stock->quantity,
                ])
                ->all(),
            'serials' => ProductSerial::where('status', ProductSerial::ACTIVO)
                ->whereNotNull('warehouse_id')
                ->get(['id', 'product_id', 'warehouse_id', 'serial_number'])
                ->map(fn (ProductSerial $serial): array => [
                    'id' => $serial->id,
                    'product_id' => $serial->product_id,
                    'warehouse_id' => $serial->warehouse_id,
                    'serial_number' => $serial->serial_number,
                ])
                ->all(),
            'suggestedFolio' => 'VEN-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'mainWarehouseId' => Warehouse::main()->id,
        ]);
    }

    /**
     * Confirm the sale, recalculate totals on the server and decrement stock.
     */
    public function store(StoreSaleRequest $request): SymfonyResponse
    {
        $data = $request->validated();
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $lines = [];

        foreach ($data['items'] as $item) {
            $product = $products->get($item['product_id']);

            if (! $product) {
                abort(422, 'Uno de los productos ya no está disponible.');
            }

            $availableSerials = ProductSerial::where('product_id', $product->id)
                ->where('warehouse_id', $data['warehouse_id'])
                ->where('status', ProductSerial::ACTIVO)
                ->count();
            $requiredSerials = min((int) $item['quantity'], $availableSerials);
            $selectedSerials = $item['serial_numbers'] ?? [];

            if (count($selectedSerials) !== $requiredSerials) {
                throw ValidationException::withMessages([
                    'items' => "Debes seleccionar {$requiredSerials} números de serie para {$product->name}.",
                ]);
            }

            $unitPrice = (float) $product->price;
            $amount = round(((int) $item['quantity']) * $unitPrice, 2);
            $subtotal += $amount;

            $lines[] = [
                'product_id' => $product->id,
                'quantity' => (int) $item['quantity'],
                'unit_price' => $unitPrice,
                'amount' => $amount,
                'serial_numbers' => $selectedSerials,
            ];
        }

        $subtotal = round($subtotal, 2);
        $discountPercent = round((float) ($data['discount_percent'] ?? 0), 2);
        $discountAmount = round($subtotal * $discountPercent / 100, 2);
        $total = round($subtotal - $discountAmount, 2);

        $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->firstOrFail();
        $userId = $request->user()->id;

        $sale = DB::transaction(function () use ($data, $lines, $products, $warehouse, $userId, $subtotal, $discountPercent, $discountAmount, $total): Sale {
            $sale = Sale::create([
                'folio' => $data['folio'],
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'sale_date' => $data['sale_date'],
                'subtotal' => $subtotal,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $saleItem = $sale->items()->create([
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'amount' => $line['amount'],
                ]);

                $product = $products->get($line['product_id']);

                if (! $product) {
                    abort(422, 'Uno de los productos ya no está disponible.');
                }

                $this->inventory->decrease($product, $line['quantity'], $warehouse, $sale);

                if ($line['serial_numbers'] !== []) {
                    $updated = ProductSerial::whereIn('serial_number', $line['serial_numbers'])
                        ->where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('status', ProductSerial::ACTIVO)
                        ->update([
                            'status' => ProductSerial::VENDIDO,
                            'sale_id' => $sale->id,
                            'sale_item_id' => $saleItem->id,
                        ]);

                    if ($updated !== count($line['serial_numbers'])) {
                        throw ValidationException::withMessages([
                            'items' => 'Algunos números de serie no están disponibles en este almacén.',
                        ]);
                    }
                }
            }

            return $sale;
        });

        AuditLog::record('sale.created', 'sales', $sale, [
            'folio' => $sale->folio,
            'warehouse' => $warehouse->code,
            'total' => $sale->total,
            'items' => count($lines),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Venta registrada correctamente.')]);

        // The ticket is a plain HTML view, so leave the Inertia page entirely.
        return Inertia::location(to_route('sales.ticket', $sale));
    }

    public function cancel(CancelSaleRequest $request, Sale $sale): RedirectResponse
    {
        if ($sale->isCancelled()) {
            throw ValidationException::withMessages([
                'sale' => 'La venta ya está cancelada.',
            ]);
        }

        $warehouse = $sale->warehouse;
        $lines = $sale->items;

        DB::transaction(function () use ($sale, $warehouse, $lines, $request): void {
            $sale->update([
                'status' => 'cancelada',
                'cancelled_at' => now(),
                'cancellation_reason' => $request->input('reason'),
            ]);

            foreach ($lines as $line) {
                $this->inventory->increase($line->product, $line->quantity, $sale, $warehouse);
            }

            ProductSerial::where('sale_id', $sale->id)
                ->update([
                    'status' => ProductSerial::ACTIVO,
                    'sale_id' => null,
                    'sale_item_id' => null,
                    'warehouse_id' => $warehouse->id,
                ]);
        });

        AuditLog::record('sale.cancelled', 'sales', $sale, [
            'folio' => $sale->folio,
            'reason' => $request->input('reason'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Venta cancelada; existencias restauradas.')]);

        return to_route('sales.index');
    }

    public function createReturn(Sale $sale): Response
    {
        $this->authorize('sales.return');

        if ($sale->isCancelled()) {
            throw ValidationException::withMessages([
                'sale' => 'No se puede devolver una venta cancelada.',
            ]);
        }

        $sale->load(['items.product', 'warehouse']);

        $returned = DB::table('sale_return_items')
            ->whereIn('sale_item_id', $sale->items->pluck('id'))
            ->selectRaw('sale_item_id, SUM(quantity) as quantity')
            ->groupBy('sale_item_id')
            ->pluck('quantity', 'sale_item_id');

        return Inertia::render('sales/Returns/Create', [
            'sale' => [
                'id' => $sale->id,
                'folio' => $sale->folio,
                'warehouse' => $sale->warehouse->name,
            ],
            'items' => $sale->items
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'product' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'returned_quantity' => (int) ($returned[$item->id] ?? 0),
                    'available_to_return' => $item->quantity - (int) ($returned[$item->id] ?? 0),
                ])
                ->all(),
        ]);
    }

    public function storeReturn(StoreSaleReturnRequest $request, Sale $sale): RedirectResponse
    {
        if ($sale->isCancelled()) {
            throw ValidationException::withMessages([
                'sale' => 'No se puede devolver una venta cancelada.',
            ]);
        }

        $data = $request->validated();
        $items = $sale->items()
            ->whereIn('id', array_column($data['items'], 'sale_item_id'))
            ->get()
            ->keyBy('id');

        $returned = DB::table('sale_return_items')
            ->whereIn('sale_item_id', $items->pluck('id'))
            ->selectRaw('sale_item_id, SUM(quantity) as quantity')
            ->groupBy('sale_item_id')
            ->pluck('quantity', 'sale_item_id');

        $lines = [];
        $total = 0.0;

        foreach ($data['items'] as $index => $input) {
            $item = $items->get($input['sale_item_id']);

            if (! $item) {
                throw ValidationException::withMessages([
                    "items.{$index}.sale_item_id" => 'El artículo no pertenece a esta venta.',
                ]);
            }

            $remaining = $item->quantity - (int) ($returned[$item->id] ?? 0);

            if ((int) $input['quantity'] > $remaining) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => "No se pueden devolver más de {$remaining} unidades.",
                ]);
            }

            $amount = round(((int) $input['quantity']) * (float) $item->unit_price, 2);
            $total += $amount;

            $lines[] = [
                'sale_item_id' => $item->id,
                'quantity' => (int) $input['quantity'],
                'amount' => $amount,
                'product' => $item->product,
            ];
        }

        $total = round($total, 2);
        $warehouse = $sale->warehouse;

        DB::transaction(function () use ($sale, $warehouse, $lines, $data, $total): void {
            $return = SaleReturn::create([
                'sale_id' => $sale->id,
                'user_id' => auth()->id(),
                'reason' => $data['reason'] ?? null,
                'total' => $total,
            ]);

            foreach ($lines as $line) {
                SaleReturnItem::create([
                    'sale_return_id' => $return->id,
                    'sale_item_id' => $line['sale_item_id'],
                    'quantity' => $line['quantity'],
                    'amount' => $line['amount'],
                ]);

                $this->inventory->increase($line['product'], $line['quantity'], $return, $warehouse);
            }
        });

        AuditLog::record('sale.return.created', 'sales', $sale, [
            'folio' => $sale->folio,
            'total' => $total,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Devolución registrada; existencias restauradas.')]);

        return to_route('sales.index');
    }

    public function ticket(Sale $sale): View
    {
        $this->authorize('sales.view');

        $sale->load(['warehouse', 'user', 'items.product']);

        return view('sales.ticket', [
            'sale' => $sale,
            'paymentMethods' => config('pos.payment_methods', []),
        ]);
    }
}
