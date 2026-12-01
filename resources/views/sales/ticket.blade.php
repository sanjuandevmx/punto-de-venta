<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de venta {{ $sale->folio }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            color: #111;
            margin: 0;
            padding: 24px;
            background: #f5f5f5;
        }
        .ticket {
            max-width: 420px;
            margin: 0 auto;
            padding: 24px;
            background: #fff;
            border: 1px solid #d4d4d4;
        }
        .header { text-align: center; border-bottom: 1px dashed #999; padding-bottom: 12px; margin-bottom: 12px; }
        .header h1 { font-size: 18px; margin: 0 0 4px; letter-spacing: 1px; }
        .header p { margin: 2px 0; font-size: 12px; }
        .meta { font-size: 12px; margin-bottom: 12px; }
        .meta div { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 3px; }
        .meta span:first-child { color: #666; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { text-align: left; padding: 4px 0; border-bottom: 1px dotted #ddd; }
        th { border-bottom: 1px dashed #999; }
        .right { text-align: right; }
        .totals { margin-top: 12px; border-top: 1px dashed #999; padding-top: 8px; font-size: 12px; }
        .totals div { display: flex; justify-content: space-between; margin: 3px 0; }
        .total { font-weight: bold; font-size: 14px; margin-top: 6px; border-top: 1px dashed #999; padding-top: 6px; }
        .notes { margin-top: 12px; font-size: 11px; color: #555; }
        .actions { max-width: 420px; margin: 16px auto 0; display: flex; gap: 8px; }
        button, a {
            font: inherit;
            padding: 8px 14px;
            border: 1px solid #111;
            border-radius: 4px;
            background: #111;
            color: #fff;
            cursor: pointer;
            text-decoration: none;
        }
        a { background: #fff; color: #111; }
        @media print {
            body { background: #fff; padding: 0; }
            .ticket { border: 0; max-width: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <h1>{{ config('app.name') }}</h1>
            <p>TICKET DE VENTA</p>
            <p>Folio: {{ $sale->folio }}</p>
            @if ($sale->pre_order_id)
                <p>Pre-orden: {{ $sale->preOrder?->folio }}</p>
            @endif
        </div>

        <div class="meta">
            <div><span>Fecha</span><span>{{ $sale->sale_date->format('d/m/Y') }}</span></div>
            <div><span>Almacén</span><span>{{ strtoupper($sale->warehouse->name) }}</span></div>
            <div><span>Método de pago</span><span>{{ $paymentMethods[$sale->payment_method] ?? $sale->payment_method }}</span></div>
            <div><span>Cajero</span><span>{{ $sale->user?->name ?? 'Sistema' }}</span></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="right">Cant.</th>
                    <th class="right">Precio</th>
                    <th class="right">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="right">{{ number_format((float) $item->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>{{ number_format((float) $sale->subtotal, 2) }}</span></div>
            <div><span>Impuestos</span><span>{{ number_format((float) $sale->taxes, 2) }}</span></div>
            <div><span>Descuento ({{ (float) $sale->discount_percent }}%)</span><span>-{{ number_format((float) $sale->discount_amount, 2) }}</span></div>
            <div class="total"><span>TOTAL</span><span>{{ number_format((float) $sale->total, 2) }}</span></div>
        </div>

        @if ($sale->notes)
            <div class="notes"><strong>Observaciones:</strong> {{ $sale->notes }}</div>
        @endif
    </div>

    <div class="actions no-print">
        <button type="button" onclick="window.print()">Imprimir ticket</button>
        <a href="{{ route('sales.index') }}">Volver a ventas</a>
    </div>
</body>
</html>
