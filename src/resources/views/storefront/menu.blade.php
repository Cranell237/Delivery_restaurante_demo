{{-- Menú público del restaurante — Stitch 03 (RF-CAT-01, 05, 06) --}}
@php
    $open = $tenant->canReceiveOrders();
    $label = $tenant->availabilityLabel();
@endphp
<x-layouts.store>
    {{-- Portada e información del restaurante --}}
    <div class="max-w-7xl w-full mx-auto px-md lg:px-lg pt-lg">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
            @if ($tenant->coverUrl())
                <img src="{{ $tenant->coverUrl() }}" alt="" class="h-28 md:h-44 w-full object-cover">
            @else
                <div class="h-28 md:h-44 w-full bg-gradient-to-r from-brand-orange to-primary"></div>
            @endif
            <div class="p-md md:p-lg flex items-start gap-md">
                <div class="-mt-12 w-20 h-20 rounded-full bg-brand-orange text-on-primary border-4 border-surface-container-lowest shadow-sm flex items-center justify-center shrink-0 overflow-hidden">
                    @if ($tenant->logoUrl())
                        <img src="{{ $tenant->logoUrl() }}" alt="{{ __('Logo de :name', ['name' => $tenant->name]) }}" class="w-full h-full object-cover bg-surface-container-lowest">
                    @else
                        <x-icon name="restaurant" class="text-[36px]" />
                    @endif
                </div>
                <div class="flex flex-col gap-xs min-w-0">
                    <div class="flex items-center gap-sm flex-wrap">
                        <h1 class="font-headline text-headline-md md:text-headline-lg text-on-surface">{{ $tenant->name }}</h1>
                        <x-badge :tone="$open ? 'success' : ($tenant->is_paused ? 'warning' : 'danger')" role="status">{{ $label }}</x-badge>
                    </div>
                    @if ($tenant->description)
                        <p class="font-body text-body-lg text-on-surface-variant">{{ $tenant->description }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-x-lg gap-y-xs pt-xs text-on-surface-variant">
                        @if ($eta)
                            <span class="inline-flex items-center gap-xs font-label text-label-sm">
                                <x-icon name="schedule" class="text-[16px]" />
                                {{ __('Entrega :from–:to min', ['from' => $tenant->prep_time_minutes + $eta, 'to' => $tenant->prep_time_minutes + $eta + 15]) }}
                            </span>
                        @endif
                        @if ($minFee !== null && $tenant->accepts_delivery)
                            <span class="inline-flex items-center gap-xs font-label text-label-sm tabular-nums">
                                <x-icon name="two_wheeler" class="text-[16px]" />
                                {{ __('Envío desde :amount', ['amount' => $tenant->money($minFee)]) }}
                            </span>
                        @endif
                        @if ($tenant->accepts_pickup)
                            <span class="inline-flex items-center gap-xs font-label text-label-sm">
                                <x-icon name="shopping_bag" class="text-[16px]" />
                                {{ __('Retiro en local') }}
                            </span>
                        @endif
                        @if ($tenant->address)
                            <span class="inline-flex items-center gap-xs font-label text-label-sm">
                                <x-icon name="location_on" class="text-[16px]" />
                                {{ $tenant->address }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @unless ($open)
            {{-- RF-CAT-05: se puede ver el menú, pero no pedir --}}
            <x-alert type="warning" class="mt-md">
                {{ $tenant->is_paused
                    ? __('El restaurante pausó los pedidos por un momento. Puedes ver el menú y volver en unos minutos.')
                    : __('El restaurante está cerrado ahora (:label). Puedes ver el menú, pero no hacer pedidos.', ['label' => $label]) }}
            </x-alert>
        @endunless
    </div>

    <div x-data="{ q: '' }" class="flex-1 flex flex-col">
        {{-- Pestañas de categorías + buscador (fijas al hacer scroll) --}}
        <div class="sticky top-0 z-20 bg-background/95 backdrop-blur border-b border-outline-variant mt-lg">
            <div class="max-w-7xl mx-auto px-md lg:px-lg py-sm flex flex-col md:flex-row md:items-center justify-between gap-sm">
                <nav aria-label="{{ __('Categorías del menú') }}" class="flex items-center gap-xs overflow-x-auto -mx-md px-md md:mx-0 md:px-0">
                    @foreach ($categories as $category)
                        <a href="#cat-{{ $category->id }}" class="px-md py-xs rounded-full whitespace-nowrap font-label text-label-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface">{{ $category->name }}</a>
                    @endforeach
                </nav>
                <label class="relative md:w-72">
                    <span class="sr-only">{{ __('Buscar en el menú') }}</span>
                    <x-icon name="search" class="absolute left-sm top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant" />
                    <input type="search" x-model.debounce.150ms="q" placeholder="{{ __('Buscar en el menú') }}"
                           class="w-full min-h-[40px] pl-10 pr-md py-xs rounded-md bg-surface-container-low border border-outline-variant text-on-surface font-body text-body-md focus:bg-surface-container-lowest focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none">
                </label>
            </div>
        </div>

        <main class="flex-1 max-w-7xl w-full mx-auto px-md lg:px-lg py-lg pb-28 lg:pb-xl grid grid-cols-1 lg:grid-cols-12 gap-xl items-start">
            <div class="lg:col-span-8 flex flex-col gap-xl">
                @forelse ($categories as $category)
                    <section id="cat-{{ $category->id }}" class="scroll-mt-24 flex flex-col gap-md"
                             x-show="!q || @js($category->products->pluck('name')->map(fn ($n) => mb_strtolower($n))->all()).some(n => n.includes(q.toLowerCase()))">
                        <h2 class="font-headline text-headline-md text-on-surface">{{ $category->name }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-md">
                            @foreach ($category->products as $product)
                                <article x-show="!q || @js(mb_strtolower($product->name)).includes(q.toLowerCase())"
                                    @class([
                                        'border border-outline-variant rounded-lg overflow-hidden flex flex-col h-full',
                                        'bg-surface-container-lowest shadow-sm' => ! $product->isSoldOut(),
                                        'bg-surface-container-low' => $product->isSoldOut(),
                                    ])>
                                    @if ($product->imageUrl())
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" @class(['w-full h-40 object-cover', 'grayscale opacity-60' => $product->isSoldOut()])>
                                    @else
                                        <div class="w-full h-24 bg-surface-container flex items-center justify-center text-on-surface-variant"><x-icon name="restaurant" class="text-[32px]" /></div>
                                    @endif
                                    <div class="p-md flex-1 flex flex-col justify-between gap-md">
                                        <div>
                                            <div class="flex items-start justify-between gap-sm">
                                                <h3 class="font-title text-title-md text-on-surface">{{ $product->name }}</h3>
                                                @if ($product->isSoldOut())
                                                    <x-badge tone="danger" class="shrink-0">{{ __('Agotado') }}</x-badge>
                                                @elseif ($product->isLowStock())
                                                    <x-badge tone="warning" class="shrink-0 whitespace-nowrap">{{ trans_choice('¡Última unidad!|¡Últimas :n!', $product->stock, ['n' => $product->stock]) }}</x-badge>
                                                @endif
                                            </div>
                                            @if ($product->description)
                                                <p class="font-body text-body-md text-on-surface-variant line-clamp-2 mt-xs">{{ $product->description }}</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center justify-between pt-xs">
                                            <span class="font-title text-title-md text-on-surface tabular-nums">
                                                @if ($product->modifierGroups->isNotEmpty())<span class="font-body text-body-sm text-on-surface-variant">{{ __('desde') }}</span>@endif
                                                {{ $tenant->money($product->price) }}
                                            </span>
                                            @unless ($product->isSoldOut())
                                                <button type="button" @click="$dispatch('open-product', { productId: {{ $product->id }} })"
                                                        aria-label="{{ __('Agregar :name', ['name' => $product->name]) }}"
                                                        class="w-9 h-9 rounded-md bg-primary text-on-primary flex items-center justify-center hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange">
                                                    <x-icon name="add" class="text-[20px]" />
                                                </button>
                                            @endunless
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <x-card class="text-center text-on-surface-variant">{{ __('Este restaurante todavía no publicó su menú.') }}</x-card>
                @endforelse
            </div>

            <div class="lg:col-span-4 lg:sticky lg:top-20">
                <livewire:storefront.cart-panel />
            </div>
        </main>
    </div>

    <livewire:storefront.product-modal />
</x-layouts.store>
