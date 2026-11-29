<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(): Response
    {
        $this->authorize('purchases.view');

        return Inertia::render('suppliers/Index', [
            'suppliers' => Supplier::withCount('purchases')
                ->latest()
                ->get()
                ->map(fn (Supplier $supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'rfc' => $supplier->rfc,
                    'contact_name' => $supplier->contact_name,
                    'email' => $supplier->email,
                    'phone' => $supplier->phone,
                    'active' => $supplier->active,
                    'purchases_count' => $supplier->purchases_count,
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('purchases.create');

        return Inertia::render('suppliers/Create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create([
            ...$request->validated(),
            'active' => $request->boolean('active', true),
        ]);

        AuditLog::record('supplier.created', 'purchases', $supplier);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Proveedor creado correctamente.')]);

        return to_route('suppliers.index');
    }

    public function edit(Supplier $supplier): Response
    {
        $this->authorize('purchases.update');

        return Inertia::render('suppliers/Edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->fill($request->validated())->save();

        AuditLog::record('supplier.updated', 'purchases', $supplier, [
            'changed' => array_keys($supplier->getChanges()),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Proveedor actualizado correctamente.')]);

        return to_route('suppliers.index');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('purchases.update');

        $supplier->update(['active' => false]);

        AuditLog::record('supplier.deactivated', 'purchases', $supplier);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Proveedor desactivado correctamente.')]);

        return to_route('suppliers.index');
    }
}
