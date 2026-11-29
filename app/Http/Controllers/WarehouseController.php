<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWarehouseRequest;
use App\Http\Requests\UpdateWarehouseRequest;
use App\Models\AuditLog;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseController extends Controller
{
    public function index(): Response
    {
        $this->authorize('inventory.view');

        return Inertia::render('warehouses/Index', [
            'warehouses' => Warehouse::withCount('stocks')
                ->orderByRaw("type = 'matriz' DESC")
                ->orderBy('name')
                ->get()
                ->map(fn (Warehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'code' => $warehouse->code,
                    'type' => $warehouse->type,
                    'address' => $warehouse->address,
                    'active' => $warehouse->active,
                    'is_main' => $warehouse->isMain(),
                    'products_count' => $warehouse->stocks_count,
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('inventory.create');

        return Inertia::render('warehouses/Create', [
            'types' => Warehouse::types(),
        ]);
    }

    public function store(StoreWarehouseRequest $request): RedirectResponse
    {
        $warehouse = Warehouse::create([
            ...$request->validated(),
            'active' => $request->boolean('active', true),
        ]);

        AuditLog::record('warehouse.created', 'inventory', $warehouse, [
            'code' => $warehouse->code,
            'type' => $warehouse->type,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Almacén creado correctamente.')]);

        return to_route('warehouses.index');
    }

    public function edit(Warehouse $warehouse): Response
    {
        $this->authorize('inventory.update');
        $this->assertNotMain($warehouse);

        return Inertia::render('warehouses/Edit', [
            'warehouse' => $warehouse,
            'types' => Warehouse::types(),
        ]);
    }

    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse): RedirectResponse
    {
        $this->assertNotMain($warehouse);

        $warehouse->fill($request->validated())->save();

        AuditLog::record('warehouse.updated', 'inventory', $warehouse, [
            'changed' => array_keys($warehouse->getChanges()),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Almacén actualizado correctamente.')]);

        return to_route('warehouses.index');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $this->authorize('inventory.update');
        $this->assertNotMain($warehouse);

        $warehouse->update(['active' => false]);

        AuditLog::record('warehouse.deactivated', 'inventory', $warehouse);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Almacén desactivado correctamente.')]);

        return to_route('warehouses.index');
    }

    private function assertNotMain(Warehouse $warehouse): void
    {
        abort_if($warehouse->isMain(), 403, 'La matriz no se puede editar ni desactivar.');
    }
}
