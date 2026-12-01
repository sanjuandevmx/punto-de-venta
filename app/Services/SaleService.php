<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PreOrder;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * Create a formalized sale and update inventory atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(
        array $data,
        int $userId,
        ?PreOrder $preOrder = null,
        bool $useSnapshotPrices = false,
    ): Sale {
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $taxes = 0.0;
        $lines = [];
        $allSerials = [];

        foreach ($data['items'] as $item) {
            $product = $products->get($item['product_id']);

            if (! $product) {
                abort(422, 'Uno de los productos ya no está disponible.');
            }

            $unitPrice = $useSnapshotPrices
                ? (float) ($item['unit_price'] ?? $product->price)
                : (float) $product->price;
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $quantity = (int) $item['quantity'];
            $amount = round($quantity * $unitPrice, 2);
            $taxAmount = round($amount * $taxRate / 100, 2);
            $serialNumbers = $item['serial_numbers'] ?? [];

            $this->assertSerialSelection($product, (int) $data['warehouse_id'], $quantity, $serialNumbers);
            $allSerials = [...$allSerials, ...$serialNumbers];

            $subtotal += $amount;
            $taxes += $taxAmount;

            $lines[] = [
                'product' => $product,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'amount' => $amount,
                'serial_numbers' => $serialNumbers,
            ];
        }

        if (count($allSerials) !== count(array_unique($allSerials))) {
            throw ValidationException::withMessages([
                'items' => 'Un número de serie no puede usarse en dos líneas de la misma venta.',
            ]);
        }

        $subtotal = round($subtotal, 2);
        $taxes = round($taxes, 2);
        $discountPercent = round((float) ($data['discount_percent'] ?? 0), 2);
        $discountAmount = round($subtotal * $discountPercent / 100, 2);
        $total = round($subtotal + $taxes - $discountAmount, 2);

        $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->firstOrFail();

        $sale = DB::transaction(function () use (
            $data,
            $lines,
            $warehouse,
            $userId,
            $preOrder,
            $subtotal,
            $taxes,
            $discountPercent,
            $discountAmount,
            $total,
        ): Sale {
            $sale = Sale::create([
                'folio' => $data['folio'],
                'pre_order_id' => $preOrder?->id,
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'sale_date' => $data['sale_date'],
                'subtotal' => $subtotal,
                'taxes' => $taxes,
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
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'amount' => $line['amount'],
                ]);

                $this->inventory->decrease($line['product'], $line['quantity'], $warehouse, $sale);

                if ($line['serial_numbers'] !== []) {
                    $updated = ProductSerial::whereIn('serial_number', $line['serial_numbers'])
                        ->where('product_id', $line['product_id'])
                        ->where('warehouse_id', $warehouse->id)
                        ->where('status', ProductSerial::ACTIVO)
                        ->update([
                            'status' => ProductSerial::VENDIDO,
                            'sale_id' => $sale->id,
                            'sale_item_id' => $saleItem->id,
                        ]);

                    if ($updated !== count($line['serial_numbers'])) {
                        throw ValidationException::withMessages([
                            'items' => 'Algunos números de serie ya no están disponibles.',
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
            'pre_order' => $preOrder?->folio,
        ]);

        return $sale;
    }

    /**
     * @param  array<int, string>  $serialNumbers
     */
    private function assertSerialSelection(
        Product $product,
        int $warehouseId,
        int $quantity,
        array $serialNumbers,
    ): void {
        $available = ProductSerial::where('product_id', $product->id)
            ->where('warehouse_id', $warehouseId)
            ->where('status', ProductSerial::ACTIVO)
            ->count();
        $required = min($quantity, $available);

        if (count($serialNumbers) !== $required) {
            throw ValidationException::withMessages([
                'items' => "Debes seleccionar {$required} números de serie para {$product->name}.",
            ]);
        }
    }
}
