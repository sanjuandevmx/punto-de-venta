<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PurchasePriceHistoryService $priceHistory,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $extra
     */
    public function create(array $data, int $userId, ?array $extra = null): Purchase
    {
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $taxes = 0.0;
        $lines = [];

        $currency = (string) ($data['currency'] ?? config('pos.currency', 'MXN'));

        foreach ($data['items'] as $item) {
            if ((float) $item['quantity'] != (int) $item['quantity']) {
                throw ValidationException::withMessages([
                    'items' => 'La cantidad comercial debe ser un número entero; ajusta la conversión de unidad.',
                ]);
            }

            $quantity = (int) $item['quantity'];
            $originalUnitPrice = (float) $item['unit_cost'];
            $lineSubtotal = round($quantity * $originalUnitPrice, 2);
            $discountAmount = min((float) ($item['discount_amount'] ?? 0), $lineSubtotal);
            $amount = round($lineSubtotal - $discountAmount, 2);
            $itemTax = round($amount * ((float) $item['tax_rate']) / 100, 2);
            $unitCost = $quantity > 0 ? round($amount / $quantity, 2) : 0.0;

            $subtotal += $amount;
            $taxes += $itemTax;

            $lines[] = array_merge($item, [
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'original_unit_price' => $originalUnitPrice,
                'discount_amount' => round($discountAmount, 4),
                'tax_rate' => (float) $item['tax_rate'],
                'tax_amount' => $itemTax,
                'gross_amount' => round($amount + $itemTax, 4),
                'amount' => $amount,
                'currency' => $currency,
            ]);
        }

        $subtotal = round($subtotal, 2);
        $taxes = round($taxes, 2);
        $total = round($subtotal + $taxes, 2);

        return DB::transaction(function () use ($data, $extra, $lines, $products, $subtotal, $taxes, $total, $userId, $currency): Purchase {
            $purchase = Purchase::create([
                'folio' => $data['folio'],
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'taxes' => $taxes,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'currency' => $currency,
                'exchange_rate' => (float) ($data['exchange_rate'] ?? 1),
                'status' => 'VIGENTE',
                ...($extra ?? []),
            ]);

            foreach ($lines as $line) {
                $purchase->items()->create($line);

                $product = $products->get($line['product_id']);

                if (! $product) {
                    abort(422, 'Uno de los productos ya no está disponible.');
                }

                $inventoryQuantity = $line['inventory_quantity']
                    ?? $line['commercial_quantity']
                    ?? $line['quantity'];

                $this->inventory->increase($product, (int) round((float) $inventoryQuantity), $purchase, Warehouse::main());

                $conversionFactor = (float) ($line['conversion_factor'] ?? 1) ?: 1.0;
                $product->update(['cost' => round($line['unit_cost'] / $conversionFactor, 2)]);
            }

            $this->priceHistory->syncPurchase($purchase->load(['supplier', 'user', 'items.product']));

            AuditLog::record('purchase.created', 'purchases', $purchase, [
                'folio' => $purchase->folio,
                'total' => $purchase->total,
                'items' => count($lines),
                'source' => $extra['import_source'] ?? 'manual',
            ]);

            return $purchase;
        });
    }
}
