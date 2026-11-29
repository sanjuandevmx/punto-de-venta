<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class InventoryService
{
    /**
     * Add units to the main warehouse and record the movement. The caller is
     * responsible for wrapping the operation in a database transaction.
     */
    public function increase(Product $product, int $quantity, Model $reference): InventoryMovement
    {
        $warehouse = (string) config('pos.warehouse');

        InventoryStock::firstOrCreate([
            'product_id' => $product->id,
            'warehouse' => $warehouse,
        ], [
            'quantity' => 0,
        ]);

        $stock = InventoryStock::where('product_id', $product->id)
            ->where('warehouse', $warehouse)
            ->lockForUpdate()
            ->firstOrFail();

        $previous = $stock->quantity;
        $stock->increment('quantity', $quantity);

        return InventoryMovement::create([
            'product_id' => $product->id,
            'warehouse' => $warehouse,
            'type' => 'entrada',
            'quantity' => $quantity,
            'previous_quantity' => $previous,
            'new_quantity' => $previous + $quantity,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'user_id' => Auth::id(),
        ]);
    }
}
