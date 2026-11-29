<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de ventas {{ $filters['from'] }} - {{ $filters['to'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, sans-serif; color: #111; margin: 0; padding: 24px; }
        h1 { font-size: 20px; margin: 0; }
        h2 { font-size: 14px; margin: 24px 0 8px; border-bottom: 1px solid #ccc; padding-bottom: 4px; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 16px; }
        .meta { font-size: 12px; color: #555; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .card { border: 1px solid #ddd; padding: 10px; }
        .card span { display: block; font-size: 11px; color: #666; }
        .card strong { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { border-bottom: 1px solid #eee; padding: 5px; text-align: left; }
        .right { text-align: right; }
        .actions { margin-top: 20px; }
        button { font: inherit; padding: 8px 14px; border: 1px solid #111; border-radius: 4px; background: #111; color: #fff; cursor: pointer; }
        @media print { .actions { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Reporte de ventas</h1>
            <div class="meta">
                Periodo: {{ $filters['period'] }} ·
                {{ $filters['from'] }} al {{ $filters['to'] }}
            </div>
        </div>
        <div class="meta">{{ config('app.name') }}</div>
    </div>

    <div class="summary">
        <div class="card"><span>Ventas</span><strong>{{ $summary['sales_count'] }}</strong></div>
        <div class="card"><span>Total vendido</span><strong>{{ number_format((float) $summary['total_sold'], 2) }}</strong></div>
        <div class="card"><span>Productos vendidos</span><strong>{{ $summary['products_sold'] }}</strong></div>
        <div class="card"><span>Descuentos</span><strong>{{ number_format((float) $summary['discounts'], 2) }}</strong></div>
        <div class="card"><span>Cancelaciones</span><strong>{{ $summary['cancellations_count'] }}</strong></div>
        <div class="card"><span>Monto cancelado</span><strong>{{ number_format((float) $summary['cancellations_total'], 2) }}</strong></div>
        <div class="card"><span>Devoluciones</span><strong>{{ $summary['returns_count'] }}</strong></div>
        <div class="card"><span>Monto devuelto</span><strong>{{ number_format((float) $summary['returns_total'], 2) }}</strong></div>
    </div>

    <h2>Productos más vendidos</h2>
    <table>
        <thead><tr><th>Producto</th><th class="right">Cantidad</th><th class="right">Importe</th></tr></thead>
        <tbody>
            @foreach ($top_products as $row)
                <tr>
                    <td>{{ $row['product'] }}</td>
                    <td class="right">{{ $row['quantity'] }}</td>
                    <td class="right">{{ number_format((float) $row['amount'], 2) }}</td>
                </tr>
            @endforeach
            @if (count($top_products) === 0)
                <tr><td colspan="3">Sin datos</td></tr>
            @endif
        </tbody>
    </table>

    <h2>Ventas por usuario</h2>
    <table>
        <thead><tr><th>Usuario</th><th class="right">Ventas</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($by_user as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="right">{{ $row['count'] }}</td>
                    <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Ventas por sucursal</h2>
    <table>
        <thead><tr><th>Almacén</th><th class="right">Ventas</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($by_warehouse as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="right">{{ $row['count'] }}</td>
                    <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Métodos de pago</h2>
    <table>
        <thead><tr><th>Método</th><th class="right">Ventas</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($by_payment_method as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="right">{{ $row['count'] }}</td>
                    <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Detalle de ventas</h2>
    <table>
        <thead>
            <tr>
                <th>Folio</th><th>Fecha</th><th>Almacén</th><th>Usuario</th>
                <th>Pago</th><th>Estado</th><th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sales as $row)
                <tr>
                    <td>{{ $row['folio'] }}</td>
                    <td>{{ $row['sale_date'] }}</td>
                    <td>{{ $row['warehouse'] }}</td>
                    <td>{{ $row['user'] }}</td>
                    <td>{{ $row['payment_method'] }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Cancelaciones y devoluciones</h2>
    <table>
        <thead>
            <tr><th>Tipo</th><th>Folio</th><th>Almacén</th><th>Usuario</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($sales as $row)
                @if ($row['status'] === 'cancelada')
                    <tr>
                        <td>Cancelación</td><td>{{ $row['folio'] }}</td>
                        <td>{{ $row['warehouse'] }}</td><td>{{ $row['user'] }}</td>
                        <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                    </tr>
                @endif
            @endforeach
            @foreach ($returns as $row)
                <tr>
                    <td>Devolución</td><td>{{ $row['folio'] }}</td>
                    <td>{{ $row['warehouse'] }}</td><td>{{ $row['user'] }}</td>
                    <td class="right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir reporte</button>
    </div>
</body>
</html>
