<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\InventoryTransfer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Add units to a warehouse and record the movement. Negative balances are
     * allowed so legacy inconsistencies can be migrated and reported.
     */
    public function increase(
        Product $product,
        int $quantity,
        Model $reference,
        ?Warehouse $warehouse = null,
    ): InventoryMovement {
        return $this->move(
            $product,
            $warehouse ?? Warehouse::main(),
            $quantity,
            InventoryMovement::ENTRADA,
            $reference,
        );
    }

    /**
     * Remove units from a warehouse and record the movement.
     */
    public function decrease(
        Product $product,
        int $quantity,
        Warehouse $warehouse,
        Model $reference,
    ): InventoryMovement {
        return $this->move(
            $product,
            $warehouse,
            $quantity,
            InventoryMovement::SALIDA,
            $reference,
        );
    }

    /**
     * Move units between warehouses in a single transaction.
     *
     * @param  array<int, string>  $serialNumbers
     */
    public function transfer(
        Product $product,
        int $quantity,
        Warehouse $from,
        Warehouse $to,
        ?string $notes = null,
        array $serialNumbers = [],
    ): InventoryTransfer {
        if ($from->is($to)) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'El almacén de destino debe ser distinto del origen.',
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'La cantidad debe ser al menos 1.',
            ]);
        }

        return DB::transaction(function () use ($product, $quantity, $from, $to, $notes, $serialNumbers): InventoryTransfer {
            $transfer = InventoryTransfer::create([
                'product_id' => $product->id,
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'quantity' => $quantity,
                'notes' => $notes,
                'user_id' => Auth::id(),
            ]);

            $this->decrease($product, $quantity, $from, $transfer);
            $this->increase($product, $quantity, $transfer, $to);

            if ($serialNumbers !== []) {
                $updated = ProductSerial::whereIn('serial_number', $serialNumbers)
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $from->id)
                    ->where('status', ProductSerial::ACTIVO)
                    ->update([
                        'warehouse_id' => $to->id,
                        'inventory_transfer_id' => $transfer->id,
                    ]);

                if ($updated !== count($serialNumbers)) {
                    throw ValidationException::withMessages([
                        'serial_numbers' => 'Algunos números de serie no están disponibles en el almacén de origen.',
                    ]);
                }
            }

            return $transfer;
        });
    }

    private function move(
        Product $product,
        Warehouse $warehouse,
        int $quantity,
        string $type,
        Model $reference,
    ): InventoryMovement {
        InventoryStock::firstOrCreate([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
        ], [
            'quantity' => 0,
        ]);

        $stock = InventoryStock::where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->lockForUpdate()
            ->firstOrFail();

        $previous = $stock->quantity;
        $delta = $type === InventoryMovement::ENTRADA ? $quantity : -$quantity;
        $stock->increment('quantity', $delta);

        return InventoryMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'type' => $type,
            'quantity' => $quantity,
            'previous_quantity' => $previous,
            'new_quantity' => $previous + $delta,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'user_id' => Auth::id(),
        ]);
    }
}
