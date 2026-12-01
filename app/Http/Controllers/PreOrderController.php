<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelPreOrderRequest;
use App\Http\Requests\CompletePreOrderRequest;
use App\Http\Requests\StorePreOrderRequest;
use App\Models\InventoryStock;
use App\Models\PreOrder;
use App\Models\ProductSerial;
use App\Models\Warehouse;
use App\Services\PreOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class PreOrderController extends Controller
{
    public function __construct(private readonly PreOrderService $preOrders) {}

    public function index(Request $request): Response
    {
        $this->authorize('preorders.view');
        $this->preOrders->expireStale();

        $folio = trim((string) $request->input('folio', ''));
        $status = (string) $request->input('status', '');
        $from = (string) $request->input('from', '');
        $to = (string) $request->input('to', '');
        $canSeeAll = $request->user()->can('preorders.process');

        $query = PreOrder::query()
            ->with(['user', 'warehouse', 'sale'])
            ->withCount('items')
            ->when($folio !== '', fn ($query) => $query->where('folio', 'like', "%{$folio}%"))
            ->when(in_array($status, PreOrder::statuses(), true), fn ($query) => $query->where('status', $status))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when(! $canSeeAll, fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest();

        return Inertia::render('pre-orders/Index', [
            'orders' => $query->take(200)->get()
                ->map(fn (PreOrder $order): array => [
                    'id' => $order->id,
                    'folio' => $order->folio,
                    'created_at' => $order->created_at->toISOString(),
                    'cashier' => $order->user_id ? $order->user->name : 'Sistema',
                    'items_count' => $order->items_count,
                    'total' => $order->total,
                    'status' => $order->status,
                    'sale_folio' => $order->sale?->folio,
                ])
                ->all(),
            'filters' => [
                'folio' => $folio,
                'status' => $status,
                'from' => $from,
                'to' => $to,
            ],
            'statuses' => PreOrder::statuses(),
            'canProcess' => $canSeeAll,
            'canCreate' => $request->user()->can('preorders.create'),
            'canCancel' => $request->user()->can('preorders.cancel'),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('preorders.create');

        return Inertia::render('pre-orders/Create', [
            'warehouses' => Warehouse::where('active', true)
                ->orderByRaw("type = 'matriz' DESC")
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'type'])
                ->map(fn (Warehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'code' => $warehouse->code,
                    'type' => $warehouse->type,
                ])
                ->all(),
            'productSearchFields' => config('pos.product_search_fields', []),
            'stocks' => InventoryStock::get(['product_id', 'warehouse_id', 'quantity'])
                ->map(fn (InventoryStock $stock): array => [
                    'product_id' => (int) $stock->product_id,
                    'warehouse_id' => (int) $stock->warehouse_id,
                    'quantity' => (int) $stock->quantity,
                ])
                ->all(),
            'serials' => ProductSerial::where('status', ProductSerial::ACTIVO)
                ->whereNotNull('warehouse_id')
                ->get(['id', 'product_id', 'warehouse_id', 'serial_number'])
                ->map(fn (ProductSerial $serial): array => [
                    'id' => $serial->id,
                    'product_id' => $serial->product_id,
                    'warehouse_id' => $serial->warehouse_id,
                    'serial_number' => $serial->serial_number,
                ])
                ->all(),
            'taxRates' => config('pos.tax_rates', []),
            'mainWarehouseId' => Warehouse::main()->id,
        ]);
    }

    public function store(StorePreOrderRequest $request): RedirectResponse
    {
        $order = $this->preOrders->create($request->validated(), $request->user()->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Pre-orden generada: ').$order->folio,
        ]);

        return to_route('pre-orders.show', $order);
    }

    public function find(Request $request): RedirectResponse
    {
        $folio = trim((string) $request->input('folio', ''));

        if ($folio === '') {
            throw ValidationException::withMessages(['folio' => 'Ingresa un folio.']);
        }

        $order = PreOrder::where('folio', $folio)->firstOrFail();
        $this->authorizeView($request, $order);

        return to_route('pre-orders.show', $order);
    }

    public function show(Request $request, PreOrder $preOrder): Response
    {
        $this->authorizeView($request, $preOrder);

        return Inertia::render('pre-orders/Show', [
            'order' => $this->orderData($preOrder->load(['user', 'warehouse', 'sale'])),
            'items' => $preOrder->items
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'product' => $item->product_name_snapshot,
                    'sku' => $item->sku_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'tax_amount' => $item->tax_amount,
                    'subtotal' => $item->subtotal,
                    'total' => $item->total,
                    'serials' => $item->serial_numbers ?? [],
                ])
                ->all(),
            'audits' => $preOrder->audits()
                ->with('user')
                ->latest()
                ->get()
                ->map(fn ($audit): array => [
                    'id' => $audit->id,
                    'action' => $audit->action,
                    'user' => $audit->user_id ? $audit->user->name : 'Sistema',
                    'old_values' => $audit->old_values,
                    'new_values' => $audit->new_values,
                    'created_at' => $audit->created_at->toISOString(),
                ])
                ->all(),
            'canProcess' => $request->user()->can('preorders.process'),
            'canCancel' => $request->user()->can('preorders.cancel'),
            'canCreate' => $request->user()->can('preorders.create'),
        ]);
    }

    public function receipt(Request $request, PreOrder $preOrder): View
    {
        $this->authorizeView($request, $preOrder);
        $preOrder->load(['user', 'warehouse', 'items']);

        return view('pre-orders.receipt', ['order' => $preOrder]);
    }

    public function processForm(Request $request, PreOrder $preOrder): Response
    {
        $this->authorize('preorders.process');
        $this->preOrders->markProcessing($preOrder, $request->user()->id);
        $preOrder->refresh()->load(['items', 'user', 'warehouse']);

        return Inertia::render('pre-orders/Process', [
            'order' => $this->orderData($preOrder),
            'items' => $preOrder->items
                ->map(fn ($item): array => [
                    'product' => $item->product_name_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'total' => $item->total,
                ])
                ->all(),
            'paymentMethods' => config('pos.payment_methods', []),
        ]);
    }

    public function complete(CompletePreOrderRequest $request, PreOrder $preOrder): RedirectResponse
    {
        $sale = $this->preOrders->complete($preOrder, $request->validated(), $request->user()->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Venta formalizada: ').$sale->folio]);

        return to_route('pre-orders.confirmation', $preOrder);
    }

    public function confirmation(Request $request, PreOrder $preOrder): Response
    {
        $this->authorizeView($request, $preOrder);
        $preOrder->load(['sale', 'user']);

        if (! $preOrder->sale) {
            throw ValidationException::withMessages([
                'pre_order' => 'Esta orden todavía no tiene una venta asociada.',
            ]);
        }

        return Inertia::render('pre-orders/Confirmation', [
            'sale' => [
                'id' => $preOrder->sale->id,
                'folio' => $preOrder->sale->folio,
                'total' => $preOrder->sale->total,
                'payment_method' => $preOrder->sale->payment_method,
                'user' => $preOrder->sale->user_id ? $preOrder->sale->user->name : 'Sistema',
            ],
            'preOrderFolio' => $preOrder->folio,
            'paymentMethods' => config('pos.payment_methods', []),
        ]);
    }

    public function cancel(CancelPreOrderRequest $request, PreOrder $preOrder): RedirectResponse
    {
        $this->preOrders->cancel($preOrder, $request->user()->id, $request->input('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Pre-orden cancelada.')]);

        return to_route('pre-orders.show', $preOrder);
    }

    private function authorizeView(Request $request, PreOrder $preOrder): void
    {
        $this->authorize('preorders.view');

        if (! $request->user()->can('preorders.process') && $preOrder->user_id !== $request->user()->id) {
            abort(403, __('No puedes consultar esta pre-orden.'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function orderData(PreOrder $order): array
    {
        return [
            'id' => $order->id,
            'folio' => $order->folio,
            'created_at' => $order->created_at->toISOString(),
            'status' => $order->status,
            'subtotal' => $order->subtotal,
            'tax' => $order->tax,
            'total' => $order->total,
            'notes' => $order->notes,
            'cashier' => $order->user_id ? $order->user->name : 'Sistema',
            'warehouse' => $order->warehouse->name,
            'sale_folio' => $order->sale?->folio,
        ];
    }
}
