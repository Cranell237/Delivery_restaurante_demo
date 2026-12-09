{{-- Comprobante de venta (caso práctico U3 T4). Vista para dompdf: CSS en línea,
     sin Tailwind ni JS; DejaVu Sans para tildes y ñ. Colores del tema de la app. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ __('Comprobante :code', ['code' => $order->code]) }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1c1917; }
        h1 { font-size: 16px; margin: 0; color: #c2410c; }
        .muted { color: #57534e; }
        .small { font-size: 8.5px; }
        .header { border-bottom: 2px solid #c2410c; padding-bottom: 8px; margin-bottom: 10px; }
        .header td { vertical-align: top; }
        .code { font-size: 13px; font-weight: bold; text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 2px 0; }
        .items { margin-top: 10px; }
        .items th { text-align: left; background: #e7e5e4; padding: 5px 4px; font-size: 9px; }
        .items td { padding: 5px 4px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
        .num, .items th.num { text-align: right; white-space: nowrap; }
        .totals { margin-top: 8px; width: 55%; margin-left: 45%; }
        .totals td { padding: 2px 4px; }
        .grand td { border-top: 1.5px solid #1c1917; font-size: 12px; font-weight: bold; padding-top: 5px; }
        .footer { margin-top: 18px; text-align: center; }
        .stamp { display: inline-block; border: 1.5px solid #15803d; color: #15803d; padding: 3px 10px; font-weight: bold; border-radius: 4px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ $tenant->name }}</h1>
                @if ($tenant->address)<div class="muted">{{ $tenant->address }}</div>@endif
                @if ($tenant->phone)<div class="muted">{{ __('Tel.') }} {{ $tenant->phone }}</div>@endif
            </td>
            <td class="code">
                {{ __('COMPROBANTE DE VENTA') }}<br>
                <span style="color:#c2410c">{{ $order->code }}</span>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td style="width:50%"><strong>{{ __('Cliente:') }}</strong> {{ $order->customer_name }}</td>
            <td><strong>{{ __('Fecha del pedido:') }}</strong> {{ $order->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('Teléfono:') }}</strong> {{ $order->customer_phone }}</td>
            <td><strong>{{ __('Entregado:') }}</strong> {{ $order->delivered_at?->format('d/m/Y H:i') ?? '—' }}</td>
        </tr>
        <tr>
            <td colspan="2">
                <strong>{{ __('Tipo:') }}</strong> {{ $order->type->label() }}
                @if ($order->isDelivery())
                    · {{ $order->delivery_address }}@if ($order->deliveryZone) ({{ $order->deliveryZone->name }})@endif
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:8%">{{ __('Cant.') }}</th>
                <th>{{ __('Producto') }}</th>
                <th class="num" style="width:18%">{{ __('P. unit.') }}</th>
                <th class="num" style="width:18%">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->quantity }}</td>
                    <td>
                        {{ $item->product_name }}
                        @foreach ($item->options as $option)
                            <div class="muted small">+ {{ $option->name }}@if ((float) $option->price > 0) ({{ $tenant->money($option->price) }})@endif</div>
                        @endforeach
                        @if ($item->notes)<div class="muted small"><em>“{{ $item->notes }}”</em></div>@endif
                    </td>
                    <td class="num">{{ $tenant->money($item->unit_price) }}</td>
                    <td class="num">{{ $tenant->money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">{{ __('Subtotal') }}</td><td class="num">{{ $tenant->money($order->subtotal) }}</td></tr>
        <tr><td class="muted">{{ __('Envío') }}</td><td class="num">{{ $tenant->money($order->delivery_fee) }}</td></tr>
        @if ((float) $order->discount > 0)
            <tr><td class="muted">{{ __('Descuento') }}</td><td class="num">−{{ $tenant->money($order->discount) }}</td></tr>
        @endif
        <tr class="grand"><td>{{ __('Total') }}</td><td class="num">{{ $tenant->money($order->total) }}</td></tr>
    </table>

    <table class="info" style="margin-top:10px">
        <tr>
            <td>
                <strong>{{ __('Pago:') }}</strong> {{ $order->payment->method->label() }}
                @if ($order->payment->card_last4) · •••• {{ $order->payment->card_last4 }}@endif
                @if ($order->payment->cash_tendered)
                    · {{ __('recibido :amount, vuelto :change', ['amount' => $tenant->money($order->payment->cash_tendered), 'change' => $tenant->money($order->payment->change())]) }}
                @endif
            </td>
            <td class="num"><span class="stamp">{{ mb_strtoupper($order->payment->status->label()) }}</span></td>
        </tr>
    </table>

    <div class="footer muted small">
        {{ __('¡Gracias por pedir en :tenant!', ['tenant' => $tenant->name]) }}<br>
        {{ __('Documento sin validez tributaria. Emitido el :date.', ['date' => now()->format('d/m/Y H:i')]) }}
    </div>
</body>
</html>
