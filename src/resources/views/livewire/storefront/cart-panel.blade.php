<div x-data="{ open: false }" @cart-updated.window="open = window.innerWidth < 1024 ? open : false">
    {{-- Móvil: barra inferior "Ver carrito" --}}
    @unless ($totals->isEmpty())
        <div class="lg:hidden fixed inset-x-0 bottom-0 z-30 p-md bg-surface-container-lowest border-t border-outline-variant shadow-lg">
            <button type="button" @click="open = true" class="w-full inline-flex items-center justify-between min-h-[48px] px-md rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover">
                <span class="inline-flex items-center gap-sm">
                    <span class="min-w-6 h-6 px-xs rounded-full bg-on-primary text-primary text-label-sm flex items-center justify-center tabular-nums">{{ $totals->itemCount() }}</span>
                    {{ __('Ver carrito') }}
                </span>
                <span class="tabular-nums">{{ $currentTenant->money($totals->subtotal) }}</span>
            </button>
        </div>
    @endunless

    {{-- Fondo oscuro de la hoja en móvil --}}
    <div x-show="open" x-cloak @click="open = false" class="lg:hidden fixed inset-0 z-40 bg-on-surface/50" aria-hidden="true"></div>

    <aside :class="open ? 'fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto rounded-t-xl' : 'hidden'"
           class="lg:flex lg:static lg:max-h-none lg:rounded-lg bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex-col gap-md"
           aria-labelledby="cart-title">
        <header class="flex items-center justify-between pb-md border-b border-outline-variant">
            <h2 id="cart-title" class="font-headline text-title-lg text-on-surface">{{ __('Tu pedido') }}</h2>
            <div class="flex items-center gap-sm">
                <span class="font-label text-label-sm text-on-surface-variant">{{ trans_choice(':count producto|:count productos', $totals->itemCount()) }}</span>
                <button type="button" @click="open = false" class="lg:hidden p-xs rounded-md hover:bg-surface-container-low" aria-label="{{ __('Cerrar carrito') }}"><x-icon name="close" class="text-[20px]" /></button>
            </div>
        </header>

        @if ($totals->isEmpty())
            <div class="py-lg flex flex-col items-center gap-sm text-center">
                <x-icon name="shopping_bag" class="text-[40px] text-on-surface-variant" />
                <p class="font-body text-body-md text-on-surface-variant">{{ __('Tu carrito está vacío. Agrega algo rico del menú.') }}</p>
            </div>
        @else
            <ul class="flex flex-col divide-y divide-outline-variant">
                @foreach ($totals->lines as $line)
                    <li wire:key="line-{{ $line->key }}" class="py-sm first:pt-0 flex flex-col gap-xs">
                        <div class="flex items-start justify-between gap-sm">
                            <div class="min-w-0">
                                <p @class(['font-title text-label-lg', 'text-on-surface' => ! $line->problem, 'text-on-surface-variant line-through' => $line->problem])>{{ $line->name }}</p>
                                @if ($line->optionsLabel())
                                    <p class="font-body text-label-sm text-on-surface-variant">{{ $line->optionsLabel() }}</p>
                                @endif
                                @if ($line->notes)
                                    <p class="font-body text-label-sm text-on-surface-variant italic">“{{ $line->notes }}”</p>
                                @endif
                                @if ($line->problem)
                                    <p class="font-label text-label-sm text-danger">{{ $line->problem }}</p>
                                @endif
                            </div>
                            <span class="font-title text-label-lg text-on-surface tabular-nums shrink-0">{{ $currentTenant->money($line->lineTotal) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center border border-outline-variant rounded-md">
                                <button type="button" wire:click="decrement('{{ $line->key }}')" class="w-8 h-8 flex items-center justify-center hover:bg-surface-container-low rounded-l-md" aria-label="{{ __('Quitar uno de :name', ['name' => $line->name]) }}"><x-icon name="remove" class="text-[18px]" /></button>
                                <span class="w-6 text-center font-label text-label-lg tabular-nums">{{ $line->quantity }}</span>
                                <button type="button" wire:click="increment('{{ $line->key }}')" @disabled($line->problem) class="w-8 h-8 flex items-center justify-center hover:bg-surface-container-low rounded-r-md disabled:opacity-40" aria-label="{{ __('Agregar uno de :name', ['name' => $line->name]) }}"><x-icon name="add" class="text-[18px]" /></button>
                            </div>
                            <button type="button" wire:click="remove('{{ $line->key }}')" class="font-label text-label-sm text-on-surface-variant hover:text-danger">{{ __('Quitar') }}</button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="pt-md border-t border-outline-variant flex flex-col gap-xs">
                <div class="flex items-center justify-between">
                    <span class="font-body text-body-md text-on-surface-variant">{{ __('Subtotal') }}</span>
                    <span class="font-title text-title-md text-on-surface tabular-nums">{{ $currentTenant->money($totals->subtotal) }}</span>
                </div>
                <p class="font-body text-label-sm text-on-surface-variant">{{ __('Envío: se calcula en el siguiente paso') }}</p>
            </div>

            @if (! $canOrder)
                <x-alert type="warning">{{ __('No se pueden hacer pedidos ahora: :reason', ['reason' => $blockedReason]) }}</x-alert>
            @elseif ($totals->hasProblems())
                <x-alert type="danger">{{ __('Quita los productos marcados para continuar.') }}</x-alert>
            @endif

            @if ($canOrder && ! $totals->hasProblems())
                <a href="{{ route('checkout') }}" class="w-full inline-flex items-center justify-center min-h-[40px] px-md py-sm rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-offset-2">
                    {{ __('Continuar al pago') }}
                </a>
            @else
                <button type="button" disabled class="w-full min-h-[40px] px-md rounded-md bg-surface-container text-on-surface-variant font-label text-label-lg cursor-not-allowed">{{ __('Continuar al pago') }}</button>
            @endif
        @endif
    </aside>
</div>
