<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryTransferRequest;
use App\Http\Requests\StoreProductSerialsRequest;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
                'pending_serials' => (int) $this->pendingSerialRows()->sum('pending'),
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
            'mainWarehouseId' => Warehouse::main()->id,
        ]);
    }

    public function storeTransfer(StoreInventoryTransferRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = Product::query()->whereKey($data['product_id'])->firstOrFail();
        $from = Warehouse::query()->whereKey($data['from_warehouse_id'])->firstOrFail();
        $to = Warehouse::query()->whereKey($data['to_warehouse_id'])->firstOrFail();

        $availableSerials = ProductSerial::where('product_id', $product->id)
            ->where('warehouse_id', $from->id)
            ->where('status', ProductSerial::ACTIVO)
            ->count();
        $requiredSerials = min((int) $data['quantity'], $availableSerials);

        if (count($data['serial_numbers'] ?? []) !== $requiredSerials) {
            throw ValidationException::withMessages([
                'serial_numbers' => "Debes seleccionar {$requiredSerials} números de serie para esta transferencia.",
            ]);
        }

        $transfer = $this->inventory->transfer(
            $product,
            (int) $data['quantity'],
            $from,
            $to,
            $data['notes'] ?? null,
            $data['serial_numbers'] ?? [],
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

    public function serials(Request $request): Response
    {
        $this->authorize('inventory.view');

        $search = trim((string) $request->input('q', ''));
        $warehouseId = $request->input('warehouse_id') ?: null;

        $pendingRows = $this->pendingSerialRows();

        if ($warehouseId) {
            $pendingRows = $pendingRows->where('warehouse_id', $warehouseId);
        }

        if ($search !== '') {
            $pendingRows = $pendingRows->filter(fn (array $row): bool => stripos($row['product'], $search) !== false
                || stripos((string) $row['sku'], $search) !== false);
        }

        $pending = $pendingRows->values()->all();

        $serials = ProductSerial::query()
            ->with(['product', 'warehouse', 'sale', 'transfer.fromWarehouse', 'transfer.toWarehouse'])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            })
            ->latest()
            ->take(200)
            ->get()
            ->map(fn (ProductSerial $serial): array => [
                'id' => $serial->id,
                'serial_number' => $serial->serial_number,
                'product' => $serial->product->name,
                'warehouse' => $serial->warehouse_id ? $serial->warehouse->name : '—',
                'status' => $serial->status,
                'sale_folio' => $serial->sale?->folio,
                'transfer' => $serial->transfer
                    ? $serial->transfer->fromWarehouse->name.' → '.$serial->transfer->toWarehouse->name
                    : null,
                'created_at' => $serial->created_at->toISOString(),
            ])
            ->all();

        return Inertia::render('inventory/Serials/Index', [
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name'])
                ->map(fn (Warehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                ])
                ->all(),
            'filters' => ['q' => $search, 'warehouse_id' => $warehouseId],
            'totals' => [
                'pending' => (int) $this->pendingSerialRows()->sum('pending'),
                'assigned' => ProductSerial::where('status', ProductSerial::ACTIVO)->count(),
                'sold' => ProductSerial::where('status', ProductSerial::VENDIDO)->count(),
            ],
            'pending' => $pending,
            'serials' => $serials,
        ]);
    }

    public function createSerial(Request $request): Response
    {
        $this->authorize('inventory.update');

        $product = Product::query()->whereKey($request->input('product_id'))->firstOrFail();
        $warehouse = Warehouse::query()->whereKey($request->input('warehouse_id'))->firstOrFail();
        $pending = $this->pendingFor($product->id, $warehouse->id);

        if ($pending < 1) {
            throw ValidationException::withMessages([
                'product_id' => 'Este producto ya tiene números de serie asignados en ese almacén.',
            ]);
        }

        return Inertia::render('inventory/Serials/Create', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
            ],
            'warehouse' => [
                'id' => $warehouse->id,
                'name' => $warehouse->name,
            ],
            'pending' => $pending,
        ]);
    }

    public function storeSerials(StoreProductSerialsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $pending = $this->pendingFor((int) $data['product_id'], (int) $data['warehouse_id']);

        if (count($data['serials']) > $pending) {
            throw ValidationException::withMessages([
                'serials' => "Solo faltan {$pending} números de serie en este almacén.",
            ]);
        }

        DB::transaction(function () use ($data): void {
            foreach ($data['serials'] as $serial) {
                ProductSerial::create([
                    'product_id' => $data['product_id'],
                    'warehouse_id' => $data['warehouse_id'],
                    'serial_number' => $serial['serial_number'],
                    'status' => ProductSerial::ACTIVO,
                    'notes' => $data['notes'] ?? null,
                ]);
            }
        });

        AuditLog::record('product_serials.assigned', 'inventory', null, [
            'product_id' => $data['product_id'],
            'warehouse_id' => $data['warehouse_id'],
            'count' => count($data['serials']),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Números de serie asignados correctamente.')]);

        return to_route('inventory.serials.index');
    }

    private function pendingFor(int $productId, int $warehouseId): int
    {
        $stock = InventoryStock::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity');

        if ($stock === null) {
            return 0;
        }

        $assigned = ProductSerial::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', ProductSerial::ACTIVO)
            ->count();

        return max(0, (int) $stock - $assigned);
    }

    /**
     * @return Collection<int, array{product_id: int, product: string, sku: string|null, warehouse_id: int|null, warehouse: string, quantity: int, assigned: int, pending: int<1, max>}>
     */
    private function pendingSerialRows(): Collection
    {
        $counts = DB::table('product_serials')
            ->where('status', ProductSerial::ACTIVO)
            ->selectRaw('product_id, warehouse_id, COUNT(*) as total')
            ->groupBy('product_id', 'warehouse_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                "{$row->product_id}-{$row->warehouse_id}" => (int) $row->total,
            ]);

        return InventoryStock::query()
            ->with(['product', 'warehouse'])
            ->get()
            ->map(function (InventoryStock $stock) use ($counts): array {
                $key = "{$stock->product_id}-{$stock->warehouse_id}";
                $assigned = (int) ($counts->get($key) ?? 0);

                return [
                    'product_id' => $stock->product_id,
                    'product' => $stock->product->name,
                    'sku' => $stock->product->sku,
                    'warehouse_id' => $stock->warehouse_id,
                    'warehouse' => $stock->warehouse->name,
                    'quantity' => $stock->quantity,
                    'assigned' => $assigned,
                    'pending' => max(0, $stock->quantity - $assigned),
                ];
            })
            ->filter(fn (array $row): bool => $row['pending'] > 0)
            ->values();
    }
}
