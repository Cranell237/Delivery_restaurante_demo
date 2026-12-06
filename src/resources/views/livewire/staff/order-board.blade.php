@php
    use App\Enums\OrderStatus;
    use App\Enums\OrderType;

    $tenant = $currentTenant;
    $headerTone = [
        'pending' => 'bg-warning-tint text-on-warning-tint',
        'accepted' => 'bg-info-tint text-on-info-tint',
        'preparing' => 'bg-surface-container text-on-surface',
        'ready' => 'bg-primary-tint text-on-primary-tint',
        'on_the_way' => 'bg-success-tint text-on-success-tint',
    ];
    // Texto del botón de avance directo según el estado destino.
    $advanceLabel = fn (OrderStatus $to, $order) => match ($to) {
        OrderStatus::Preparing => __('Iniciar preparación'),
        OrderStatus::Ready => __('Marcar listo'),
        OrderStatus::OnTheWay => __('Despachar'),
        OrderStatus::Delivered => $order->type === OrderType::Pickup ? __('Entregado al cliente') : __('Marcar entregado'),
        default => $to->label(),
    };
    $pendingCount = $orders->get('pending')?->count() ?? 0;
@endphp
<div wire:poll.{{ $pollSeconds }}s class="flex flex-col gap-md">
    {{-- RF-PED-02: aviso cuando entra un pedido nuevo. El elemento se recrea al cambiar el contador. --}}
    <span wire:key="pending-{{ $pendingCount }}" class="hidden" x-data x-init="
        const n = {{ $pendingCount }};
        if (window.__boardPending !== undefined && n > window.__boardPending) {
            try { const c = new AudioContext(), o = c.createOscillator(); o.connect(c.destination); o.frequency.value = 880; o.start(); o.stop(c.currentTime + 0.2); } catch (e) {}
            $dispatch('new-order');
        }
        window.__boardPending = n;
    "></span>
    <div x-data="{ show: false }" @new-order.window="show = true; setTimeout(() => show = false, 4000)">
        <div x-show="show" x-cloak x-transition>
            <x-alert type="warning">{{ __('¡Entró un pedido nuevo!') }}</x-alert>
        </div>
    </div>

    @if ($error)
        <x-alert type="danger">{{ $error }}</x-alert>
    @endif

    <p class="font-body text-body-sm text-on-surface-variant">
        {{ __('Se actualiza solo cada :s segundos.', ['s' => $pollSeconds]) }}
        <a href="{{ route('orders.index') }}" class="text-primary hover:underline">{{ __('Ver historial de pedidos') }}</a>
    </p>

    {{-- Columnas por estado (RF-PED-01) --}}
    <div class="overflow-x-auto -mx-md px-md lg:mx-0 lg:px-0">
        <div class="grid grid-cols-5 gap-md min-w-[1160px] items-start">
            @foreach ($columns as $column)
                @php $list = $orders->get($column->value, collect()); @endphp
                <section class="bg-surface-container-low border border-outline-variant rounded-lg p-sm flex flex-col gap-sm" aria-label="{{ $column->label() }}">
                    <header class="px-xs py-xs rounded-md flex items-center justify-between {{ $headerTone[$column->value] }}">
                        <span class="font-title text-label-lg">{{ $column->label() }}</span>
                        <span class="font-label text-label-sm tabular-nums">{{ $list->count() }}</span>
                    </header>

                    @forelse ($list as $order)
                        @php
                            $minutes = (int) $order->created_at->diffInMinutes(now());
                            $isNew = $order->status === OrderStatus::Pending && $minutes < 2;
                            $isLate = $order->status === OrderStatus::Pending && $minutes >= intdiv($lateMinutes, 2);
                            $next = collect($order->status->allowedTransitions($order->type))
                                ->filter(fn ($to) => $user->can('transition', [$order, $to]))
                                ->reject(fn ($to) => $to === OrderStatus::Cancelled);
                        @endphp
                        <article wire:key="card-{{ $order->id }}" @class([
                            'bg-surface-container-lowest rounded-md p-sm shadow-sm flex flex-col gap-xs',
                            'border-2 border-brand-orange' => $isNew,
                            'border border-outline-variant' => ! $isNew,
                        ])>
                            <button type="button" wire:click="open({{ $order->id }})" class="text-left flex flex-col gap-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange rounded-sm">
                                <span class="flex items-center justify-between gap-xs">
                                    <span class="font-title text-label-lg text-on-surface tabular-nums whitespace-nowrap">{{ $order->code }}</span>
                                    @if ($isNew)
                                        <span class="px-xs py-0.5 rounded-full bg-primary-tint text-on-primary-tint font-label text-label-sm">{{ __('Nuevo') }}</span>
                                    @else
                                        <span @class(['font-label text-label-sm tabular-nums whitespace-nowrap', 'text-danger' => $isLate, 'text-on-surface-variant' => ! $isLate])>
                                            {{ $minutes < 60 ? __('hace :n min', ['n' => $minutes]) : $order->created_at->locale(app()->getLocale())->diffForHumans(short: true) }}@if ($isLate) ⚠@endif
                                        </span>
                                    @endif
                                </span>
                                <span class="font-body text-label-sm text-on-surface-variant">
                                    {{ $order->isDelivery() ? __('Entrega · :zone', ['zone' => $order->deliveryZone?->name]) : __('Retiro en local') }}
                                </span>
                                <span class="font-label text-label-sm text-on-surface">{{ $order->customer_name }}</span>
                                <span class="font-body text-label-sm text-on-surface-variant">
                                    {{ $order->items->map(fn ($i) => $i->quantity.'× '.$i->product_name)->implode(', ') }}
                                </span>
                                @if ($order->courier)
                                    <span class="inline-flex items-center gap-xs font-body text-label-sm text-on-surface-variant"><x-icon name="two_wheeler" class="text-[14px]" />{{ $order->courier->name }}</span>
                                @endif
                                <span class="flex items-center justify-between pt-xs border-t border-outline-variant">
                                    <span class="font-title text-label-lg text-on-surface tabular-nums">{{ $tenant->money($order->total) }}</span>
                                    <span class="font-body text-label-sm text-on-surface-variant">{{ $order->payment?->method->label() }}</span>
                                </span>
                            </button>

                            @if ($order->status === OrderStatus::Pending && $next->isNotEmpty())
                                <div class="grid grid-cols-2 gap-xs pt-xs">
                                    <button type="button" wire:click="ask({{ $order->id }}, 'accept')" class="min-h-[32px] px-xs rounded-sm bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">{{ __('Aceptar') }}</button>
                                    <button type="button" wire:click="ask({{ $order->id }}, 'reject')" class="min-h-[32px] px-xs rounded-sm border border-danger text-danger font-label text-label-sm hover:bg-danger-tint">{{ __('Rechazar') }}</button>
                                </div>
                            @else
                                @foreach ($next as $to)
                                    @if ($to === OrderStatus::OnTheWay && ! $order->courier_id)
                                        <button type="button" wire:click="open({{ $order->id }})" class="w-full min-h-[32px] px-xs rounded-sm border border-primary text-primary font-label text-label-sm hover:bg-primary-tint">{{ __('Asignar repartidor') }}</button>
                                    @elseif (! $to->requiresReason())
                                        <button type="button" wire:click="advance({{ $order->id }}, '{{ $to->value }}')" wire:loading.attr="disabled" class="w-full min-h-[32px] px-xs rounded-sm bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover disabled:opacity-50">{{ $advanceLabel($to, $order) }}</button>
                                    @endif
                                @endforeach
                            @endif
                        </article>
                    @empty
                        <p class="px-xs py-md text-center font-body text-label-sm text-on-surface-variant">{{ __('Sin pedidos') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>

    {{-- Panel lateral de detalle — Stitch 11 (RF-PED-03) --}}
    @if ($detail)
        @php
            $detailNext = collect($detail->status->allowedTransitions($detail->type))->filter(fn ($to) => $user->can('transition', [$detail, $to]));
        @endphp
        <div class="fixed inset-0 z-40 flex justify-end" wire:key="detail-{{ $detail->id }}">
            <div class="absolute inset-0 bg-on-surface/40" wire:click="close" aria-hidden="true"></div>
            <aside role="dialog" aria-modal="true" aria-labelledby="detail-title" class="relative w-full max-w-lg h-full bg-surface-container-lowest shadow-xl overflow-y-auto flex flex-col">
                <header class="p-lg border-b border-outline-variant flex items-start justify-between gap-md">
                    <div>
                        <div class="flex items-center gap-sm flex-wrap">
                            <h2 id="detail-title" class="font-headline text-title-lg text-on-surface tabular-nums">{{ $detail->code }}</h2>
                            <span class="px-sm py-xs rounded-full font-label text-label-sm {{ $detail->status->color() }}">{{ $detail->status->label() }}</span>
                        </div>
                        <p class="font-body text-body-sm text-on-surface-variant">{{ __('Creado el :date', ['date' => $detail->created_at->format('d/m/Y H:i')]) }}
                            @if ($detail->estimated_at && ! $detail->status->isFinal()) · {{ __('estimado :time', ['time' => $detail->estimated_at->format('H:i')]) }}@endif
                        </p>
                    </div>
                    <button type="button" wire:click="close" class="p-xs rounded-md hover:bg-surface-container-low" aria-label="{{ __('Cerrar panel') }}"><x-icon name="close" class="text-[22px]" /></button>
                </header>

                <div class="p-lg flex flex-col gap-lg">
                    @if ($error)
                        <x-alert type="danger">{{ $error }}</x-alert>
                    @endif

                    <section class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                        <div>
                            <h3 class="font-label text-label-sm text-on-surface-variant">{{ __('Cliente') }}</h3>
                            <p class="font-label text-label-lg text-on-surface">{{ $detail->customer_name }}</p>
                            <a href="tel:{{ $detail->customer_phone }}" class="inline-flex items-center gap-xs font-body text-body-md text-primary"><x-icon name="call" class="text-[16px]" />{{ $detail->customer_phone }}</a>
                        </div>
                        <div>
                            <h3 class="font-label text-label-sm text-on-surface-variant">{{ $detail->isDelivery() ? __('Entrega · :zone', ['zone' => $detail->deliveryZone?->name]) : __('Retiro en local') }}</h3>
                            <p class="font-body text-body-md text-on-surface">{{ $detail->delivery_address ?? '—' }}</p>
                        </div>
                    </section>

                    <section class="flex items-start justify-between gap-md p-md rounded-md bg-surface-container-low">
                        <div>
                            <h3 class="font-label text-label-lg text-on-surface">{{ $detail->payment?->method->label() }}</h3>
                            <p class="font-body text-body-sm text-on-surface-variant">
                                @if ($detail->payment?->card_last4)
                                    •••• {{ $detail->payment->card_last4 }} · {{ $detail->payment->reference }}
                                @elseif ($detail->payment?->cash_tendered)
                                    {{ __('Paga con :amount · vuelto :change', ['amount' => $tenant->money($detail->payment->cash_tendered), 'change' => $tenant->money($detail->payment->change())]) }}
                                @else
                                    {{ __('Cobrar :total', ['total' => $tenant->money($detail->total)]) }}
                                @endif
                            </p>
                        </div>
                        @if ($detail->payment)
                            <x-badge :tone="$detail->payment->status->tone()">{{ $detail->payment->status->label() }}</x-badge>
                        @endif
                    </section>

                    <section class="flex flex-col gap-sm">
                        <h3 class="font-title text-title-md text-on-surface">{{ __('Productos') }}</h3>
                        <ul class="flex flex-col divide-y divide-outline-variant">
                            @foreach ($detail->items as $item)
                                <li class="py-sm flex items-start justify-between gap-sm">
                                    <div>
                                        <p class="font-label text-label-lg text-on-surface">{{ $item->quantity }}× {{ $item->product_name }}</p>
                                        @if ($item->options->isNotEmpty())<p class="font-body text-label-sm text-on-surface-variant">{{ $item->options->pluck('name')->implode(' · ') }}</p>@endif
                                        @if ($item->notes)<p class="font-label text-label-sm text-warning">{{ __('Nota: :n', ['n' => $item->notes]) }}</p>@endif
                                    </div>
                                    <span class="font-label text-label-lg tabular-nums">{{ $tenant->money($item->line_total) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($detail->notes)
                            <p class="font-body text-body-sm text-on-surface-variant">{{ __('Notas del pedido: :n', ['n' => $detail->notes]) }}</p>
                        @endif
                        <dl class="pt-sm border-t border-outline-variant flex flex-col gap-xs font-body text-body-md">
                            <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Subtotal') }}</dt><dd class="tabular-nums">{{ $tenant->money($detail->subtotal) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-on-surface-variant">{{ __('Envío') }}</dt><dd class="tabular-nums">{{ $tenant->money($detail->delivery_fee) }}</dd></div>
                            <div class="flex justify-between font-title text-title-md"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ $tenant->money($detail->total) }}</dd></div>
                        </dl>
                    </section>

                    {{-- RF-REP-01: asignar repartidor --}}
                    @if ($detail->isDelivery() && in_array($detail->status, \App\Actions\AssignCourier::ASSIGNABLE, true) && $user->can('assignCourier', $detail))
                        <section class="flex flex-col gap-sm">
                            <h3 class="font-title text-title-md text-on-surface">{{ __('Repartidor') }}</h3>
                            <div class="flex gap-sm">
                                <x-select wire:model="courierId" class="flex-1">
                                    <option value="">{{ __('Elige un repartidor') }}</option>
                                    @foreach ($couriers as $courier)
                                        <option value="{{ $courier->id }}">{{ $courier->name }}</option>
                                    @endforeach
                                </x-select>
                                <x-secondary-button wire:click="assignCourier">{{ $detail->courier_id ? __('Cambiar') : __('Asignar') }}</x-secondary-button>
                            </div>
                        </section>
                    @elseif ($detail->courier)
                        <p class="inline-flex items-center gap-xs font-body text-body-md text-on-surface"><x-icon name="two_wheeler" class="text-[18px]" />{{ __('Repartidor: :name', ['name' => $detail->courier->name]) }}</p>
                    @endif

                    {{-- Acciones válidas (RF-PED-06, RF-PED-08) --}}
                    @if ($detailNext->isNotEmpty())
                        <section class="flex flex-wrap gap-sm">
                            @foreach ($detailNext as $to)
                                @if ($to === OrderStatus::Accepted)
                                    <x-primary-button type="button" wire:click="ask({{ $detail->id }}, 'accept')">{{ __('Aceptar') }}</x-primary-button>
                                @elseif ($to === OrderStatus::Rejected)
                                    <x-danger-button type="button" wire:click="ask({{ $detail->id }}, 'reject')">{{ __('Rechazar') }}</x-danger-button>
                                @elseif ($to === OrderStatus::Cancelled)
                                    <x-danger-button type="button" wire:click="ask({{ $detail->id }}, 'cancel')">{{ __('Cancelar pedido') }}</x-danger-button>
                                @elseif ($to === OrderStatus::Failed)
                                    <x-danger-button type="button" wire:click="ask({{ $detail->id }}, 'fail')">{{ __('No se pudo entregar') }}</x-danger-button>
                                @elseif ($to === OrderStatus::OnTheWay && ! $detail->courier_id)
                                    <x-primary-button type="button" disabled>{{ __('Despachar (falta repartidor)') }}</x-primary-button>
                                @else
                                    <x-primary-button type="button" wire:click="advance({{ $detail->id }}, '{{ $to->value }}')">{{ $advanceLabel($to, $detail) }}</x-primary-button>
                                @endif
                            @endforeach
                        </section>
                    @endif

                    @if ($detail->cancel_reason)
                        <x-alert type="warning">{{ __('Motivo: :r', ['r' => $detail->cancel_reason]) }}</x-alert>
                    @endif

                    {{-- Historial (RF-PED-07) --}}
                    <section class="flex flex-col gap-sm">
                        <h3 class="font-title text-title-md text-on-surface">{{ __('Historial') }}</h3>
                        <ol class="flex flex-col gap-sm border-l-2 border-outline-variant pl-md">
                            @foreach ($detail->statusHistory->sortBy('id') as $entry)
                                <li class="relative">
                                    <span class="absolute -left-[22px] top-1 w-3 h-3 rounded-full bg-primary"></span>
                                    <p class="font-label text-label-lg text-on-surface">{{ $entry->to_status->label() }}
                                        <span class="font-body text-label-sm text-on-surface-variant">· {{ $entry->created_at?->format('H:i') }} · {{ $entry->user?->name ?? __('Sistema') }}</span>
                                    </p>
                                    @if ($entry->note)<p class="font-body text-body-sm text-on-surface-variant">{{ $entry->note }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                </div>
            </aside>
        </div>
    @endif

    {{-- Modales de Stitch 11: aceptar con minutos / motivo obligatorio --}}
    @if ($dialog && $dialogTarget)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-md" wire:key="dialog-{{ $dialog }}-{{ $dialogTarget->id }}">
            <div class="absolute inset-0 bg-on-surface/50" wire:click="cancelDialog" aria-hidden="true"></div>
            <section role="dialog" aria-modal="true" aria-labelledby="dialog-title" class="relative w-full max-w-md bg-surface-container-lowest rounded-lg shadow-xl p-lg flex flex-col gap-md">
                <header class="flex items-center justify-between gap-sm">
                    <h2 id="dialog-title" class="font-headline text-title-lg text-on-surface">
                        {{ match ($dialog) { 'accept' => __('Aceptar pedido'), 'reject' => __('Rechazar pedido'), 'cancel' => __('Cancelar pedido'), default => __('No se pudo entregar') } }}
                    </h2>
                    <span class="font-label text-label-lg text-on-surface-variant tabular-nums">{{ $dialogTarget->code }}</span>
                </header>

                @if ($error)
                    <x-alert type="danger">{{ $error }}</x-alert>
                @endif

                @if ($dialog === 'accept')
                    <label class="flex flex-col gap-xs">
                        <span class="font-label text-label-lg">{{ __('Minutos de preparación') }}</span>
                        <x-text-input type="number" wire:model.live.debounce.300ms="prepMinutes" min="{{ config('delivery.orders.prep_minutes_min') }}" max="{{ config('delivery.orders.prep_minutes_max') }}" :has-error="$errors->has('prepMinutes')" />
                        <x-input-error :messages="$errors->get('prepMinutes')" />
                        <span class="font-body text-body-sm text-on-surface-variant">
                            {{ __('Hora estimada: :time', ['time' => now()->addMinutes((int) $prepMinutes + ($dialogTarget->isDelivery() ? (int) $dialogTarget->deliveryZone?->eta_minutes : 0))->format('H:i')]) }}
                        </span>
                    </label>
                @else
                    @if ($dialog === 'reject')
                        <div class="flex flex-wrap gap-xs">
                            @foreach ([__('Producto agotado'), __('Fuera de zona'), __('Cocina saturada')] as $quick)
                                <button type="button" wire:click="$set('reason', @js($quick))" class="px-sm py-xs rounded-full border border-outline-variant font-label text-label-sm hover:bg-surface-container-low">{{ $quick }}</button>
                            @endforeach
                        </div>
                    @endif
                    <label class="flex flex-col gap-xs">
                        <span class="font-label text-label-lg">{{ __('Motivo') }}</span>
                        <textarea wire:model="reason" rows="2" maxlength="255" placeholder="{{ __('Escribe el motivo…') }}" @if ($errors->has('reason')) aria-invalid="true" @endif
                                  class="w-full px-md py-sm rounded-md border bg-surface-container-lowest text-body-md focus:ring-2 focus:outline-none {{ $errors->has('reason') ? 'border-danger focus:ring-danger/20' : 'border-outline focus:border-brand-orange focus:ring-brand-orange/20' }}"></textarea>
                        <x-input-error :messages="$errors->get('reason')" />
                    </label>
                @endif

                <div class="flex justify-end gap-sm">
                    <x-secondary-button wire:click="cancelDialog">{{ __('Volver') }}</x-secondary-button>
                    @if ($dialog === 'accept')
                        <x-primary-button type="button" wire:click="confirmDialog" wire:loading.attr="disabled">{{ __('Aceptar') }}</x-primary-button>
                    @else
                        <x-danger-button type="button" wire:click="confirmDialog" wire:loading.attr="disabled">{{ __('Confirmar') }}</x-danger-button>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
