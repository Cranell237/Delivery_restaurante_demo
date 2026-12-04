@php
    $input = 'w-full min-h-[40px] px-md py-sm rounded-md border border-outline bg-surface-container-lowest text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none';
    $option = 'flex items-start gap-sm p-md rounded-md border cursor-pointer transition-colors';
    $on = 'border-primary bg-primary-tint/40 ring-1 ring-primary';
    $off = 'border-outline-variant hover:bg-surface-container-low';
    $isDelivery = $type === 'delivery';
@endphp
<main class="flex-1 max-w-7xl w-full mx-auto px-md lg:px-lg py-lg grid grid-cols-1 lg:grid-cols-12 gap-xl items-start">
    <div class="lg:col-span-7 flex flex-col gap-lg">
        <h1 class="font-headline text-headline-md text-on-surface">{{ __('Finalizar pedido') }}</h1>

        @error('order')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @unless ($canOrder)
            <x-alert type="warning">{{ __('El restaurante no está recibiendo pedidos') }} ({{ $tenant->availabilityLabel() }})</x-alert>
        @endunless

        {{-- 1. Tipo de pedido (RF-CHK-02, RN-05) --}}
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md">
            <h2 class="font-title text-title-md text-on-surface">{{ __('1. ¿Cómo quieres recibir tu pedido?') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm">
                @if ($tenant->accepts_delivery)
                    <label class="{{ $option }} {{ $isDelivery ? $on : $off }}">
                        <input type="radio" wire:model.live="type" value="delivery" class="mt-1 text-primary focus:ring-brand-orange">
                        <span><span class="block font-label text-label-lg text-on-surface">{{ __('Entrega a domicilio') }}</span><span class="block font-body text-body-sm text-on-surface-variant">{{ __('Recíbelo en tu dirección') }}</span></span>
                    </label>
                @endif
                @if ($tenant->accepts_pickup)
                    <label class="{{ $option }} {{ ! $isDelivery ? $on : $off }}">
                        <input type="radio" wire:model.live="type" value="pickup" class="mt-1 text-primary focus:ring-brand-orange">
                        <span><span class="block font-label text-label-lg text-on-surface">{{ __('Retiro en local') }}</span><span class="block font-body text-body-sm text-on-surface-variant">{{ $tenant->address ?: __('Pasa a buscarlo') }}</span></span>
                    </label>
                @endif
            </div>
        </section>

        {{-- 2. Dirección (RF-CHK-03, RN-06) --}}
        @if ($isDelivery)
            <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md">
                <div class="flex items-center justify-between gap-sm">
                    <h2 class="font-title text-title-md text-on-surface">{{ __('2. Dirección de entrega') }}</h2>
                    @unless ($addingAddress)
                        <button type="button" wire:click="$set('addingAddress', true)" class="font-label text-label-lg text-primary hover:underline">{{ __('+ Agregar nueva dirección') }}</button>
                    @endunless
                </div>

                @foreach ($addresses as $a)
                    <label wire:key="address-{{ $a->id }}" class="{{ $option }} {{ $addressId === $a->id ? $on : $off }}">
                        <input type="radio" wire:model.live="addressId" value="{{ $a->id }}" class="mt-1 text-primary focus:ring-brand-orange">
                        <span class="flex-1">
                            <span class="flex flex-wrap items-center justify-between gap-x-sm">
                                <span class="font-label text-label-lg text-on-surface">{{ $a->label }}</span>
                                <span class="font-label text-label-sm text-on-surface-variant tabular-nums">
                                    {{ $a->deliveryZone->name }} · {{ __('Envío :fee', ['fee' => $tenant->money($a->deliveryZone->fee)]) }} · {{ $a->deliveryZone->eta_minutes }} min
                                </span>
                            </span>
                            <span class="block font-body text-body-sm text-on-surface-variant">{{ $a->fullAddress() }}</span>
                            @unless ($a->deliveryZone->is_active)
                                <span class="block font-label text-label-sm text-danger">{{ __('Por ahora no hacemos entregas en esta zona') }}</span>
                            @endunless
                        </span>
                    </label>
                @endforeach

                @if ($addingAddress)
                    <div class="p-md rounded-md border border-dashed border-outline flex flex-col gap-sm">
                        <p class="font-label text-label-lg text-on-surface">{{ __('Nueva dirección') }}</p>
                        <div class="grid grid-cols-1 sm:grid-cols-[2fr_1fr] gap-sm">
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Calle') }}</span><input wire:model="newAddress.street" placeholder="{{ __('Ej.: Av. Los Shyris') }}" class="{{ $input }}">@error('newAddress.street')<span class="text-danger text-label-sm">{{ $message }}</span>@enderror</label>
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Número') }}</span><input wire:model="newAddress.number" placeholder="N34-120" class="{{ $input }}"></label>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-sm">
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Referencia') }}</span><input wire:model="newAddress.reference" placeholder="{{ __('Edificio blanco, piso 3') }}" class="{{ $input }}"></label>
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Zona') }}</span>
                                <x-select wire:model="newAddress.delivery_zone_id" :has-error="$errors->has('newAddress.delivery_zone_id')">
                                    <option value="">{{ __('Elige tu zona') }}</option>
                                    @foreach ($zones as $zone)
                                        <option value="{{ $zone->id }}">{{ $zone->name }} ({{ $tenant->money($zone->fee) }})</option>
                                    @endforeach
                                </x-select>
                                @error('newAddress.delivery_zone_id')<span class="text-danger text-label-sm">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Nombre para reconocerla') }}</span><input wire:model="newAddress.label" placeholder="{{ __('Casa, Oficina…') }}" class="{{ $input }}">@error('newAddress.label')<span class="text-danger text-label-sm">{{ $message }}</span>@enderror</label>
                        <div class="flex items-center gap-sm">
                            <x-secondary-button wire:click="saveAddress">{{ __('Guardar dirección') }}</x-secondary-button>
                            @if ($addresses->isNotEmpty())
                                <button type="button" wire:click="$set('addingAddress', false)" class="font-label text-label-lg text-on-surface-variant hover:text-on-surface">{{ __('Cancelar') }}</button>
                            @endif
                        </div>
                    </div>
                @endif
            </section>
        @endif

        {{-- 3. Pago (RF-CHK-04, RN-08, RN-31) --}}
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md">
            <h2 class="font-title text-title-md text-on-surface">{{ $isDelivery ? __('3. Método de pago') : __('2. Método de pago') }}</h2>
            <div class="flex flex-col gap-sm">
                @if ($tenant->accepts_cash)
                    <div class="{{ $option }} flex-col {{ $paymentMethod === 'cash' ? $on : $off }}">
                        <label class="flex items-center gap-sm cursor-pointer w-full">
                            <input type="radio" wire:model.live="paymentMethod" value="cash" class="text-primary focus:ring-brand-orange">
                            <span class="font-label text-label-lg text-on-surface">{{ __('Efectivo') }}</span>
                        </label>
                        @if ($paymentMethod === 'cash')
                            <div class="pl-lg flex flex-col sm:flex-row sm:items-end gap-sm w-full">
                                <label class="flex flex-col gap-xs sm:w-48"><span class="font-label text-label-sm">{{ __('¿Con cuánto pagas? (opcional)') }}</span>
                                    <input wire:model.live.debounce.400ms="cashTendered" type="number" step="0.01" min="0" placeholder="{{ $totals->total }}" class="{{ $input }} tabular-nums">
                                </label>
                                @if ($change !== null)
                                    <p class="font-label text-label-lg text-success pb-sm">{{ __('Vuelto: :amount', ['amount' => $tenant->money($change)]) }}</p>
                                @endif
                            </div>
                            @error('cashTendered')<span class="pl-lg text-danger text-label-sm">{{ $message }}</span>@enderror
                        @endif
                    </div>
                @endif
                @if ($tenant->accepts_card)
                    <div class="{{ $option }} flex-col {{ $paymentMethod === 'card' ? $on : $off }}">
                        <label class="flex items-center gap-sm cursor-pointer w-full">
                            <input type="radio" wire:model.live="paymentMethod" value="card" class="text-primary focus:ring-brand-orange">
                            <span class="font-label text-label-lg text-on-surface">{{ __('Tarjeta (simulada)') }}</span>
                        </label>
                        @if ($paymentMethod === 'card')
                            <label class="pl-lg flex flex-col gap-xs w-full sm:w-80">
                                <span class="font-label text-label-sm">{{ __('Número de tarjeta') }}</span>
                                <input wire:model="cardNumber" inputmode="numeric" autocomplete="off" placeholder="4242 4242 4242 4242" class="{{ $input }} tabular-nums tracking-wider">
                                <span class="font-body text-body-sm text-on-surface-variant">{{ __('Prueba: 4242 4242 4242 4242 (aprobada) · 4000 0000 0000 0002 (rechazada). No es un cobro real.') }}</span>
                                @error('cardNumber')<span class="text-danger text-label-sm">{{ $message }}</span>@enderror
                            </label>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        {{-- Contacto y notas --}}
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg grid grid-cols-1 sm:grid-cols-2 gap-md">
            <label class="flex flex-col gap-xs"><span class="font-label text-label-lg">{{ __('Teléfono de contacto') }}</span>
                <input wire:model="phone" type="tel" class="{{ $input }}">
                @error('phone')<span class="text-danger text-label-sm">{{ $message }}</span>@enderror
            </label>
            <label class="flex flex-col gap-xs"><span class="font-label text-label-lg">{{ __('Notas para el pedido (opcional)') }}</span>
                <input wire:model="notes" maxlength="255" placeholder="{{ __('Ej.: tocar el timbre dos veces') }}" class="{{ $input }}">
            </label>
        </section>
    </div>

    {{-- Resumen (RF-CHK-05) --}}
    <aside class="lg:col-span-5 lg:sticky lg:top-md bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-md">
        <h2 class="font-headline text-title-lg text-on-surface pb-md border-b border-outline-variant">{{ __('Resumen') }}</h2>

        @if ($totals->isEmpty())
            <p class="font-body text-body-md text-on-surface-variant">{{ __('Tu carrito está vacío.') }} <a href="{{ route('home') }}" class="text-primary hover:underline">{{ __('Ver el menú') }}</a></p>
        @else
            <ul class="flex flex-col gap-sm">
                @foreach ($totals->lines as $line)
                    <li wire:key="summary-{{ $line->key }}" class="flex items-start justify-between gap-sm">
                        <div class="min-w-0">
                            <p class="font-label text-label-lg text-on-surface">{{ $line->quantity }}× {{ $line->name }}</p>
                            @if ($line->optionsLabel())<p class="font-body text-label-sm text-on-surface-variant">{{ $line->optionsLabel() }}</p>@endif
                            @if ($line->problem)<p class="font-label text-label-sm text-danger">{{ $line->problem }}</p>@endif
                        </div>
                        <span class="font-label text-label-lg tabular-nums shrink-0">{{ $tenant->money($line->lineTotal) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="pt-md border-t border-outline-variant flex flex-col gap-xs font-body text-body-md">
                <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Subtotal') }}</dt><dd class="tabular-nums">{{ $tenant->money($totals->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Envío') }}</dt><dd class="tabular-nums">{{ $isDelivery && ! $address ? '—' : $tenant->money($totals->deliveryFee) }}</dd></div>
                <div class="flex justify-between pt-xs font-title text-title-md text-on-surface"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ $tenant->money($totals->total) }}</dd></div>
            </dl>

            <p class="inline-flex items-center gap-xs font-label text-label-sm text-on-surface-variant">
                <x-icon name="schedule" class="text-[16px]" />
                {{ __('Tiempo estimado: :min min', ['min' => $eta]) }}
            </p>

            @if ($belowMinimum && (! $isDelivery || $address))
                <x-alert type="warning">
                    {{ $address
                        ? __('Pedido mínimo para :zone: :amount', ['zone' => $address->deliveryZone->name, 'amount' => $tenant->money($minimum)])
                        : __('Pedido mínimo para retiro: :amount', ['amount' => $tenant->money($minimum)]) }}
                </x-alert>
            @endif

            {{-- RF-CHK-09: botón deshabilitado mientras se procesa --}}
            <x-primary-button type="button" wire:click="place" wire:loading.attr="disabled" wire:target="place" class="w-full min-h-[48px]"
                              :disabled="! $canOrder || $totals->hasProblems() || ($isDelivery && ! $address)">
                <span wire:loading.remove wire:target="place">{{ __('Confirmar pedido · :total', ['total' => $tenant->money($totals->total)]) }}</span>
                <span wire:loading wire:target="place">{{ __('Procesando…') }}</span>
            </x-primary-button>
        @endif
    </aside>
</main>
