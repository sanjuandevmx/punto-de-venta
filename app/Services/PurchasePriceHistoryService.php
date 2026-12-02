<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PriceAlert;
use App\Models\PriceAlertSetting;
use App\Models\Product;
use App\Models\ProductPurchasePriceHistory;
use App\Models\ProductUnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Throwable;

class PurchasePriceHistoryService
{
    public function syncPurchase(Purchase $purchase): void
    {
        $purchase->loadMissing(['supplier', 'user', 'items.product']);

        foreach ($purchase->items as $item) {
            $this->syncItem($purchase, $item);
        }
    }

    public function syncItem(Purchase $purchase, PurchaseItem $item): ProductPurchasePriceHistory
    {
        $product = $item->product ?? Product::query()->findOrFail($item->product_id);
        $quantity = (float) $item->quantity;
        $unitCost = (float) $item->unit_cost;
        $amount = (float) $item->amount;
        $taxAmount = (float) $item->tax_amount;
        $netUnitCost = $quantity > 0
            ? round($amount / $quantity, 4)
            : $unitCost;
        $grossUnitCost = $quantity > 0
            ? round(($amount + $taxAmount) / $quantity, 4)
            : round($unitCost + $taxAmount, 4);
        $originalUnitPrice = (float) ($item->original_unit_price ?? $item->original_unit_value ?? $unitCost);
        $discountAmount = (float) $item->discount_amount;
        $unitOfMeasure = (string) ($item->original_unit ?: $product->unit ?: 'pza');
        $conversion = $this->conversion($product, $unitOfMeasure);
        $factor = $conversion?->factor ? (float) $conversion->factor : null;
        $conversionAvailable = $conversion !== null || $unitOfMeasure === $product->unit;

        if ($unitOfMeasure === $product->unit) {
            $factor = 1.0;
            $conversionAvailable = true;
        }

        $baseUnit = $conversion?->to_unit ?: $product->unit;
        $baseQuantity = $factor !== null && $factor > 0
            ? round($quantity * $factor, 4)
            : $quantity;
        $normalizedNet = $factor !== null && $factor > 0
            ? round($netUnitCost / $factor, 4)
            : null;
        $normalizedGross = $factor !== null && $factor > 0
            ? round($grossUnitCost / $factor, 4)
            : null;

        $values = [
            'product_id' => $product->id,
            'supplier_id' => $purchase->supplier_id,
            'purchase_id' => $purchase->id,
            'purchase_item_id' => $item->id,
            'invoice_number' => $purchase->folio,
            'cfdi_uuid' => $purchase->cfdi_uuid,
            'product_name_snapshot' => $product->name,
            'product_sku_snapshot' => $product->sku,
            'supplier_name_snapshot' => $purchase->supplier->name,
            'purchase_date' => $purchase->purchase_date->toDateString(),
            'quantity' => $quantity,
            'unit_of_measure' => $unitOfMeasure,
            'original_unit_price' => round($originalUnitPrice, 4),
            'discount_amount' => round($discountAmount, 4),
            'discount_per_unit' => $quantity > 0 ? round($discountAmount / $quantity, 4) : 0,
            'net_unit_cost' => $netUnitCost,
            'tax_rate' => round((float) $item->tax_rate, 4),
            'tax_amount' => $quantity > 0 ? round($taxAmount / $quantity, 4) : round($taxAmount, 4),
            'gross_unit_cost' => $grossUnitCost,
            'currency' => (string) ($purchase->currency ?: config('pos.currency', 'MXN')),
            'exchange_rate' => (float) ($purchase->exchange_rate ?: 1),
            'base_quantity' => $baseQuantity,
            'base_unit' => $baseUnit,
            'unit_conversion_factor' => $factor,
            'normalized_net_unit_cost' => $normalizedNet,
            'normalized_gross_unit_cost' => $normalizedGross,
            'conversion_available' => $conversionAvailable,
            'status' => $purchase->status === 'ANULADO' ? ProductPurchasePriceHistory::CANCELLED : ProductPurchasePriceHistory::VALID,
            'cancelled_at' => $purchase->cancelled_at,
            'cancelled_by' => $purchase->cancelled_by,
            'created_by' => $purchase->user_id,
            'source' => 'purchase',
        ];

        $history = ProductPurchasePriceHistory::query()
            ->updateOrCreate(['purchase_item_id' => $item->id], $values);

        $this->evaluateAlert($history);

        return $history;
    }

    public function markPurchaseCancelled(Purchase $purchase, int $userId): void
    {
        ProductPurchasePriceHistory::query()
            ->where('purchase_id', $purchase->id)
            ->update([
                'status' => ProductPurchasePriceHistory::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
            ]);
    }

    public function markPurchaseValid(Purchase $purchase): void
    {
        ProductPurchasePriceHistory::query()
            ->where('purchase_id', $purchase->id)
            ->update([
                'status' => ProductPurchasePriceHistory::VALID,
                'cancelled_at' => null,
                'cancelled_by' => null,
            ]);
    }

    /**
     * Rebuild historic rows from current purchase data. Idempotent; never
     * changes the original purchase or purchase-item records.
     */
    public function rebuildAll(): int
    {
        $count = 0;

        Purchase::query()
            ->with(['supplier', 'user', 'items.product'])
            ->orderBy('id')
            ->chunk(100, function ($purchases) use (&$count): void {
                foreach ($purchases as $purchase) {
                    $this->syncPurchase($purchase);
                    $count += $purchase->items->count();
                }
            });

        return $count;
    }

    public function evaluateAlert(ProductPurchasePriceHistory $history): void
    {
        try {
            $threshold = (float) PriceAlertSetting::current()->increase_alert_percent;

            $previous = ProductPurchasePriceHistory::query()
                ->where('product_id', $history->product_id)
                ->where('status', ProductPurchasePriceHistory::VALID)
                ->where('id', '!=', $history->id)
                ->where(function ($query) use ($history): void {
                    $query->whereDate('purchase_date', '<', $history->purchase_date->toDateString())
                        ->orWhere(function ($query) use ($history): void {
                            $query->whereDate('purchase_date', $history->purchase_date->toDateString())
                                ->where('id', '<', $history->id);
                        });
                })
                ->orderBy('purchase_date', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            if (! $previous) {
                return;
            }

            $previousCost = (float) $previous->net_unit_cost;
            $newCost = (float) $history->net_unit_cost;

            if ($previousCost <= 0 || $newCost <= $previousCost) {
                return;
            }

            $variation = round((($newCost - $previousCost) / $previousCost) * 100, 4);

            if ($variation < $threshold) {
                return;
            }

            PriceAlert::query()->updateOrCreate(['purchase_item_id' => $history->purchase_item_id], [
                'product_id' => $history->product_id,
                'supplier_id' => $history->supplier_id,
                'product_name_snapshot' => $history->product_name_snapshot,
                'supplier_name_snapshot' => $history->supplier_name_snapshot,
                'previous_cost' => $previousCost,
                'new_cost' => $newCost,
                'variation_percent' => $variation,
                'purchase_date' => $history->purchase_date->toDateString(),
                'status' => 'new',
            ]);

            AuditLog::record('price_alert.created', 'prices', $history, [
                'variation_percent' => $variation,
                'threshold' => $threshold,
            ]);
        } catch (Throwable) {
            // Alert evaluation must never block purchase confirmation.
        }
    }

    private function conversion(Product $product, string $unit): ?ProductUnitConversion
    {
        return ProductUnitConversion::query()
            ->where('product_id', $product->id)
            ->where('from_unit', $unit)
            ->where('to_unit', $product->unit)
            ->first();
    }
}
