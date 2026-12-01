<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PreOrder;
use App\Models\PreOrderAuditLog;
use App\Models\PreOrderItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PreOrderService
{
    public function __construct(private readonly SaleService $sales) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $userId): PreOrder
    {
        $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->firstOrFail();
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $tax = 0.0;
        $lines = [];

        foreach ($data['items'] as $item) {
            $product = $products->get($item['product_id']);

            if (! $product) {
                abort(422, 'Uno de los productos ya no está disponible.');
            }

            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $product->price;
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $amount = round($quantity * $unitPrice, 2);
            $taxAmount = round($amount * $taxRate / 100, 2);

            $subtotal += $amount;
            $tax += $taxAmount;

            $lines[] = [
                'product' => $product,
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'sku_snapshot' => $product->sku,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'subtotal' => $amount,
                'total' => round($amount + $taxAmount, 2),
                'serial_numbers' => $item['serial_numbers'] ?? [],
            ];
        }

        $preOrder = DB::transaction(function () use ($data, $warehouse, $userId, $lines, $subtotal, $tax): PreOrder {
            $preOrder = PreOrder::create([
                'folio' => $this->generateFolio(),
                'user_id' => $userId,
                'warehouse_id' => $warehouse->id,
                'status' => PreOrder::PENDIENTE,
                'subtotal' => round($subtotal, 2),
                'tax' => round($tax, 2),
                'total' => round($subtotal + $tax, 2),
                'notes' => $data['notes'] ?? null,
                'expires_at' => now()->addMinutes((int) config('pos.preorder_expiration_minutes', 1440)),
            ]);

            foreach ($lines as $line) {
                PreOrderItem::create([
                    'pre_order_id' => $preOrder->id,
                    'product_id' => $line['product_id'],
                    'product_name_snapshot' => $line['product_name_snapshot'],
                    'sku_snapshot' => $line['sku_snapshot'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'subtotal' => $line['subtotal'],
                    'total' => $line['total'],
                    'serial_numbers' => $line['serial_numbers'],
                ]);
            }

            return $preOrder;
        });

        $this->log($preOrder, 'created', null, [
            'status' => $preOrder->status,
            'total' => $preOrder->total,
        ], $userId);

        AuditLog::record('preorder.created', 'preorders', $preOrder, [
            'folio' => $preOrder->folio,
            'total' => $preOrder->total,
        ]);

        return $preOrder;
    }

    public function expireStale(): void
    {
        PreOrder::query()
            ->whereIn('status', [PreOrder::PENDIENTE, PreOrder::EN_PROCESO])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get()
            ->each(function (PreOrder $preOrder): void {
                $preOrder->update(['status' => PreOrder::VENCIDA]);

                $this->log($preOrder, 'expired', ['status' => PreOrder::EN_PROCESO], [
                    'status' => PreOrder::VENCIDA,
                ], null);

                AuditLog::record('preorder.expired', 'preorders', $preOrder, [
                    'folio' => $preOrder->folio,
                ]);
            });
    }

    public function markProcessing(PreOrder $preOrder, int $userId): void
    {
        $this->expireStale();

        DB::transaction(function () use ($preOrder, $userId): void {
            /** @var PreOrder $locked */
            $locked = PreOrder::query()->whereKey($preOrder->id)->lockForUpdate()->firstOrFail();

            if ($locked->sale_id || $locked->status === PreOrder::COMPLETADA) {
                throw ValidationException::withMessages([
                    'pre_order' => 'Esta pre-orden ya fue formalizada.',
                ]);
            }

            if (in_array($locked->status, [PreOrder::CANCELADA, PreOrder::VENCIDA], true)) {
                throw ValidationException::withMessages([
                    'pre_order' => 'Esta pre-orden no puede procesarse.',
                ]);
            }

            if ($locked->status === PreOrder::EN_PROCESO
                && $locked->processing_by !== $userId) {
                throw ValidationException::withMessages([
                    'pre_order' => 'Otro encargado está procesando esta orden.',
                ]);
            }

            if ($locked->status !== PreOrder::EN_PROCESO) {
                $old = ['status' => $locked->status];
                $locked->update([
                    'status' => PreOrder::EN_PROCESO,
                    'processing_by' => $userId,
                    'processing_at' => now(),
                ]);

                $this->log($locked, 'processing_started', $old, [
                    'status' => PreOrder::EN_PROCESO,
                ], $userId);

                AuditLog::record('preorder.processing_started', 'preorders', $locked, [
                    'folio' => $locked->folio,
                ]);
            }

            $preOrder->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    public function complete(PreOrder $preOrder, array $payment, int $userId): Sale
    {
        $this->expireStale();

        return DB::transaction(function () use ($preOrder, $payment, $userId): Sale {
            /** @var PreOrder $locked */
            $locked = PreOrder::query()->whereKey($preOrder->id)->lockForUpdate()->firstOrFail();

            if ($locked->sale_id || $locked->status === PreOrder::COMPLETADA) {
                throw ValidationException::withMessages([
                    'pre_order' => 'Esta pre-orden ya fue convertida en venta.',
                ]);
            }

            if (! in_array($locked->status, [PreOrder::PENDIENTE, PreOrder::EN_PROCESO], true)) {
                throw ValidationException::withMessages([
                    'pre_order' => 'La pre-orden no está disponible para formalizarse.',
                ]);
            }

            $locked->load('items');

            $sale = $this->sales->create([
                'folio' => $this->generateSaleFolio(),
                'warehouse_id' => $locked->warehouse_id,
                'user_id' => $userId,
                'sale_date' => now()->toDateString(),
                'payment_method' => $payment['payment_method'],
                'discount_percent' => 0,
                'notes' => $locked->notes,
                'items' => $locked->items->map(fn (PreOrderItem $item): array => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'serial_numbers' => $item->serial_numbers ?? [],
                ])->all(),
            ], $userId, $locked, true);

            $old = ['status' => $locked->status];
            $locked->update([
                'status' => PreOrder::COMPLETADA,
                'completed_by' => $userId,
                'completed_at' => now(),
                'sale_id' => $sale->id,
            ]);

            $this->log($locked, 'completed', $old, [
                'status' => PreOrder::COMPLETADA,
                'sale_folio' => $sale->folio,
            ], $userId);

            return $sale;
        });
    }

    public function cancel(PreOrder $preOrder, int $userId, ?string $reason): void
    {
        $this->expireStale();

        DB::transaction(function () use ($preOrder, $userId, $reason): void {
            /** @var PreOrder $locked */
            $locked = PreOrder::query()->whereKey($preOrder->id)->lockForUpdate()->firstOrFail();

            if ($locked->sale_id || $locked->status === PreOrder::COMPLETADA) {
                throw ValidationException::withMessages([
                    'pre_order' => 'No se puede cancelar una orden ya formalizada.',
                ]);
            }

            if ($locked->status === PreOrder::CANCELADA) {
                throw ValidationException::withMessages([
                    'pre_order' => 'La orden ya está cancelada.',
                ]);
            }

            $old = ['status' => $locked->status];
            $locked->update([
                'status' => PreOrder::CANCELADA,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'notes' => $reason ?: $locked->notes,
            ]);

            $this->log($locked, 'cancelled', $old, [
                'status' => PreOrder::CANCELADA,
                'reason' => $reason,
            ], $userId);

            AuditLog::record('preorder.cancelled', 'preorders', $locked, [
                'folio' => $locked->folio,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function log(PreOrder $preOrder, string $action, ?array $old, ?array $new, ?int $userId): void
    {
        PreOrderAuditLog::create([
            'pre_order_id' => $preOrder->id,
            'user_id' => $userId,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    private function generateFolio(): string
    {
        do {
            $folio = config('pos.preorder_folio_prefix', 'PO')
                .'-'.now()->format('Ymd')
                .'-'.strtoupper(Str::random(6));
        } while (PreOrder::where('folio', $folio)->exists());

        return $folio;
    }

    private function generateSaleFolio(): string
    {
        do {
            $folio = 'VEN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Sale::where('folio', $folio)->exists());

        return $folio;
    }
}
