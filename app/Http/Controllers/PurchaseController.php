<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductPurchasePriceHistory;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchasePriceHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PurchasePriceHistoryService $priceHistory,
    ) {}

    public function index(): Response
    {
        $this->authorize('purchases.view');

        return Inertia::render('purchases/Index', [
            'purchases' => Purchase::with(['supplier', 'user'])
                ->withCount('items')
                ->latest()
                ->get()
                ->map(fn (Purchase $purchase): array => [
                    'id' => $purchase->id,
                    'folio' => $purchase->folio,
                    'supplier' => $purchase->supplier->name,
                    'purchase_date' => $purchase->purchase_date->toDateString(),
                    'user' => $purchase->user_id ? $purchase->user->name : 'Sistema',
                    'subtotal' => $purchase->subtotal,
                    'taxes' => $purchase->taxes,
                    'total' => $purchase->total,
                    'items_count' => $purchase->items_count,
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('purchases.create');

        return Inertia::render('purchases/Create', [
            'suppliers' => Supplier::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
            'productSearchFields' => config('pos.product_search_fields', []),
            'taxRates' => config('pos.tax_rates'),
        ]);
    }

    /**
     * Save the invoice, recalculate totals on the server and update stock.
     */
    public function store(StorePurchaseRequest $request): SymfonyResponse
    {
        $data = $request->validated();
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $taxes = 0.0;
        $lines = [];

        $currency = (string) ($data['currency'] ?? config('pos.currency', 'MXN'));

        foreach ($data['items'] as $item) {
            $quantity = (int) $item['quantity'];
            $originalUnitPrice = (float) $item['unit_cost'];
            $lineSubtotal = round($quantity * $originalUnitPrice, 2);
            $discountAmount = min((float) ($item['discount_amount'] ?? 0), $lineSubtotal);
            $amount = round($lineSubtotal - $discountAmount, 2);
            $itemTax = round($amount * ((float) $item['tax_rate']) / 100, 2);
            $unitCost = $quantity > 0 ? round($amount / $quantity, 2) : 0.0;

            $subtotal += $amount;
            $taxes += $itemTax;

            $lines[] = [
                'product_id' => $item['product_id'],
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'original_unit_price' => $originalUnitPrice,
                'discount_amount' => round($discountAmount, 4),
                'tax_rate' => (float) $item['tax_rate'],
                'tax_amount' => $itemTax,
                'gross_amount' => round($amount + $itemTax, 4),
                'amount' => $amount,
                'currency' => $currency,
            ];
        }

        $subtotal = round($subtotal, 2);
        $taxes = round($taxes, 2);
        $total = round($subtotal + $taxes, 2);

        $userId = $request->user()->id;

        $purchase = DB::transaction(function () use ($data, $lines, $products, $subtotal, $taxes, $total, $userId, $currency): Purchase {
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
            ]);

            foreach ($lines as $line) {
                $purchase->items()->create($line);

                $product = $products->get($line['product_id']);

                if (! $product) {
                    abort(422, 'Uno de los productos ya no está disponible.');
                }

                $this->inventory->increase($product, $line['quantity'], $purchase);

                $product->update(['cost' => $line['unit_cost']]);
            }

            $this->priceHistory->syncPurchase($purchase->load(['supplier', 'user', 'items.product']));

            return $purchase;
        });

        AuditLog::record('purchase.created', 'purchases', $purchase, [
            'folio' => $purchase->folio,
            'total' => $purchase->total,
            'items' => count($lines),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Factura guardada e inventario actualizado.')]);

        // The ticket is a plain HTML view, so leave the Inertia page entirely.
        return Inertia::location(to_route('purchases.ticket', $purchase));
    }

    public function cancel(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->authorize('purchases.update');

        if ($purchase->isCancelled()) {
            return to_route('purchases.index');
        }

        $purchase->load(['items.product']);
        $warehouse = Warehouse::main();
        $userId = $request->user()->id;
        $reason = (string) $request->input('reason', '');

        DB::transaction(function () use ($purchase, $warehouse, $userId, $reason): void {
            $purchase->update([
                'status' => 'ANULADO',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason ?: null,
            ]);

            foreach ($purchase->items as $item) {
                $this->inventory->decrease($item->product, $item->quantity, $warehouse, $purchase);
            }

            $this->priceHistory->markPurchaseCancelled($purchase, $userId);

            $productIds = $purchase->items->pluck('product_id')->unique()->all();

            foreach ($productIds as $productId) {
                $last = ProductPurchasePriceHistory::query()
                    ->where('product_id', $productId)
                    ->where('status', ProductPurchasePriceHistory::VALID)
                    ->orderBy('purchase_date', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();

                if ($last) {
                    Product::whereKey($productId)->update(['cost' => $last->net_unit_cost]);
                }
            }
        });

        AuditLog::record('purchase.cancelled', 'purchases', $purchase, [
            'folio' => $purchase->folio,
            'reason' => $reason,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Factura cancelada; histórico marcado como anulado.')]);

        return to_route('purchases.index');
    }

    /**
     * Printable purchase ticket.
     */
    public function ticket(Purchase $purchase): View
    {
        $this->authorize('purchases.view');

        $purchase->load(['supplier', 'user', 'items.product']);

        return view('purchases.ticket', [
            'purchase' => $purchase,
        ]);
    }
}
