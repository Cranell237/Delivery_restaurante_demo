@php
    use App\Enums\OrderStatus;

    $tenant = $currentTenant;
    $status = $order->status;
    $isFinal = $status->isFinal();
    $failed = in_array($status, [OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Failed], true);
    $message = match ($status) {
        OrderStatus::Pending => __('Esperando que :tenant confirme tu pedido.', ['tenant' => $tenant->name]),
        OrderStatus::Accepted => __(':tenant aceptó tu pedido.', ['tenant' => $tenant->name]),
        OrderStatus::Preparing => __(':tenant está preparando tu pedido.', ['tenant' => $tenant->name]),
        OrderStatus::Ready => $order->isDelivery() ? __('Tu pedido está listo y pronto sale a entregarse.') : __('Tu pedido está listo: ya puedes retirarlo.'),
        OrderStatus::OnTheWay => __('Tu pedido va en camino.'),
        OrderStatus::Delivered => __('¡Pedido entregado! Buen provecho.'),
        OrderStatus::Rejected => __('El restaurante no pudo aceptar tu pedido.'),
        OrderStatus::Cancelled => __('El pedido fue cancelado.'),
        OrderStatus::Failed => __('No se pudo entregar el pedido.'),
    };
@endphp
<main @if (! $isFinal) wire:poll.{{ $pollSeconds }}s @endif class="flex-1 max-w-xl w-full mx-auto px-md py-lg flex flex-col gap-lg">
    <a href="{{ route('orders.mine') }}" class="inline-flex items-center gap-xs font-label text-label-lg text-on-surface-variant hover:text-primary self-start">
        <x-icon name="arrow_back" class="text-[18px]" />{{ __('Mis pedidos') }}
    </a>

    @if ($status === OrderStatus::Pending)
        <section class="rounded-lg bg-success-tint border border-success/30 p-md flex items-center gap-md text-on-success-tint">
            <x-icon name="check_circle" class="text-[28px] shrink-0" />
            <div>
                <h1 class="font-headline text-title-lg">{{ __('¡Pedido recibido!') }}</h1>
                <p class="font-body text-body-md tabular-nums">{{ __('Código de pedido:') }} <strong>{{ $order->code }}</strong></p>
            </div>
        </section>
    @else
        <h1 class="font-headline text-title-lg text-on-surface tabular-nums">{{ __('Pedido :code', ['code' => $order->code]) }}</h1>
    @endif

    @if ($error)
        <x-alert type="danger">{{ $error }}</x-alert>
    @endif

    {{-- Estado actual + línea de tiempo (RF-CLI-01) --}}
    <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md shadow-sm flex flex-col gap-md">
        <div class="flex items-center justify-between gap-sm">
            <span class="inline-flex items-center px-md py-xs rounded-full font-label text-label-lg {{ $status->color() }}">{{ $status->label() }}</span>
            @unless ($isFinal)
                <span class="font-body text-label-sm text-on-surface-variant">{{ __('Se actualiza automáticamente') }}</span>
            @endunless
        </div>
        <div>
            @if (! $isFinal && $order->estimated_at)
                <p class="font-headline text-headline-md text-on-surface tabular-nums">
                    {{ $order->isDelivery() ? __('Llega aprox. a las :time', ['time' => $order->estimated_at->format('H:i')]) : __('Listo aprox. a las :time', ['time' => $order->estimated_at->format('H:i')]) }}
                </p>
            @endif
            <p class="font-body text-body-md text-on-surface-variant mt-xs">{{ $message }}</p>
            @if ($failed && $order->cancel_reason)
                <p class="font-body text-body-md text-on-surface mt-xs">{{ __('Motivo: :r', ['r' => $order->cancel_reason]) }}</p>
            @endif
        </div>

        <ol class="pt-md border-t border-outline-variant flex flex-col gap-md" aria-label="{{ __('Línea de tiempo del pedido') }}">
            @foreach ($steps as $step)
                @php
                    $time = $reachedAt->get($step->value);
                    $done = $time && $step !== $status;
                    $current = $step === $status;
                @endphp
                @continue($failed && ! $time)
                <li class="flex items-center justify-between gap-sm" @if ($current) aria-current="step" @endif>
                    <div class="flex items-center gap-sm">
                        @if ($done || ($current && $status === OrderStatus::Delivered))
                            <span class="w-6 h-6 rounded-full bg-success-tint text-on-success-tint flex items-center justify-center shrink-0"><x-icon name="check" class="text-[14px]" /></span>
                            <span class="font-label text-label-lg text-on-surface">{{ $step->label() }}</span>
                        @elseif ($current)
                            <span class="w-6 h-6 rounded-full bg-primary-tint border-2 border-brand-orange flex items-center justify-center shrink-0"><span class="w-2.5 h-2.5 rounded-full bg-brand-orange"></span></span>
                            <span class="font-title text-label-lg text-primary">{{ $step->label() }}</span>
                        @else
                            <span class="w-6 h-6 rounded-full bg-surface-container-low border border-outline-variant shrink-0"></span>
                            <span class="font-body text-body-md text-on-surface-variant">{{ $step->label() }}</span>
                        @endif
                    </div>
                    <span @class(['font-label text-label-sm tabular-nums', 'text-primary' => $current && ! $isFinal, 'text-on-surface-variant' => ! $current || $isFinal])>{{ $time?->format('H:i') ?? '—' }}</span>
                </li>
            @endforeach

            @if ($failed)
                <li class="flex items-center justify-between gap-sm" aria-current="step">
                    <div class="flex items-center gap-sm">
                        <span class="w-6 h-6 rounded-full bg-danger-tint text-danger flex items-center justify-center shrink-0"><x-icon name="close" class="text-[14px]" /></span>
                        <span class="font-title text-label-lg text-danger">{{ $status->label() }}</span>
                    </div>
                    <span class="font-label text-label-sm text-on-surface-variant tabular-nums">{{ $reachedAt->get($status->value)?->format('H:i') ?? '—' }}</span>
                </li>
            @endif
        </ol>
    </section>

    {{-- Datos de entrega y pago --}}
    <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md shadow-sm flex flex-col gap-sm">
        <h2 class="font-title text-title-md text-on-surface">{{ $order->isDelivery() ? __('Datos de entrega') : __('Retiro en local') }}</h2>
        <div class="flex flex-col gap-xs font-body text-body-md">
            @if ($order->isDelivery())
                <p class="text-on-surface"><strong>{{ __('Dirección:') }}</strong> {{ $order->delivery_address }}</p>
                <p class="text-on-surface-variant"><strong>{{ __('Zona:') }}</strong> {{ $order->deliveryZone?->name }}</p>
            @else
                <p class="text-on-surface">{{ $tenant->address ?: $tenant->name }}</p>
            @endif
            <p class="text-on-surface-variant tabular-nums">
                <strong>{{ __('Pago:') }}</strong> {{ $order->payment->method->label() }}
                @if ($order->payment->card_last4)
                    · •••• {{ $order->payment->card_last4 }}
                @elseif ($order->payment->cash_tendered)
                    · {{ __('pagas con :amount (vuelto :change)', ['amount' => $tenant->money($order->payment->cash_tendered), 'change' => $tenant->money($order->payment->change())]) }}
                @endif
                · <x-badge :tone="$order->payment->status->tone()">{{ $order->payment->status->label() }}</x-badge>
            </p>
        </div>
    </section>

    {{-- Detalle --}}
    <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md shadow-sm flex flex-col gap-sm">
        <h2 class="font-title text-title-md text-on-surface">{{ __('Detalle del pedido') }}</h2>
        <ul class="divide-y divide-outline-variant">
            @foreach ($order->items as $item)
                <li class="py-sm flex justify-between gap-sm">
                    <div>
                        <p class="font-title text-label-lg text-on-surface">{{ $item->quantity }}× {{ $item->product_name }}</p>
                        @if ($item->options->isNotEmpty())<p class="font-body text-label-sm text-on-surface-variant">{{ $item->options->pluck('name')->implode(' · ') }}</p>@endif
                        @if ($item->notes)<p class="font-body text-label-sm text-on-surface-variant italic">“{{ $item->notes }}”</p>@endif
                    </div>
                    <span class="font-title text-label-lg text-on-surface tabular-nums shrink-0">{{ $tenant->money($item->line_total) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="pt-sm border-t border-outline-variant flex flex-col gap-xs">
            <div class="flex justify-between font-body text-body-md text-on-surface-variant"><span>{{ __('Subtotal') }}</span><span class="tabular-nums">{{ $tenant->money($order->subtotal) }}</span></div>
            <div class="flex justify-between font-body text-body-md text-on-surface-variant"><span>{{ __('Envío') }}</span><span class="tabular-nums">{{ $tenant->money($order->delivery_fee) }}</span></div>
            <div class="flex justify-between pt-xs border-t border-outline-variant font-title text-title-md text-on-surface"><span>{{ __('Total') }}</span><span class="tabular-nums">{{ $tenant->money($order->total) }}</span></div>
        </div>
    </section>

    {{-- Comprobante PDF (caso práctico U3 T4) --}}
    @if ($status === OrderStatus::Delivered)
        <a href="{{ route('orders.receipt', $order) }}" class="w-full min-h-[40px] px-md py-sm rounded-md border border-primary text-primary font-label text-label-lg hover:bg-primary/5 inline-flex items-center justify-center gap-xs">
            <x-icon name="download" class="text-[20px]" />
            {{ __('Descargar comprobante (PDF)') }}
        </a>
    @endif

    {{-- Cancelar (RF-CLI-03, RN-12) --}}
    @if ($order->customer_id === auth()->id() && ! $isFinal)
        <div class="flex flex-col gap-xs text-center">
            @if ($canCancel)
                @if ($confirmingCancel)
                    <p class="font-body text-body-md text-on-surface">{{ __('¿Seguro que quieres cancelar el pedido :code?', ['code' => $order->code]) }}</p>
                    <div class="grid grid-cols-2 gap-sm">
                        <x-secondary-button wire:click="$set('confirmingCancel', false)" class="justify-center">{{ __('No, volver') }}</x-secondary-button>
                        <x-danger-button type="button" wire:click="cancel" wire:loading.attr="disabled" class="justify-center">{{ __('Sí, cancelar') }}</x-danger-button>
                    </div>
                @else
                    <button type="button" wire:click="$set('confirmingCancel', true)" class="w-full min-h-[40px] px-md py-sm rounded-md border border-danger text-danger font-label text-label-lg hover:bg-danger-tint">{{ __('Cancelar pedido') }}</button>
                @endif
            @else
                <button type="button" disabled class="w-full min-h-[40px] px-md py-sm rounded-md bg-surface-container text-on-surface-variant font-label text-label-lg cursor-not-allowed">{{ __('Cancelar pedido') }}</button>
                <p class="font-body text-label-sm text-on-surface-variant">{{ __('Solo puedes cancelar mientras está pendiente') }}</p>
            @endif
        </div>
    @endif

    <a href="{{ route('home') }}" class="self-center font-label text-label-lg text-primary hover:underline">{{ __('Volver al menú') }}</a>
</main>
