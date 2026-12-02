<?php

namespace App\Http\Controllers;

use App\Models\PriceAlert;
use App\Models\PriceAlertSetting;
use App\Models\Product;
use App\Models\ProductPurchasePriceHistory;
use App\Models\Supplier;
use App\Services\XlsxExporter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PriceHistoryController extends Controller
{
    public function __construct(private readonly XlsxExporter $xlsx) {}

    public function index(Request $request): Response
    {
        $this->authorize('prices.view');

        $search = trim((string) $request->input('search', ''));
        $productId = $request->input('product_id') ?: null;
        $period = (string) $request->input('period', '12m');
        $from = (string) $request->input('from', '');
        $to = (string) $request->input('to', '');
        $supplierId = $request->input('supplier_id') ?: null;
        $providerMode = (string) $request->input('provider_mode', 'all');
        $sort = (string) $request->input('sort', 'date');
        $direction = (string) $request->input('direction', 'desc');
        $filterSupplierId = $providerMode === 'single' ? $supplierId : null;

        [$rangeFrom, $rangeTo] = $this->range($period, $from, $to);

        $products = Product::query()
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%"),
            ))
            ->orderBy('name')
            ->paginate(15, ['id', 'name', 'sku', 'barcode', 'unit'], 'products_page');

        $selected = $productId
            ? Product::query()->whereKey($productId)->firstOrFail()
            : null;

        $historyQuery = ProductPurchasePriceHistory::query()
            ->with(['supplier', 'purchase'])
            ->where('product_id', $selected ? $selected->id : 0)
            ->where('status', ProductPurchasePriceHistory::VALID)
            ->when($filterSupplierId, fn ($query) => $query->where('supplier_id', $filterSupplierId))
            ->when($rangeFrom, fn ($query) => $query->whereDate('purchase_date', '>=', $rangeFrom->toDateString()))
            ->when($rangeTo, fn ($query) => $query->whereDate('purchase_date', '<=', $rangeTo->toDateString()));

        $allHistory = (clone $historyQuery)
            ->orderBy('purchase_date')
            ->orderBy('id')
            ->get();

        $chart = $allHistory
            ->map(fn (ProductPurchasePriceHistory $history): array => $this->row($history))
            ->values()
            ->all();

        $historyPaginator = (clone $historyQuery)
            ->orderBy(
                $sort === 'cost' ? 'net_unit_cost' : 'purchase_date',
                $direction === 'asc' ? 'asc' : 'desc',
            )
            ->orderBy('id', $direction === 'asc' ? 'asc' : 'desc')
            ->paginate(25, ['*'], 'history_page');

        $historyPaginator->getCollection()->transform(
            fn (ProductPurchasePriceHistory $history): array => $this->row($history),
        );

        return Inertia::render('price-history/Index', [
            'products' => $products->toArray(),
            'selected' => $selected ? [
                'id' => $selected->id,
                'name' => $selected->name,
                'sku' => $selected->sku,
                'barcode' => $selected->barcode,
                'unit' => $selected->unit,
            ] : null,
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'period' => $period,
                'from' => $from,
                'to' => $to,
                'supplier_id' => $supplierId,
                'provider_mode' => $providerMode,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'periods' => [
                '30d' => 'Últimos 30 días',
                '60d' => 'Últimos 60 días',
                '90d' => 'Últimos 90 días',
                '6m' => 'Últimos 6 meses',
                '12m' => 'Últimos 12 meses',
                'all' => 'Todo el historial',
                'custom' => 'Rango personalizado',
            ],
            'suppliers' => $selected
                ? ProductPurchasePriceHistory::query()
                    ->where('product_id', $selected->id)
                    ->where('status', ProductPurchasePriceHistory::VALID)
                    ->distinct()
                    ->get(['supplier_id', 'supplier_name_snapshot'])
                    ->map(fn (ProductPurchasePriceHistory $history): array => [
                        'id' => $history->supplier_id,
                        'name' => $history->supplier_name_snapshot,
                    ])
                    ->all()
                : Supplier::where('active', true)->orderBy('name')->get(['id', 'name'])->all(),
            'indicators' => $this->indicators($allHistory),
            'provider_comparison' => $this->providerComparison($allHistory),
            'chart' => $chart,
            'history' => $historyPaginator->toArray(),
            'alerts' => PriceAlert::query()
                ->when($selected, fn ($query) => $query->where('product_id', $selected->id))
                ->orderByDesc('created_at')
                ->take(10)
                ->get()
                ->map(fn (PriceAlert $alert): array => [
                    'id' => $alert->id,
                    'product' => $alert->product_name_snapshot,
                    'supplier' => $alert->supplier_name_snapshot,
                    'previous_cost' => $alert->previous_cost,
                    'new_cost' => $alert->new_cost,
                    'variation_percent' => $alert->variation_percent,
                    'purchase_date' => $alert->purchase_date->toDateString(),
                    'status' => $alert->status,
                ])
                ->all(),
            'alert_threshold' => PriceAlertSetting::current()->increase_alert_percent,
            'canConfigure' => $request->user()->can('prices.configure'),
            'canExport' => $request->user()->can('prices.export'),
            'conversion_warning' => $allHistory->contains(fn (ProductPurchasePriceHistory $history): bool => ! $history->conversion_available),
        ]);
    }

    public function increments(Request $request): Response
    {
        $this->authorize('prices.view');

        $period = (string) $request->input('period', '90d');
        [$from, $to] = $this->range($period, '', '');

        $records = ProductPurchasePriceHistory::query()
            ->with('supplier')
            ->where('status', ProductPurchasePriceHistory::VALID)
            ->when($from, fn ($query) => $query->whereDate('purchase_date', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('purchase_date', '<=', $to->toDateString()))
            ->orderBy('purchase_date')
            ->orderBy('id')
            ->get();

        $rows = $records
            ->groupBy('product_id')
            ->map(function ($group): ?array {
                $first = $group->first();
                $last = $group->last();

                if ($first->net_unit_cost >= $last->net_unit_cost) {
                    return null;
                }

                $previousCost = (float) $first->net_unit_cost;
                $currentCost = (float) $last->net_unit_cost;
                $increaseAmount = round($currentCost - $previousCost, 4);
                $increasePercent = $previousCost > 0
                    ? round(($increaseAmount / $previousCost) * 100, 4)
                    : null;

                return [
                    'product_id' => $first->product_id,
                    'product' => $first->product_name_snapshot,
                    'sku' => $first->product_sku_snapshot,
                    'supplier' => $last->supplier_name_snapshot,
                    'previous_cost' => $previousCost,
                    'current_cost' => $currentCost,
                    'increase_amount' => $increaseAmount,
                    'increase_percent' => $increasePercent,
                    'purchase_date' => $last->purchase_date->toDateString(),
                ];
            })
            ->filter()
            ->values();

        $sort = (string) $request->input('sort', 'percent');

        $rows = $sort === 'amount'
            ? $rows->sortByDesc('increase_amount')->values()
            : $rows->sortByDesc('increase_percent')->values();

        return Inertia::render('price-history/Increments', [
            'rows' => $rows->all(),
            'period' => $period,
            'periods' => [
                '30d' => 'Últimos 30 días',
                '60d' => 'Últimos 60 días',
                '90d' => 'Últimos 90 días',
                '6m' => 'Últimos 6 meses',
                '12m' => 'Últimos 12 meses',
            ],
            'sort' => $sort,
            'canExport' => $request->user()->can('prices.export'),
        ]);
    }

    public function export(Request $request, string $type): SymfonyResponse
    {
        $this->authorize('prices.export');

        [$headers, $rows] = $this->exportRows($request, $type);

        return $this->xlsx->make($type.'-'.now()->format('Ymd-His').'.xlsx', $headers, $rows);
    }

    public function acknowledgeAlert(PriceAlert $priceAlert): RedirectResponse
    {
        $this->authorize('prices.view');

        $priceAlert->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);

        return back();
    }

    public function updateAlertSettings(Request $request): RedirectResponse
    {
        $this->authorize('prices.configure');

        $validated = $request->validate([
            'increase_alert_percent' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        PriceAlertSetting::current()->update($validated);

        return back();
    }

    /**
     * @return array{CarbonImmutable|null, CarbonImmutable|null}
     */
    private function range(string $period, string $from, string $to): array
    {
        $now = CarbonImmutable::now()->endOfDay();

        return match ($period) {
            '30d' => [CarbonImmutable::now()->subDays(29)->startOfDay(), $now],
            '60d' => [CarbonImmutable::now()->subDays(59)->startOfDay(), $now],
            '90d' => [CarbonImmutable::now()->subDays(89)->startOfDay(), $now],
            '6m' => [CarbonImmutable::now()->subMonths(6)->startOfDay(), $now],
            '12m' => [CarbonImmutable::now()->subMonths(12)->startOfDay(), $now],
            'custom' => [
                $from !== '' ? CarbonImmutable::parse($from)->startOfDay() : null,
                $to !== '' ? CarbonImmutable::parse($to)->endOfDay() : null,
            ],
            default => [null, null],
        };
    }

    /**
     * @param  Collection<int, ProductPurchasePriceHistory>  $history
     * @return array<string, mixed>
     */
    private function indicators($history): array
    {
        if ($history->isEmpty()) {
            return [
                'last_net_unit_cost' => null,
                'last_gross_unit_cost' => null,
                'average_net_unit_cost' => null,
                'average_gross_unit_cost' => null,
                'minimum_net_unit_cost' => null,
                'maximum_net_unit_cost' => null,
                'minimum_gross_unit_cost' => null,
                'maximum_gross_unit_cost' => null,
                'last_purchase_date' => null,
                'last_supplier' => null,
                'variation_percent' => null,
                'records' => 0,
            ];
        }

        $last = $history->last();
        $previous = $history->count() >= 2 ? $history[$history->count() - 2] : null;

        $weightedBase = $history->sum(fn (ProductPurchasePriceHistory $history): float => (float) ($history->base_quantity ?: $history->quantity));
        $averageNet = $weightedBase > 0
            ? $history->sum(fn (ProductPurchasePriceHistory $history): float => (float) $history->net_unit_cost * (float) ($history->base_quantity ?: $history->quantity)) / $weightedBase
            : $history->avg(fn (ProductPurchasePriceHistory $history): float => (float) $history->net_unit_cost);
        $averageGross = $weightedBase > 0
            ? $history->sum(fn (ProductPurchasePriceHistory $history): float => (float) $history->gross_unit_cost * (float) ($history->base_quantity ?: $history->quantity)) / $weightedBase
            : $history->avg(fn (ProductPurchasePriceHistory $history): float => (float) $history->gross_unit_cost);

        return [
            'last_net_unit_cost' => (float) $last->net_unit_cost,
            'last_gross_unit_cost' => (float) $last->gross_unit_cost,
            'average_net_unit_cost' => round($averageNet, 4),
            'average_gross_unit_cost' => round($averageGross, 4),
            'minimum_net_unit_cost' => (float) $history->min('net_unit_cost'),
            'maximum_net_unit_cost' => (float) $history->max('net_unit_cost'),
            'minimum_gross_unit_cost' => (float) $history->min('gross_unit_cost'),
            'maximum_gross_unit_cost' => (float) $history->max('gross_unit_cost'),
            'last_purchase_date' => $last->purchase_date->toDateString(),
            'last_supplier' => $last->supplier_name_snapshot,
            'variation_percent' => $previous && (float) $previous->net_unit_cost > 0
                ? round((((float) $last->net_unit_cost - (float) $previous->net_unit_cost) / (float) $previous->net_unit_cost) * 100, 4)
                : null,
            'records' => $history->count(),
        ];
    }

    /**
     * @param  Collection<int, ProductPurchasePriceHistory>  $history
     * @return array<int, array<string, mixed>>
     */
    private function providerComparison($history): array
    {
        return $history
            ->groupBy('supplier_id')
            ->map(function ($group): array {
                /** @var ProductPurchasePriceHistory $last */
                $last = $group->last();
                $first = $group->first();
                $base = $group->sum(fn (ProductPurchasePriceHistory $history): float => (float) ($history->base_quantity ?: $history->quantity));
                $average = $base > 0
                    ? $group->sum(fn (ProductPurchasePriceHistory $history): float => (float) $history->net_unit_cost * (float) ($history->base_quantity ?: $history->quantity)) / $base
                    : $group->avg(fn (ProductPurchasePriceHistory $history): float => (float) $history->net_unit_cost);

                return [
                    'supplier_id' => $last->supplier_id,
                    'supplier' => $last->supplier_name_snapshot,
                    'last_purchase_date' => $last->purchase_date->toDateString(),
                    'last_net_unit_cost' => (float) $last->net_unit_cost,
                    'last_gross_unit_cost' => (float) $last->gross_unit_cost,
                    'average_net_unit_cost' => round($average, 4),
                    'count' => $group->count(),
                    'variation_percent' => $group->count() >= 2 && (float) $first->net_unit_cost > 0
                        ? round((((float) $last->net_unit_cost - (float) $first->net_unit_cost) / (float) $first->net_unit_cost) * 100, 4)
                        : null,
                    'conversion_available' => $group->every(fn (ProductPurchasePriceHistory $history): bool => $history->conversion_available),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ProductPurchasePriceHistory $history): array
    {
        return [
            'id' => $history->id,
            'purchase_id' => $history->purchase_id,
            'invoice_number' => $history->invoice_number,
            'purchase_date' => $history->purchase_date->toDateString(),
            'product_id' => $history->product_id,
            'product' => $history->product_name_snapshot,
            'sku' => $history->product_sku_snapshot,
            'supplier_id' => $history->supplier_id,
            'supplier' => $history->supplier_name_snapshot,
            'quantity' => (float) $history->quantity,
            'unit_of_measure' => $history->unit_of_measure,
            'original_unit_price' => (float) $history->original_unit_price,
            'discount_amount' => (float) $history->discount_amount,
            'discount_per_unit' => (float) $history->discount_per_unit,
            'net_unit_cost' => (float) $history->net_unit_cost,
            'tax_rate' => (float) $history->tax_rate,
            'tax_amount' => (float) $history->tax_amount,
            'gross_unit_cost' => (float) $history->gross_unit_cost,
            'currency' => $history->currency,
            'base_quantity' => $history->base_quantity ? (float) $history->base_quantity : null,
            'base_unit' => $history->base_unit,
            'normalized_net_unit_cost' => $history->normalized_net_unit_cost ? (float) $history->normalized_net_unit_cost : null,
            'normalized_gross_unit_cost' => $history->normalized_gross_unit_cost ? (float) $history->normalized_gross_unit_cost : null,
            'conversion_available' => $history->conversion_available,
        ];
    }

    /**
     * @return array{array<int, string>, array<int, array<int, mixed>>}
     */
    private function exportRows(Request $request, string $type): array
    {
        $productId = $request->input('product_id');
        $period = (string) $request->input('period', 'all');
        [$from, $to] = $this->range($period, (string) $request->input('from', ''), (string) $request->input('to', ''));
        $supplierId = $request->input('supplier_id') ?: null;

        $historyQuery = ProductPurchasePriceHistory::query()
            ->where('status', ProductPurchasePriceHistory::VALID)
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->when($from, fn ($query) => $query->whereDate('purchase_date', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('purchase_date', '<=', $to->toDateString()))
            ->orderBy('purchase_date')
            ->orderBy('id');

        $history = $historyQuery->get();

        return match ($type) {
            'comparacion-proveedores' => [
                ['Proveedor', 'Última fecha', 'Último neto', 'Último con impuestos', 'Promedio neto', 'Compras', 'Variación %', 'Base comparable'],
                collect($this->providerComparison($history))->map(fn (array $row): array => [
                    $row['supplier'], $row['last_purchase_date'], $row['last_net_unit_cost'], $row['last_gross_unit_cost'],
                    $row['average_net_unit_cost'], $row['count'], $row['variation_percent'], $row['conversion_available'] ? 'Sí' : 'No',
                ])->all(),
            ],
            'productos-incremento-costos' => [
                ['Producto', 'SKU', 'Proveedor', 'Costo anterior', 'Costo actual', 'Incremento monto', 'Incremento %', 'Fecha'],
                $this->incrementRows($history),
            ],
            'historico-compras-proveedor' => [
                ['Fecha', 'Folio', 'Proveedor', 'Producto', 'SKU', 'Cantidad', 'Unidad', 'Precio original', 'Descuento', 'Neto', 'Impuestos', 'Con impuestos', 'Moneda'],
                $history->where('supplier_id', $supplierId)->map(fn (ProductPurchasePriceHistory $history): array => [
                    $history->purchase_date->toDateString(), $history->invoice_number, $history->supplier_name_snapshot,
                    $history->product_name_snapshot, $history->product_sku_snapshot, $history->quantity, $history->unit_of_measure,
                    $history->original_unit_price, $history->discount_amount, $history->net_unit_cost, $history->tax_amount,
                    $history->gross_unit_cost, $history->currency,
                ])->values()->all(),
            ],
            default => [
                ['Fecha', 'Folio', 'Proveedor', 'Producto', 'SKU', 'Cantidad', 'Unidad', 'Precio original', 'Descuento', 'Neto', 'Tasa impuesto', 'Impuestos', 'Con impuestos', 'Moneda', 'Unidad base', 'Cantidad base', 'Neto normalizado', 'Con impuestos normalizado'],
                $history->map(fn (ProductPurchasePriceHistory $history): array => [
                    $history->purchase_date->toDateString(), $history->invoice_number, $history->supplier_name_snapshot,
                    $history->product_name_snapshot, $history->product_sku_snapshot, $history->quantity, $history->unit_of_measure,
                    $history->original_unit_price, $history->discount_amount, $history->net_unit_cost, $history->tax_rate,
                    $history->tax_amount, $history->gross_unit_cost, $history->currency, $history->base_unit,
                    $history->base_quantity, $history->normalized_net_unit_cost, $history->normalized_gross_unit_cost,
                ])->all(),
            ],
        };
    }

    /**
     * @param  Collection<int, ProductPurchasePriceHistory>  $history
     * @return array<int, array<int, mixed>>
     */
    private function incrementRows($history): array
    {
        return $history
            ->groupBy('product_id')
            ->map(function ($group): ?array {
                $first = $group->first();
                $last = $group->last();

                if ($first->net_unit_cost >= $last->net_unit_cost) {
                    return null;
                }

                $previous = (float) $first->net_unit_cost;
                $current = (float) $last->net_unit_cost;
                $amount = round($current - $previous, 4);

                return [
                    $first->product_name_snapshot, $first->product_sku_snapshot, $last->supplier_name_snapshot,
                    $previous, $current, $amount, $previous > 0 ? round(($amount / $previous) * 100, 4) : null,
                    $last->purchase_date->toDateString(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
