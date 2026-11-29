<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PurchaseController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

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

        foreach ($data['items'] as $item) {
            $amount = round(((float) $item['quantity']) * ((float) $item['unit_cost']), 2);
            $itemTax = round($amount * ((float) $item['tax_rate']) / 100, 2);

            $subtotal += $amount;
            $taxes += $itemTax;

            $lines[] = [
                'product_id' => $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'unit_cost' => (float) $item['unit_cost'],
                'tax_rate' => (float) $item['tax_rate'],
                'tax_amount' => $itemTax,
                'amount' => $amount,
            ];
        }

        $subtotal = round($subtotal, 2);
        $taxes = round($taxes, 2);
        $total = round($subtotal + $taxes, 2);

        $userId = $request->user()->id;

        $purchase = DB::transaction(function () use ($data, $lines, $products, $subtotal, $taxes, $total, $userId): Purchase {
            $purchase = Purchase::create([
                'folio' => $data['folio'],
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'taxes' => $taxes,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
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
