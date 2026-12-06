@php
    use App\Enums\OrderStatus;
    use App\Enums\PaymentMethod;

    $tenant = $currentTenant;
    $list = $tab === 'done' ? $done : $pending;
@endphp
<main wire:poll.{{ $pollSeconds }}s class="w-full max-w-xl mx-auto px-md py-lg flex flex-col gap-md">
    <header>
        <h1 class="font-headline text-headline-sm text-on-surface">{{ __('Hola, :name', ['name' => str(auth()->user()->name)->before(' ')]) }}</h1>
        <p class="font-body text-body-md text-on-surface-variant">{{ __('Repartidor de :tenant', ['tenant' => $tenant->name]) }}</p>
    </header>

    <nav class="grid grid-cols-2 p-xs rounded-lg bg-surface-container-low" role="tablist">
        @foreach (['pending' => __('Por entregar (:n)', ['n' => $pending->count()]), 'done' => __('Completadas hoy (:n)', ['n' => $done->count()])] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" @class([
                'min-h-[44px] rounded-md font-label text-label-lg',
                'bg-surface-container-lowest text-on-surface shadow-sm' => $tab === $key,
                'text-on-surface-variant' => $tab !== $key,
            ])>{{ $label }}</button>
        @endforeach
    </nav>

    @if ($error)
        <x-alert type="danger">{{ $error }}</x-alert>
    @endif

    @forelse ($list as $order)
        @php $payment = $order->payment; @endphp
        <article wire:key="delivery-{{ $order->id }}" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md flex flex-col gap-sm shadow-sm">
            <div class="flex items-center justify-between gap-sm">
                <span class="font-title text-title-md text-on-surface tabular-nums">{{ $order->code }}</span>
                <span class="px-sm py-xs rounded-full font-label text-label-sm {{ $order->status->color() }}">{{ $order->status->label() }}</span>
            </div>
            <p class="font-label text-label-lg text-on-surface">{{ $order->customer_name }} · <span class="text-on-surface-variant">{{ $order->deliveryZone?->name }}</span></p>
            <p class="flex items-start gap-xs font-body text-body-md text-on-surface">
                <x-icon name="location_on" class="text-[18px] text-brand-orange mt-0.5" />
                <span>{{ $order->delivery_address }}</span>
            </p>

            @if ($tab === 'pending')
                <div class="grid grid-cols-2 gap-sm">
                    <a href="tel:{{ $order->customer_phone }}" class="min-h-[44px] inline-flex items-center justify-center gap-xs rounded-md border border-outline font-label text-label-lg text-on-surface hover:bg-surface-container-low">
                        <x-icon name="call" class="text-[18px]" />{{ __('Llamar') }}
                    </a>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($order->delivery_address) }}" target="_blank" rel="noopener" class="min-h-[44px] inline-flex items-center justify-center gap-xs rounded-md border border-outline font-label text-label-lg text-on-surface hover:bg-surface-container-low">
                        <x-icon name="map" class="text-[18px]" />{{ __('Abrir en mapa') }}
                    </a>
                </div>

                {{-- RF-REP-04: cuánto cobrar --}}
                @if ($payment?->method === PaymentMethod::Cash)
                    <div class="p-sm rounded-md bg-warning-tint text-on-warning-tint">
                        <p class="font-title text-label-lg">{{ __('COBRAR :total EN EFECTIVO', ['total' => $tenant->money($order->total)]) }}</p>
                        @if ($payment->cash_tendered)
                            <p class="font-body text-body-sm">{{ __('Paga con :amount · llevar vuelto :change', ['amount' => $tenant->money($payment->cash_tendered), 'change' => $tenant->money($payment->change())]) }}</p>
                        @endif
                    </div>
                @else
                    <div class="p-sm rounded-md bg-success-tint text-on-success-tint font-title text-label-lg">{{ __('PAGADO CON TARJETA') }}</div>
                @endif

                @if ($order->status === OrderStatus::Ready)
                    <x-primary-button type="button" wire:click="dispatchOrder({{ $order->id }})" wire:loading.attr="disabled" class="w-full justify-center min-h-[48px]">
                        <x-icon name="two_wheeler" class="text-[20px]" />{{ __('Salir a entregar') }}
                    </x-primary-button>
                @elseif ($order->status === OrderStatus::OnTheWay)
                    <x-primary-button type="button" wire:click="deliver({{ $order->id }})" wire:loading.attr="disabled" class="w-full justify-center min-h-[48px]">
                        <x-icon name="check_circle" class="text-[20px]" />{{ __('Marcar entregado') }}
                    </x-primary-button>
                    <button type="button" wire:click="askFail({{ $order->id }})" class="w-full min-h-[44px] rounded-md border border-danger text-danger font-label text-label-lg hover:bg-danger-tint">{{ __('No se pudo entregar') }}</button>
                @else
                    <p class="font-body text-body-sm text-on-surface-variant text-center">{{ __('El restaurante lo está preparando. Te avisamos cuando esté listo.') }}</p>
                @endif
            @else
                <p class="font-body text-body-sm text-on-surface-variant">
                    {{ ($order->delivered_at ?? $order->cancelled_at)?->format('H:i') }} · {{ $tenant->money($order->total) }}
                    @if ($order->cancel_reason) · {{ $order->cancel_reason }} @endif
                </p>
            @endif
        </article>
    @empty
        <div class="py-xl text-center flex flex-col items-center gap-sm text-on-surface-variant">
            <x-icon name="two_wheeler" class="text-[40px]" />
            <p class="font-body text-body-md">{{ $tab === 'done' ? __('Todavía no completaste entregas hoy.') : __('No tienes pedidos asignados por ahora.') }}</p>
        </div>
    @endforelse

    {{-- HU-06: motivo obligatorio --}}
    @if ($failingOrder)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center" wire:key="fail-{{ $failingOrder->id }}">
            <div class="absolute inset-0 bg-on-surface/50" wire:click="cancelFail" aria-hidden="true"></div>
            <section role="dialog" aria-modal="true" aria-labelledby="fail-title" class="relative w-full sm:max-w-md bg-surface-container-lowest rounded-t-lg sm:rounded-lg p-lg flex flex-col gap-md">
                <h2 id="fail-title" class="font-headline text-title-lg text-on-surface">{{ __('No se pudo entregar :code', ['code' => $failingOrder->code]) }}</h2>
                <div class="flex flex-wrap gap-xs">
                    @foreach ([__('Nadie en el domicilio'), __('Dirección incorrecta'), __('El cliente rechazó el pedido')] as $quick)
                        <button type="button" wire:click="$set('reason', @js($quick))" class="px-sm py-xs rounded-full border border-outline-variant font-label text-label-sm hover:bg-surface-container-low">{{ $quick }}</button>
                    @endforeach
                </div>
                <label class="flex flex-col gap-xs">
                    <span class="font-label text-label-lg">{{ __('Motivo') }}</span>
                    <textarea wire:model="reason" rows="2" maxlength="255" @if ($errors->has('reason')) aria-invalid="true" @endif
                              class="w-full px-md py-sm rounded-md border bg-surface-container-lowest text-body-md focus:ring-2 focus:outline-none {{ $errors->has('reason') ? 'border-danger focus:ring-danger/20' : 'border-outline focus:border-brand-orange focus:ring-brand-orange/20' }}"></textarea>
                    <x-input-error :messages="$errors->get('reason')" />
                </label>
                <div class="flex justify-end gap-sm">
                    <x-secondary-button wire:click="cancelFail">{{ __('Volver') }}</x-secondary-button>
                    <x-danger-button type="button" wire:click="confirmFail">{{ __('Confirmar') }}</x-danger-button>
                </div>
            </section>
        </div>
    @endif
</main>
