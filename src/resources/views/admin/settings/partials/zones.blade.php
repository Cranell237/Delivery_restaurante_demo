{{-- Pestaña 3: zonas de reparto (RF-CFG-04). Cada fila es un formulario que se guarda por separado. --}}
@php
    $input = 'w-full min-h-[36px] px-sm rounded-md border border-outline bg-surface-container-lowest text-body-md tabular-nums focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none';
@endphp
<x-card class="flex flex-col gap-md">
    <p class="font-body text-body-md text-on-surface-variant">{{ __('El cliente elige su zona al guardar una dirección; el costo de envío y el pedido mínimo salen de aquí.') }}</p>

    @if ($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <div class="hidden md:grid grid-cols-[1.5fr_1fr_1fr_1fr_auto_auto] gap-sm px-sm font-label text-label-sm text-on-surface-variant">
        <span>{{ __('Zona') }}</span><span>{{ __('Envío') }}</span><span>{{ __('Pedido mínimo') }}</span><span>{{ __('Tiempo (min)') }}</span><span>{{ __('Activa') }}</span><span></span>
    </div>

    <div class="flex flex-col gap-sm">
        @forelse ($zones as $zone)
            <div class="flex flex-col md:flex-row gap-sm p-sm rounded-md border border-outline-variant">
                <form method="POST" action="{{ route('admin.zones.update', $zone) }}" class="flex-1 grid grid-cols-2 md:grid-cols-[1.5fr_1fr_1fr_1fr_auto_auto] gap-sm items-center">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $zone->name }}" aria-label="{{ __('Zona') }}" class="{{ $input }} col-span-2 md:col-span-1" required>
                    <input name="fee" type="number" step="0.01" min="0" value="{{ $zone->fee }}" aria-label="{{ __('Envío') }}" class="{{ $input }}" required>
                    <input name="min_order" type="number" step="0.01" min="0" value="{{ $zone->min_order }}" aria-label="{{ __('Pedido mínimo') }}" class="{{ $input }}" required>
                    <input name="eta_minutes" type="number" min="1" value="{{ $zone->eta_minutes }}" aria-label="{{ __('Tiempo (min)') }}" class="{{ $input }}" required>
                    <x-checkbox name="is_active" value="1" :checked="$zone->is_active" :label="__('Activa')" />
                    <x-secondary-button type="submit" class="min-h-[36px]">{{ __('Guardar') }}</x-secondary-button>
                </form>
                <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" class="flex items-center" onsubmit="return confirm(@js(__('¿Eliminar la zona :name?', ['name' => $zone->name])))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-xs rounded-md text-on-surface-variant hover:text-danger hover:bg-danger-tint" aria-label="{{ __('Eliminar :name', ['name' => $zone->name]) }}" title="{{ $zone->addresses_count ? __(':n direcciones la usan', ['n' => $zone->addresses_count]) : __('Eliminar') }}">
                        <x-icon name="delete" class="text-[20px]" />
                    </button>
                </form>
            </div>
        @empty
            <p class="font-body text-body-md text-on-surface-variant">{{ __('Aún no hay zonas. Sin zonas activas no se pueden hacer pedidos a domicilio.') }}</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('admin.zones.store') }}" class="pt-md border-t border-outline-variant flex flex-col gap-sm">
        @csrf
        <h2 class="font-title text-title-md text-on-surface">{{ __('Nueva zona') }}</h2>
        <div class="grid grid-cols-2 md:grid-cols-[1.5fr_1fr_1fr_1fr_auto] gap-sm items-end">
            <label class="flex flex-col gap-xs col-span-2 md:col-span-1"><span class="font-label text-label-sm">{{ __('Zona') }}</span><input name="name" value="{{ old('name') }}" placeholder="Centro" class="{{ $input }}" required></label>
            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Envío') }}</span><input name="fee" type="number" step="0.01" min="0" value="{{ old('fee') }}" placeholder="1.50" class="{{ $input }}" required></label>
            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Pedido mínimo') }}</span><input name="min_order" type="number" step="0.01" min="0" value="{{ old('min_order', '0') }}" class="{{ $input }}" required></label>
            <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Tiempo (min)') }}</span><input name="eta_minutes" type="number" min="1" value="{{ old('eta_minutes', '20') }}" class="{{ $input }}" required></label>
            <input type="hidden" name="is_active" value="1">
            <x-primary-button class="min-h-[36px] col-span-2 md:col-span-1">{{ __('Agregar zona') }}</x-primary-button>
        </div>
    </form>
</x-card>
