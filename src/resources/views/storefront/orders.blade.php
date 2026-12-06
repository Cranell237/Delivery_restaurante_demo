{{-- "Mis pedidos" — Stitch 08 (RF-CLI-02) --}}
@php $tenant = $currentTenant; @endphp
<x-layouts.store :title="__('Mis pedidos')" :back="true">
    <main class="flex-1 max-w-xl w-full mx-auto px-md py-lg flex flex-col gap-md">
        <h1 class="font-headline text-title-lg text-on-surface">{{ __('Mis pedidos') }}</h1>

        @forelse ($orders as $order)
            @php $active = ! $order->status->isFinal(); @endphp
            <a href="{{ route('orders.show', $order) }}" @class([
                'bg-surface-container-lowest rounded-lg p-md shadow-sm flex flex-col gap-sm hover:bg-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange',
                'border-2 border-brand-orange' => $active,
                'border border-outline-variant' => ! $active,
            ])>
                <div class="flex items-center justify-between gap-sm">
                    <div class="flex items-center gap-xs">
                        <x-icon :name="$order->isDelivery() ? 'two_wheeler' : 'shopping_bag'" @class(['text-[18px]', 'text-primary' => $active, 'text-on-surface-variant' => ! $active]) />
                        <span class="font-title text-title-md text-on-surface tabular-nums">{{ $order->code }}</span>
                    </div>
                    <span class="inline-flex items-center px-sm py-xs rounded-full font-label text-label-sm {{ $order->status->color() }}">{{ $order->status->label() }}</span>
                </div>
                <p class="font-body text-label-sm text-on-surface-variant tabular-nums">{{ $order->created_at->locale(app()->getLocale())->translatedFormat('d M Y · H:i') }}</p>
                <p @class(['font-body text-body-md truncate', 'text-on-surface' => $active, 'text-on-surface-variant' => ! $active])>
                    {{ $order->items->map(fn ($i) => $i->quantity.'× '.$i->product_name)->implode(', ') }}
                </p>
                <div class="flex items-center justify-between pt-xs border-t border-outline-variant">
                    <span class="font-title text-title-md text-on-surface tabular-nums">{{ $tenant->money($order->total) }}</span>
                    @if ($active)
                        <span class="inline-flex items-center justify-center min-h-[36px] px-md rounded-md bg-primary text-on-primary font-label text-label-sm">{{ __('Seguir pedido') }}</span>
                    @else
                        <x-icon name="chevron_right" class="text-[20px] text-on-surface-variant" />
                    @endif
                </div>
            </a>
        @empty
            <div class="py-xl text-center flex flex-col items-center gap-sm text-on-surface-variant">
                <x-icon name="receipt_long" class="text-[40px]" />
                <p class="font-body text-body-md">{{ __('Todavía no has hecho pedidos.') }}</p>
                <a href="{{ route('home') }}" class="font-label text-label-lg text-primary hover:underline">{{ __('Ver el menú') }}</a>
            </div>
        @endforelse

        @if ($orders->hasPages())
            <nav aria-label="{{ __('Paginación') }}" class="pt-sm flex items-center justify-between">
                @if ($orders->onFirstPage())
                    <span class="min-h-[36px] inline-flex items-center px-md rounded-md border border-outline-variant bg-surface-container-low text-on-surface-variant font-label text-label-sm">{{ __('Anterior') }}</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" class="min-h-[36px] inline-flex items-center px-md rounded-md border border-outline bg-surface-container-lowest text-on-surface font-label text-label-sm hover:bg-surface-container-low">{{ __('Anterior') }}</a>
                @endif
                <span class="font-label text-label-sm text-on-surface-variant tabular-nums">{{ __('Página :page de :last', ['page' => $orders->currentPage(), 'last' => $orders->lastPage()]) }}</span>
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" class="min-h-[36px] inline-flex items-center px-md rounded-md border border-outline bg-surface-container-lowest text-on-surface font-label text-label-sm hover:bg-surface-container-low">{{ __('Siguiente') }}</a>
                @else
                    <span class="min-h-[36px] inline-flex items-center px-md rounded-md border border-outline-variant bg-surface-container-low text-on-surface-variant font-label text-label-sm">{{ __('Siguiente') }}</span>
                @endif
            </nav>
        @endif
    </main>
</x-layouts.store>
