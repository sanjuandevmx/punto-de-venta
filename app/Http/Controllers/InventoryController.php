<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryTransferRequest;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): Response
    {
        $this->authorize('inventory.view');

        $warehouseId = $request->input('warehouse_id');
        $search = trim((string) $request->input('q', ''));
        $type = $request->input('type');
        $negativeOnly = $request->boolean('negative_only');

        $warehouses = Warehouse::orderByRaw("type = 'matriz' DESC")
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'active'])
            ->map(fn (Warehouse $warehouse): array => [
                'id' => $warehouse->id,
                'name' => $warehouse->name,
                'code' => $warehouse->code,
                'type' => $warehouse->type,
                'active' => $warehouse->active,
            ])
            ->all();

        $stockQuery = InventoryStock::query()
            ->with(['product', 'warehouse'])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($negativeOnly, fn ($query) => $query->where('quantity', '<', 0))
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('product', function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            });

        $movementQuery = InventoryMovement::query()
            ->with(['product', 'warehouse', 'user'])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when(in_array($type, [InventoryMovement::ENTRADA, InventoryMovement::SALIDA], true), fn ($query) => $query->where('type', $type))
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('product', function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            });

        return Inertia::render('inventory/Index', [
            'warehouses' => $warehouses,
            'filters' => [
                'warehouse_id' => $warehouseId,
                'q' => $search,
                'type' => in_array($type, [InventoryMovement::ENTRADA, InventoryMovement::SALIDA], true) ? $type : '',
                'negative_only' => $negativeOnly,
            ],
            'totals' => [
                'products' => InventoryStock::distinct('product_id')->count('product_id'),
                'negative' => InventoryStock::where('quantity', '<', 0)->count(),
                'warehouses' => Warehouse::where('active', true)->count(),
            ],
            'stocks' => $stockQuery
                ->orderBy('product_id')
                ->get()
                ->map(fn (InventoryStock $stock): array => [
                    'id' => $stock->id,
                    'product_id' => $stock->product_id,
                    'product' => $stock->product->name,
                    'sku' => $stock->product->sku,
                    'warehouse_id' => $stock->warehouse_id,
                    'warehouse' => $stock->warehouse->name,
                    'unit' => $stock->product->unit,
                    'quantity' => $stock->quantity,
                    'negative' => $stock->quantity < 0,
                ])
                ->all(),
            'movements' => $movementQuery
                ->latest()
                ->take(100)
                ->get()
                ->map(fn (InventoryMovement $movement): array => [
                    'id' => $movement->id,
                    'product' => $movement->product->name,
                    'warehouse' => $movement->warehouse->name,
                    'type' => $movement->type,
                    'quantity' => $movement->quantity,
                    'previous_quantity' => $movement->previous_quantity,
                    'new_quantity' => $movement->new_quantity,
                    'reference_type' => $movement->reference_type,
                    'reference_id' => $movement->reference_id,
                    'user' => $movement->user_id ? $movement->user->name : 'Sistema',
                    'created_at' => $movement->created_at?->toISOString(),
                ])
                ->all(),
        ]);
    }

    public function createTransfer(): Response
    {
        $this->authorize('inventory.create');

        return Inertia::render('inventory/Transfers/Create', [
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
            'products' => Product::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'unit'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'unit' => $product->unit,
                ])
                ->all(),
            'stocks' => InventoryStock::get(['product_id', 'warehouse_id', 'quantity'])
                ->map(fn (InventoryStock $stock): array => [
                    'product_id' => $stock->product_id,
                    'warehouse_id' => $stock->warehouse_id,
                    'quantity' => $stock->quantity,
                ])
                ->all(),
            'mainWarehouseId' => Warehouse::main()->id,
        ]);
    }

    public function storeTransfer(StoreInventoryTransferRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = Product::query()->whereKey($data['product_id'])->firstOrFail();
        $from = Warehouse::query()->whereKey($data['from_warehouse_id'])->firstOrFail();
        $to = Warehouse::query()->whereKey($data['to_warehouse_id'])->firstOrFail();

        $transfer = $this->inventory->transfer(
            $product,
            (int) $data['quantity'],
            $from,
            $to,
            $data['notes'] ?? null,
        );

        AuditLog::record('inventory.transfer.created', 'inventory', $transfer, [
            'product_id' => $transfer->product_id,
            'from' => $transfer->fromWarehouse->code,
            'to' => $transfer->toWarehouse->code,
            'quantity' => $transfer->quantity,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transferencia registrada correctamente.')]);

        return to_route('inventory.index');
    }
}
