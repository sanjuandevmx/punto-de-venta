<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de pre-orden {{ $order->folio }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; color: #111; margin: 0; padding: 24px; background: #f5f5f5; }
        .ticket { max-width: 320px; margin: 0 auto; padding: 20px; background: #fff; border: 1px solid #d4d4d4; }
        .header { text-align: center; border-bottom: 1px dashed #999; padding-bottom: 10px; margin-bottom: 10px; }
        .header h1 { font-size: 16px; margin: 0 0 4px; }
        .header p { margin: 2px 0; font-size: 11px; }
        .meta { font-size: 11px; margin-bottom: 10px; }
        .meta div { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { text-align: left; padding: 4px 0; border-bottom: 1px dotted #ddd; }
        .right { text-align: right; }
        .totals { margin-top: 10px; border-top: 1px dashed #999; padding-top: 6px; font-size: 11px; }
        .totals div { display: flex; justify-content: space-between; margin: 2px 0; }
        .total { font-weight: bold; font-size: 13px; }
        .warning { margin-top: 12px; text-align: center; font-size: 10px; font-weight: bold; border: 1px dashed #999; padding: 6px; }
        .folio-code { text-align: center; font-size: 14px; letter-spacing: 2px; margin-top: 8px; }
        .actions { max-width: 320px; margin: 16px auto 0; }
        button { font: inherit; padding: 8px 14px; border: 1px solid #111; border-radius: 4px; background: #111; color: #fff; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .ticket { border: 0; max-width: none; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <h1>{{ config('app.name') }}</h1>
            <p>PRE-ORDEN</p>
            <p>Folio: {{ $order->folio }}</p>
        </div>

        <div class="meta">
            <div><span>Fecha</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
            <div><span>Cajero</span><span>{{ $order->user?->name ?? 'Sistema' }}</span></div>
            <div><span>Almacén</span><span>{{ $order->warehouse->name }}</span></div>
        </div>

        <div class="folio-code">{{ $order->folio }}</div>

        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="right">Cant.</th>
                    <th class="right">P. Unit.</th>
                    <th class="right">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name_snapshot }}</td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="right">{{ number_format((float) $item->total, 2) }}</td>
                    </tr>
                    @if ((float) $item->tax_amount > 0)
                        <tr>
                            <td colspan="3" class="right">Impuesto ({{ (float) $item->tax_rate }}%)</td>
                            <td class="right">{{ number_format((float) $item->tax_amount, 2) }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>{{ number_format((float) $order->subtotal, 2) }}</span></div>
            <div><span>Impuestos</span><span>{{ number_format((float) $order->tax, 2) }}</span></div>
            <div class="total"><span>TOTAL</span><span>{{ number_format((float) $order->total, 2) }}</span></div>
        </div>

        <div class="warning">ESTE DOCUMENTO NO ES UN COMPROBANTE DE VENTA. PENDIENTE DE VALIDACIÓN Y PAGO</div>
    </div>

    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir comprobante</button>
    </div>
</body>
</html>
