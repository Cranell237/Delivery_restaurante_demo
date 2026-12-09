{{-- Gestión del menú — Stitch 13 (RF-MEN-01, 02, 03, 07) --}}
<x-layouts.admin :title="__('Menú')">
    @php
        $input = 'min-h-[36px] px-sm rounded-md border border-outline bg-surface-container-lowest text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none';
    @endphp

    @if ($errors->any())
        <x-alert type="danger" class="mb-md">{{ $errors->first() }}</x-alert>
    @endif

    <div class="flex flex-col lg:flex-row gap-lg items-start">
        {{-- Panel izquierdo: categorías --}}
        <section class="w-full lg:w-72 shrink-0 bg-surface-container-lowest border border-outline-variant rounded-lg flex flex-col" aria-labelledby="categories-title">
            <h2 id="categories-title" class="px-md pt-md pb-sm font-title text-title-md text-on-surface">{{ __('Categorías') }}</h2>

            <ul class="flex flex-col">
                @forelse ($categories as $category)
                    @php $isSelected = $selected?->is($category); @endphp
                    <li x-data="{ editing: false }" @class(['border-l-4', 'border-primary bg-primary-tint/40' => $isSelected, 'border-transparent' => ! $isSelected])>
                        <div x-show="!editing" class="flex items-center gap-sm px-md py-sm">
                            <a href="{{ route('admin.menu.index', ['category' => $category->id]) }}" class="flex-1 min-w-0 flex items-center justify-between gap-sm" @if ($isSelected) aria-current="true" @endif>
                                <span @class(['truncate font-label text-label-lg', 'text-primary' => $isSelected, 'text-on-surface' => ! $isSelected && $category->is_active, 'text-on-surface-variant line-through' => ! $category->is_active])>{{ $category->name }}</span>
                                <span class="font-label text-label-sm text-on-surface-variant tabular-nums">{{ $category->products_count }}</span>
                            </a>
                            <button type="button" @click="editing = true" class="p-xs rounded-md text-on-surface-variant hover:text-primary" aria-label="{{ __('Editar :name', ['name' => $category->name]) }}">
                                <x-icon name="edit" class="text-[18px]" />
                            </button>
                        </div>

                        <div x-show="editing" x-cloak class="px-md py-sm flex flex-col gap-sm">
                            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex flex-col gap-sm">
                                @csrf
                                @method('PUT')
                                <input name="name" value="{{ $category->name }}" class="{{ $input }} w-full" aria-label="{{ __('Nombre') }}" required maxlength="60">
                                <div class="flex items-center justify-between gap-sm">
                                    <input type="hidden" name="is_active" value="0">
                                    <x-checkbox name="is_active" value="1" :checked="$category->is_active" :label="__('Visible')" />
                                    <input name="position" type="number" min="0" value="{{ $category->position }}" class="{{ $input }} w-16" aria-label="{{ __('Orden') }}" title="{{ __('Orden') }}">
                                </div>
                                <div class="flex items-center gap-sm">
                                    <x-primary-button class="min-h-[32px]">{{ __('Guardar') }}</x-primary-button>
                                    <button type="button" @click="editing = false" class="font-label text-label-sm text-on-surface-variant hover:text-on-surface">{{ __('Cancelar') }}</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm(@js(__('¿Eliminar la categoría :name?', ['name' => $category->name])))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-label text-label-sm text-danger hover:underline">{{ __('Eliminar categoría') }}</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-md py-sm font-body text-body-md text-on-surface-variant">{{ __('Aún no hay categorías.') }}</li>
                @endforelse
            </ul>

            <form method="POST" action="{{ route('admin.categories.store') }}" class="p-md border-t border-outline-variant flex items-center gap-sm">
                @csrf
                <input name="name" placeholder="{{ __('Nueva categoría') }}" class="{{ $input }} flex-1 min-w-0" aria-label="{{ __('Nueva categoría') }}" required maxlength="60">
                <x-secondary-button type="submit" class="min-h-[36px]" aria-label="{{ __('Agregar categoría') }}">
                    <x-icon name="add" class="text-[18px]" />
                </x-secondary-button>
            </form>
        </section>

        {{-- Panel derecho: productos de la categoría --}}
        <section class="flex-1 min-w-0 w-full bg-surface-container-lowest border border-outline-variant rounded-lg" aria-labelledby="products-title">
            @if ($selected)
                <div class="p-md flex flex-col xl:flex-row xl:items-center justify-between gap-md border-b border-outline-variant">
                    <h2 id="products-title" class="font-title text-title-md text-on-surface">{{ __('Productos de :category', ['category' => $selected->name]) }}</h2>
                    <div class="flex flex-wrap items-center gap-sm">
                        <form method="GET" action="{{ route('admin.menu.index') }}" class="flex flex-wrap items-center gap-sm">
                            <input type="hidden" name="category" value="{{ $selected->id }}">
                            <label class="relative">
                                <span class="sr-only">{{ __('Buscar') }}</span>
                                <x-icon name="search" class="absolute left-sm top-1/2 -translate-y-1/2 text-[18px] text-on-surface-variant" />
                                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Buscar producto') }}" class="{{ $input }} pl-xl w-48">
                            </label>
                            <x-select name="availability" class="!w-auto !min-h-[36px] !py-0" onchange="this.form.submit()" aria-label="{{ __('Disponibilidad') }}">
                                <option value="">{{ __('Todos') }}</option>
                                <option value="available" @selected(request('availability') === 'available')>{{ __('Disponibles') }}</option>
                                <option value="sold_out" @selected(request('availability') === 'sold_out')>{{ __('Agotados') }}</option>
                            </x-select>
                        </form>
                        <a href="{{ route('admin.products.create', ['category' => $selected->id]) }}" class="inline-flex items-center gap-xs min-h-[36px] px-md rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover">
                            <x-icon name="add" class="text-[18px]" />
                            {{ __('Nuevo producto') }}
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-outline-variant font-label text-label-sm text-on-surface-variant">
                                <th class="px-md py-sm">{{ __('Producto') }}</th>
                                <th class="px-md py-sm text-right">{{ __('Precio') }}</th>
                                <th class="px-md py-sm hidden md:table-cell">{{ __('Extras') }}</th>
                                <th class="px-md py-sm">{{ __('Disponible') }}</th>
                                <th class="px-md py-sm text-right">{{ __('Acciones') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @forelse ($products as $product)
                                <tr @class(['bg-surface-container-low' => ! $product->is_available])>
                                    <td class="px-md py-sm">
                                        <div class="flex items-center gap-sm">
                                            @if ($product->imageUrl())
                                                <img src="{{ $product->imageUrl() }}" alt="" @class(['w-10 h-10 rounded-md object-cover shrink-0', 'grayscale opacity-60' => ! $product->is_available])>
                                            @else
                                                <span class="w-10 h-10 rounded-md bg-surface-container flex items-center justify-center shrink-0 text-on-surface-variant"><x-icon name="restaurant" class="text-[20px]" /></span>
                                            @endif
                                            <span class="font-label text-label-lg text-on-surface min-w-0">{{ $product->name }}</span>
                                            @unless ($product->is_available)
                                                <x-badge tone="danger">{{ __('Agotado') }}</x-badge>
                                            @endunless
                                            @if ($product->tracksStock())
                                                <x-badge :tone="$product->stock === 0 ? 'danger' : ($product->isLowStock() ? 'warning' : 'info')" class="whitespace-nowrap tabular-nums">
                                                    {{ $product->stock === 0 ? __('Sin stock') : __('Stock: :n', ['n' => $product->stock]) }}
                                                </x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-md py-sm text-right tabular-nums whitespace-nowrap font-body text-body-md">{{ $currentTenant->money($product->price) }}</td>
                                    <td class="px-md py-sm hidden md:table-cell font-body text-body-md text-on-surface-variant">
                                        {{ $product->modifier_groups_count ? trans_choice(':count grupo|:count grupos', $product->modifier_groups_count) : '—' }}
                                    </td>
                                    <td class="px-md py-sm">
                                        <form method="POST" action="{{ route('admin.products.availability', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" role="switch" aria-checked="{{ $product->is_available ? 'true' : 'false' }}" aria-label="{{ __('Disponible: :name', ['name' => $product->name]) }}"
                                                @class(['w-10 h-5 rounded-full relative inline-flex items-center p-0.5 transition-colors', 'bg-success justify-end' => $product->is_available, 'bg-outline justify-start' => ! $product->is_available])>
                                                <span class="w-4 h-4 rounded-full bg-surface-container-lowest shadow"></span>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-md py-sm">
                                        <div class="flex items-center justify-end gap-xs">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="p-xs rounded-md text-on-surface-variant hover:text-primary" aria-label="{{ __('Editar :name', ['name' => $product->name]) }}">
                                                <x-icon name="edit" class="text-[20px]" />
                                            </a>
                                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm(@js(__('¿Eliminar :name del menú?', ['name' => $product->name])))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-xs rounded-md text-on-surface-variant hover:text-danger" aria-label="{{ __('Eliminar :name', ['name' => $product->name]) }}">
                                                    <x-icon name="delete" class="text-[20px]" />
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-md py-xl text-center font-body text-body-md text-on-surface-variant">
                                        {{ request()->hasAny(['q', 'availability']) ? __('Ningún producto coincide con el filtro.') : __('Esta categoría aún no tiene productos.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-xl text-center flex flex-col items-center gap-sm">
                    <x-icon name="restaurant_menu" class="text-[40px] text-on-surface-variant" />
                    <p id="products-title" class="font-body text-body-md text-on-surface-variant">{{ __('Crea tu primera categoría (por ejemplo "Pizzas") para empezar a cargar productos.') }}</p>
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
