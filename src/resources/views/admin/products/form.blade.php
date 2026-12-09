{{-- Formulario de producto — Stitch 14 (RF-MEN-02, RF-MEN-05, RN-72, RN-73) --}}
@php
    $editing = $product->exists;
    $input = 'w-full min-h-[40px] px-md py-sm rounded-md border bg-surface-container-lowest text-body-md focus:ring-2 focus:outline-none';
    $ok = 'border-outline focus:border-brand-orange focus:ring-brand-orange/20';
    $bad = 'border-danger focus:border-danger focus:ring-danger/20';
    $small = 'w-full min-h-[36px] px-sm rounded-md border border-outline bg-surface-container-lowest text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none';
    $money = config('delivery.currencies.'.$currentTenant->currency.'.1', '$');
@endphp
<x-layouts.admin :title="$editing ? __('Editar producto') : __('Nuevo producto')">
    <x-slot:actions>
        <a href="{{ route('admin.menu.index', ['category' => $product->category_id]) }}" class="inline-flex items-center gap-xs font-label text-label-lg text-on-surface-variant hover:text-on-surface">
            <x-icon name="arrow_back" class="text-[18px]" />
            {{ __('Volver al menú') }}
        </a>
    </x-slot:actions>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-lg items-start">
        {{-- Columna izquierda: información básica --}}
        <form method="POST" enctype="multipart/form-data"
              action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
              class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md"
              x-data="{ preview: @js($product->imageUrl()) }">
            @csrf
            @if ($editing) @method('PUT') @endif

            <h2 class="font-title text-title-lg text-on-surface">{{ __('Información básica') }}</h2>

            <label class="flex flex-col gap-xs">
                <span class="font-label text-label-lg text-on-surface">{{ __('Nombre') }}</span>
                <input name="name" value="{{ old('name', $product->name) }}" required maxlength="80" class="{{ $input }} {{ $errors->has('name') ? $bad : $ok }}">
                <x-input-error :messages="$errors->get('name')" />
            </label>

            <label class="flex flex-col gap-xs">
                <span class="font-label text-label-lg text-on-surface">{{ __('Descripción') }}</span>
                <textarea name="description" rows="3" maxlength="500" class="{{ $input }} {{ $errors->has('description') ? $bad : $ok }}">{{ old('description', $product->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" />
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                <label class="flex flex-col gap-xs">
                    <span class="font-label text-label-lg text-on-surface">{{ __('Categoría') }}</span>
                    <x-select name="category_id" required :has-error="$errors->has('category_id')">
                        <option value="">{{ __('Elige una categoría') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('category_id')" />
                </label>

                <label class="flex flex-col gap-xs">
                    <span class="font-label text-label-lg text-on-surface">{{ __('Precio') }}</span>
                    <div class="relative">
                        <span class="absolute left-md top-1/2 -translate-y-1/2 text-on-surface-variant">{{ $money }}</span>
                        <input name="price" type="number" step="0.01" min="0.01" value="{{ old('price', $product->price) }}" required
                               @if ($errors->has('price')) aria-invalid="true" @endif
                               class="{{ $input }} pl-xl tabular-nums {{ $errors->has('price') ? $bad : $ok }}">
                    </div>
                    <x-input-error :messages="$errors->get('price')" />
                </label>
            </div>

            <label class="flex flex-col gap-xs">
                <span class="font-label text-label-lg text-on-surface">{{ __('Stock') }}</span>
                <input name="stock" type="number" min="0" max="{{ config('delivery.stock.max') }}" step="1" value="{{ old('stock', $product->stock) }}"
                       placeholder="{{ __('Sin control de stock') }}"
                       @if ($errors->has('stock')) aria-invalid="true" @endif
                       class="{{ $input }} tabular-nums sm:w-56 {{ $errors->has('stock') ? $bad : $ok }}">
                <span class="font-body text-body-md text-on-surface-variant">{{ __('Unidades disponibles. Se descuentan con cada pedido y vuelven si el pedido se rechaza o se cancela. Déjalo vacío para vender sin límite.') }}</span>
                <x-input-error :messages="$errors->get('stock')" />
            </label>

            <div class="flex items-center justify-between gap-md">
                <input type="hidden" name="is_available" value="0">
                <x-checkbox name="is_available" value="1" :checked="old('is_available', $product->is_available)" :label="__('Disponible (si lo desmarcas aparece como agotado)')" />
                <label class="flex items-center gap-sm">
                    <span class="font-label text-label-sm text-on-surface-variant">{{ __('Orden') }}</span>
                    <input name="position" type="number" min="0" max="999" value="{{ old('position', $product->position ?? 0) }}" class="{{ $small }} w-20">
                </label>
            </div>

            <div class="flex flex-col gap-xs">
                <span class="font-label text-label-lg text-on-surface">{{ __('Imagen del producto') }}</span>
                <label class="flex items-center gap-md p-md rounded-md border-2 border-dashed border-outline-variant hover:border-brand-orange cursor-pointer">
                    <template x-if="preview">
                        <img :src="preview" alt="{{ __('Vista previa') }}" class="w-20 h-20 rounded-md object-cover shrink-0">
                    </template>
                    <template x-if="!preview">
                        <span class="w-20 h-20 rounded-md bg-surface-container flex items-center justify-center shrink-0 text-on-surface-variant"><x-icon name="add_photo_alternate" class="text-[32px]" /></span>
                    </template>
                    <div>
                        <p class="font-label text-label-lg text-on-surface">{{ __('Haz clic para elegir una imagen') }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant">{{ __('JPG, PNG o WEBP · máx. :mb MB', ['mb' => config('delivery.uploads.max_kb') / 1024]) }}</p>
                    </div>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                </label>
                <x-input-error :messages="$errors->get('image')" />
                @if ($product->image_path)
                    <x-checkbox name="remove_image" value="1" :label="__('Quitar la imagen actual')" />
                @endif
            </div>

            <div class="pt-md border-t border-outline-variant flex items-center justify-end gap-sm">
                <a href="{{ route('admin.menu.index', ['category' => $product->category_id]) }}" class="font-label text-label-lg text-on-surface-variant hover:text-on-surface px-md">{{ __('Cancelar') }}</a>
                <x-primary-button>{{ $editing ? __('Guardar producto') : __('Crear producto') }}</x-primary-button>
            </div>
        </form>

        {{-- Columna derecha: grupos de extras --}}
        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md" aria-labelledby="groups-title">
            <h2 id="groups-title" class="font-title text-title-lg text-on-surface">{{ __('Grupos de extras') }}</h2>

            @if (! $editing)
                <p class="font-body text-body-md text-on-surface-variant">{{ __('Guarda el producto primero; después podrás agregarle grupos como "Tamaño" o "Extras".') }}</p>
            @else
                @if ($errors->modifiers->any())
                    <x-alert type="danger">{{ $errors->modifiers->first() }}</x-alert>
                @endif

                @forelse ($product->modifierGroups as $group)
                    <article class="rounded-md border border-outline-variant p-md flex flex-col gap-sm">
                        <form method="POST" action="{{ route('admin.groups.update', [$product, $group]) }}" class="grid grid-cols-[1fr_4.5rem_4.5rem_auto] gap-sm items-end">
                            @csrf
                            @method('PUT')
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Nombre del grupo') }}</span><input name="name" value="{{ $group->name }}" required maxlength="60" class="{{ $small }}"></label>
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Mínimo') }}</span><input name="min_select" type="number" min="0" max="20" value="{{ $group->min_select }}" required class="{{ $small }} tabular-nums"></label>
                            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Máximo') }}</span><input name="max_select" type="number" min="1" max="20" value="{{ $group->max_select }}" required class="{{ $small }} tabular-nums"></label>
                            <x-secondary-button type="submit" class="min-h-[36px]" aria-label="{{ __('Guardar grupo') }}"><x-icon name="save" class="text-[18px]" /></x-secondary-button>
                        </form>

                        <div class="flex items-center justify-between gap-sm">
                            <x-badge :tone="$group->isRequired() ? 'warning' : 'neutral'">
                                {{ $group->isRequired()
                                    ? ($group->min_select === $group->max_select ? __('Obligatorio: elige :n', ['n' => $group->min_select]) : __('Obligatorio: entre :min y :max', ['min' => $group->min_select, 'max' => $group->max_select]))
                                    : __('Opcional: hasta :n', ['n' => $group->max_select]) }}
                            </x-badge>
                            <form method="POST" action="{{ route('admin.groups.destroy', [$product, $group]) }}" onsubmit="return confirm(@js(__('¿Eliminar el grupo :name y sus opciones?', ['name' => $group->name])))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-label text-label-sm text-danger hover:underline">{{ __('Eliminar grupo') }}</button>
                            </form>
                        </div>

                        <ul class="flex flex-col divide-y divide-outline-variant">
                            @foreach ($group->options as $option)
                                <li class="flex items-center justify-between gap-sm py-xs">
                                    <span class="font-body text-body-md text-on-surface">{{ $option->name }}</span>
                                    <span class="flex items-center gap-sm">
                                        <span class="font-body text-body-md text-on-surface-variant tabular-nums">+ {{ $currentTenant->money($option->price) }}</span>
                                        <form method="POST" action="{{ route('admin.options.destroy', [$product, $group, $option]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-xs rounded-md text-on-surface-variant hover:text-danger" aria-label="{{ __('Quitar :name', ['name' => $option->name]) }}"><x-icon name="close" class="text-[18px]" /></button>
                                        </form>
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <form method="POST" action="{{ route('admin.options.store', [$product, $group]) }}" class="grid grid-cols-[1fr_6rem_auto] gap-sm">
                            @csrf
                            <input name="name" placeholder="{{ __('Nueva opción') }}" required maxlength="60" class="{{ $small }}" aria-label="{{ __('Nombre de la opción') }}">
                            <input name="price" type="number" step="0.01" min="0" value="0" required class="{{ $small }} tabular-nums" aria-label="{{ __('Precio adicional') }}">
                            <x-secondary-button type="submit" class="min-h-[36px]">{{ __('+ Opción') }}</x-secondary-button>
                        </form>
                    </article>
                @empty
                    <p class="font-body text-body-md text-on-surface-variant">{{ __('Este producto no tiene extras.') }}</p>
                @endforelse

                <form method="POST" action="{{ route('admin.groups.store', $product) }}" class="pt-md border-t border-outline-variant flex flex-col gap-sm">
                    @csrf
                    <h3 class="font-label text-label-lg text-on-surface">{{ __('Agregar grupo') }}</h3>
                    <div class="grid grid-cols-[1fr_4.5rem_4.5rem_auto] gap-sm items-end">
                        <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Nombre') }}</span><input name="name" placeholder="{{ __('Tamaño') }}" required maxlength="60" class="{{ $small }}"></label>
                        <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Mínimo') }}</span><input name="min_select" type="number" min="0" max="20" value="0" required class="{{ $small }} tabular-nums"></label>
                        <label class="flex flex-col gap-xs"><span class="font-label text-label-sm text-on-surface-variant">{{ __('Máximo') }}</span><input name="max_select" type="number" min="1" max="20" value="1" required class="{{ $small }} tabular-nums"></label>
                        <x-primary-button class="min-h-[36px]">{{ __('Agregar') }}</x-primary-button>
                    </div>
                    <p class="font-body text-body-sm text-on-surface-variant">{{ __('Mínimo 1 = el cliente está obligado a elegir. Máximo = cuántas opciones puede marcar.') }}</p>
                </form>
            @endif
        </section>
    </div>
</x-layouts.admin>
