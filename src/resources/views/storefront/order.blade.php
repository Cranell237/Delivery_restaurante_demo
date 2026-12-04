{{-- Confirmación del pedido — Stitch 07 (RF-CHK-08). El seguimiento en vivo llega en la Fase 9. --}}
@php $tenant = $currentTenant; @endphp
<x-layouts.store :title="__('Pedido :code', ['code' => $order->code])" :back="true">
    <main class="flex-1 max-w-3xl w-full mx-auto px-md lg:px-lg py-xl flex flex-col gap-lg">
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col items-center text-center gap-sm">
            <span class="w-14 h-14 rounded-full bg-success-tint text-success flex items-center justify-center"><x-icon name="check_circle" class="text-[32px]" /></span>
            <h1 class="font-headline text-headline-md text-on-surface">{{ __('¡Pedido recibido!') }}</h1>
            <p class="font-body text-body-lg text-on-surface-variant">{{ __('Tu código de pedido es') }}</p>
            <p class="font-headline text-headline-lg text-primary tracking-wide tabular-nums">{{ $order->code }}</p>
            <span class="inline-flex items-center px-md py-xs rounded-full font-label text-label-sm {{ $order->status->color() }}">{{ $order->status->label() }}</span>
            <p class="font-body text-body-md text-on-surface-variant">
                {{ $order->isDelivery()
                    ? __('Llegada estimada: :time', ['time' => $order->estimated_at?->format('H:i')])
                    : __('Listo para retirar aprox. a las :time', ['time' => $order->estimated_at?->format('H:i')]) }}
            </p>
        </section>

        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md">
            <h2 class="font-title text-title-md text-on-surface">{{ __('Detalle') }}</h2>
            <ul class="flex flex-col gap-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-sm">
                        <div>
                            <p class="font-label text-label-lg text-on-surface">{{ $item->quantity }}× {{ $item->product_name }}</p>
                            @if ($item->options->isNotEmpty())<p class="font-body text-label-sm text-on-surface-variant">{{ $item->options->pluck('name')->implode(', ') }}</p>@endif
                            @if ($item->notes)<p class="font-body text-label-sm text-on-surface-variant italic">“{{ $item->notes }}”</p>@endif
                        </div>
                        <span class="font-label text-label-lg tabular-nums">{{ $tenant->money($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="pt-md border-t border-outline-variant flex flex-col gap-xs font-body text-body-md">
                <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Subtotal') }}</dt><dd class="tabular-nums">{{ $tenant->money($order->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Envío') }}</dt><dd class="tabular-nums">{{ $tenant->money($order->delivery_fee) }}</dd></div>
                <div class="flex justify-between font-title text-title-md"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ $tenant->money($order->total) }}</dd></div>
            </dl>
        </section>

        <section class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-xs">
                <h2 class="font-title text-title-md text-on-surface">{{ $order->type->label() }}</h2>
                <p class="font-body text-body-md text-on-surface-variant">{{ $order->isDelivery() ? $order->delivery_address : ($tenant->address ?: $tenant->name) }}</p>
                @if ($order->deliveryZone)<p class="font-body text-body-sm text-on-surface-variant">{{ __('Zona :zone', ['zone' => $order->deliveryZone->name]) }}</p>@endif
            </div>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-xs">
                <div class="flex items-center justify-between gap-sm">
                    <h2 class="font-title text-title-md text-on-surface">{{ $order->payment->method->label() }}</h2>
                    <x-badge :tone="$order->payment->status->tone()">{{ $order->payment->status->label() }}</x-badge>
                </div>
                @if ($order->payment->card_last4)
                    <p class="font-body text-body-md text-on-surface-variant tabular-nums">•••• {{ $order->payment->card_last4 }} · {{ $order->payment->reference }}</p>
                @elseif ($order->payment->cash_tendered)
                    <p class="font-body text-body-md text-on-surface-variant">{{ __('Pagas con :amount · vuelto :change', ['amount' => $tenant->money($order->payment->cash_tendered), 'change' => $tenant->money($order->payment->change())]) }}</p>
                @else
                    <p class="font-body text-body-md text-on-surface-variant">{{ __('Pagas al recibir') }}</p>
                @endif
            </div>
        </section>

        <a href="{{ route('home') }}" class="self-center font-label text-label-lg text-primary hover:underline">{{ __('Volver al menú') }}</a>
    </main>
</x-layouts.store>
