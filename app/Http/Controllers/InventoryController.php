<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('inventory.view');

        return Inertia::render('inventory/Index', [
            'warehouse' => config('pos.warehouse'),
            'stocks' => InventoryStock::with('product')
                ->where('warehouse', config('pos.warehouse'))
                ->get()
                ->map(fn (InventoryStock $stock): array => [
                    'id' => $stock->id,
                    'product' => $stock->product->name,
                    'unit' => $stock->product->unit,
                    'quantity' => $stock->quantity,
                ])
                ->all(),
            'movements' => InventoryMovement::with(['product', 'user'])
                ->latest()
                ->take(50)
                ->get()
                ->map(fn (InventoryMovement $movement): array => [
                    'id' => $movement->id,
                    'product' => $movement->product->name,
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
}
