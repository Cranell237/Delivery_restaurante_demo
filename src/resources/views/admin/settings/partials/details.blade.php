{{-- Pestaña 1: datos del restaurante (RF-CFG-01) --}}
<x-card>
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="flex flex-col gap-md">
        @csrf
        @method('PUT')
        <input type="hidden" name="section" value="details">

        <div class="flex items-center gap-md">
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="{{ __('Logo actual') }}" class="w-16 h-16 rounded-full object-cover border border-outline-variant">
            @else
                <x-application-logo class="w-16 h-16" />
            @endif
            <div class="flex flex-col gap-xs flex-1">
                <x-input-label for="logo" :value="__('Logo (JPG, PNG o WEBP, máx. 2 MB)')" />
                <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="font-body text-body-md text-on-surface-variant file:mr-sm file:px-md file:py-xs file:rounded-md file:border file:border-outline file:bg-surface-container-lowest file:font-label file:text-label-lg file:text-on-surface hover:file:bg-surface-container-low">
                <x-input-error :messages="$errors->get('logo')" />
            </div>
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="cover" :value="__('Portada del menú (JPG, PNG o WEBP, máx. 2 MB; ideal 1600 × 600)')" />
            @if ($tenant->coverUrl())
                <img src="{{ $tenant->coverUrl() }}" alt="{{ __('Portada actual') }}" class="w-full h-28 md:h-36 rounded-md object-cover border border-outline-variant">
            @endif
            <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="font-body text-body-md text-on-surface-variant file:mr-sm file:px-md file:py-xs file:rounded-md file:border file:border-outline file:bg-surface-container-lowest file:font-label file:text-label-lg file:text-on-surface hover:file:bg-surface-container-low">
            <x-input-error :messages="$errors->get('cover')" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div class="flex flex-col gap-xs">
                <x-input-label for="name" :value="__('Nombre del restaurante')" />
                <x-text-input id="name" name="name" :value="old('name', $tenant->name)" :has-error="$errors->has('name')" required />
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div class="flex flex-col gap-xs">
                <x-input-label for="phone" :value="__('Teléfono')" />
                <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $tenant->phone)" :has-error="$errors->has('phone')" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div class="flex flex-col gap-xs sm:col-span-2">
                <x-input-label for="address" :value="__('Dirección')" />
                <x-text-input id="address" name="address" :value="old('address', $tenant->address)" :has-error="$errors->has('address')" />
                <x-input-error :messages="$errors->get('address')" />
            </div>
            <div class="flex flex-col gap-xs sm:col-span-2">
                <x-input-label for="description" :value="__('Descripción')" />
                <textarea id="description" name="description" rows="3" class="w-full px-md py-sm rounded-md bg-surface-container-lowest border border-outline text-on-surface font-body text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none">{{ old('description', $tenant->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" />
            </div>
            <div class="flex flex-col gap-xs">
                <x-input-label for="currency" :value="__('Moneda')" />
                <x-select id="currency" name="currency">
                    @foreach (config('delivery.currencies') as $code => [$label])
                        <option value="{{ $code }}" @selected(old('currency', $tenant->currency) === $code)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('currency')" />
            </div>
            <div class="flex flex-col gap-xs">
                <span class="font-label text-label-lg text-on-surface">{{ __('Dirección de tu tienda') }}</span>
                <a href="{{ route('home') }}" target="_blank" class="min-h-[40px] inline-flex items-center gap-xs font-body text-body-md text-primary hover:underline">
                    {{ $tenant->host() }}
                    <x-icon name="open_in_new" class="text-[16px]" />
                </a>
            </div>
        </div>

        <div class="flex justify-end">
            <x-primary-button>{{ __('Guardar cambios') }}</x-primary-button>
        </div>
    </form>
</x-card>
