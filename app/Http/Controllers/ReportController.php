<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    private const PERIODS = ['diario', 'semanal', 'mensual', 'anual', 'personalizado'];

    public function index(Request $request): Response
    {
        $this->authorize('reports.view');

        return Inertia::render('reports/Index', array_merge($this->build($request), [
            'periods' => [
                'diario' => 'Diario',
                'semanal' => 'Semanal',
                'mensual' => 'Mensual',
                'anual' => 'Anual',
                'personalizado' => 'Personalizado',
            ],
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name'])
                ->map(fn (Warehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                ])
                ->all(),
            'users' => User::orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                ])
                ->all(),
            'paymentMethods' => config('pos.payment_methods', []),
        ]));
    }

    public function print(Request $request): View
    {
        $this->authorize('reports.view');

        return view('reports.print', $this->build($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function build(Request $request): array
    {
        $period = (string) $request->input('period', 'mensual');

        if (! in_array($period, self::PERIODS, true)) {
            $period = 'mensual';
        }

        [$from, $to] = $this->range($period, $request);

        $warehouseId = $request->input('warehouse_id') ?: null;
        $userId = $request->input('user_id') ?: null;

        $sales = Sale::query()
            ->with(['warehouse', 'user', 'items.product'])
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get();

        $completed = $sales->where('status', 'completada');
        $cancelled = $sales->where('status', 'cancelada');

        $items = SaleItem::query()
            ->with('product')
            ->whereIn('sale_id', $completed->pluck('id'))
            ->get();

        $returns = SaleReturn::query()
            ->with(['sale.warehouse', 'sale.user'])
            ->whereBetween('created_at', [
                $from->toDateString().' 00:00:00',
                $to->toDateString().' 23:59:59',
            ])
            ->when($warehouseId, fn ($query) => $query->whereHas(
                'sale',
                fn ($saleQuery) => $saleQuery->where('warehouse_id', $warehouseId),
            ))
            ->when($userId, fn ($query) => $query->whereHas(
                'sale',
                fn ($saleQuery) => $saleQuery->where('user_id', $userId),
            ))
            ->get();

        $topProducts = $items
            ->groupBy('product_id')
            ->map(function ($group, int $productId): array {
                /** @var SaleItem $first */
                $first = $group->first();

                return [
                    'product_id' => $productId,
                    'product' => $first->product->name,
                    'quantity' => $group->sum('quantity'),
                    'amount' => round((float) $group->sum('amount'), 2),
                ];
            })
            ->sortByDesc('quantity')
            ->take(10)
            ->values()
            ->all();

        $byUser = $completed
            ->groupBy(fn (Sale $sale): string => $sale->user_id ? $sale->user->name : 'Sistema')
            ->map(fn ($group, string $name): array => [
                'name' => $name,
                'count' => $group->count(),
                'total' => round((float) $group->sum('total'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $byWarehouse = $completed
            ->groupBy(fn (Sale $sale): string => $sale->warehouse->name)
            ->map(fn ($group, string $name): array => [
                'name' => $name,
                'count' => $group->count(),
                'total' => round((float) $group->sum('total'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $paymentMethods = config('pos.payment_methods', []);

        $byPaymentMethod = $completed
            ->groupBy(fn (Sale $sale): string => $sale->payment_method)
            ->map(fn ($group, string $method): array => [
                'method' => $method,
                'label' => $paymentMethods[$method] ?? $method,
                'count' => $group->count(),
                'total' => round((float) $group->sum('total'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'filters' => [
                'period' => $period,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'warehouse_id' => $warehouseId,
                'user_id' => $userId,
            ],
            'summary' => [
                'sales_count' => $completed->count(),
                'total_sold' => round((float) $completed->sum('total'), 2),
                'products_sold' => (int) $items->sum('quantity'),
                'distinct_products' => $items->pluck('product_id')->unique()->count(),
                'discounts' => round((float) $completed->sum('discount_amount'), 2),
                'cancellations_count' => $cancelled->count(),
                'cancellations_total' => round((float) $cancelled->sum('total'), 2),
                'returns_count' => $returns->count(),
                'returns_total' => round((float) $returns->sum('total'), 2),
            ],
            'top_products' => $topProducts,
            'by_user' => $byUser,
            'by_warehouse' => $byWarehouse,
            'by_payment_method' => $byPaymentMethod,
            'sales' => $sales
                ->sortByDesc('sale_date')
                ->map(fn (Sale $sale): array => [
                    'id' => $sale->id,
                    'folio' => $sale->folio,
                    'sale_date' => $sale->sale_date->toDateString(),
                    'warehouse' => $sale->warehouse->name,
                    'user' => $sale->user_id ? $sale->user->name : 'Sistema',
                    'payment_method' => $paymentMethods[$sale->payment_method] ?? $sale->payment_method,
                    'status' => $sale->status,
                    'total' => $sale->total,
                ])
                ->values()
                ->all(),
            'returns' => $returns
                ->map(fn (SaleReturn $return): array => [
                    'id' => $return->id,
                    'folio' => $return->sale->folio,
                    'warehouse' => $return->sale->warehouse->name,
                    'user' => $return->sale->user_id ? $return->sale->user->name : 'Sistema',
                    'total' => $return->total,
                    'created_at' => $return->created_at->toISOString(),
                ])
                ->all(),
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function range(string $period, Request $request): array
    {
        $now = now()->startOfDay();

        $from = match ($period) {
            'diario' => $now->copy(),
            'semanal' => $now->copy()->startOfWeek(),
            'anual' => $now->copy()->startOfYear(),
            'personalizado' => $this->parseDate($request->input('from')) ?? $now->copy()->startOfMonth(),
            default => $now->copy()->startOfMonth(),
        };

        $to = match ($period) {
            'diario' => $now->copy(),
            'semanal' => $now->copy()->endOfWeek(),
            'anual' => $now->copy()->endOfYear(),
            'personalizado' => $this->parseDate($request->input('to')) ?? $now->copy()->endOfMonth(),
            default => $now->copy()->endOfMonth(),
        };

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return now()->parse($value)->startOfDay();
        } catch (\Exception) {
            return null;
        }
    }
}
