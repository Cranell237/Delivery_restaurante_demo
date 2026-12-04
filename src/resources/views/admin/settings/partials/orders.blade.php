{{-- Pestaña 4: pedidos y pagos (RF-CFG-05, RF-CFG-06, RF-CFG-07) --}}
<x-card>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-lg">
        @csrf
        @method('PUT')
        <input type="hidden" name="section" value="orders">

        <fieldset class="flex flex-col gap-sm">
            <legend class="font-title text-title-md text-on-surface mb-sm">{{ __('Tipos de pedido') }}</legend>
            <x-checkbox name="accepts_delivery" value="1" :checked="old('accepts_delivery', $tenant->accepts_delivery)" :label="__('Entrega a domicilio')" />
            <x-checkbox name="accepts_pickup" value="1" :checked="old('accepts_pickup', $tenant->accepts_pickup)" :label="__('Retiro en local')" />
            <x-input-error :messages="$errors->get('accepts_delivery')" />
        </fieldset>

        <fieldset class="flex flex-col gap-sm">
            <legend class="font-title text-title-md text-on-surface mb-sm">{{ __('Métodos de pago') }}</legend>
            <x-checkbox name="accepts_cash" value="1" :checked="old('accepts_cash', $tenant->accepts_cash)" :label="__('Efectivo')" />
            <x-checkbox name="accepts_card" value="1" :checked="old('accepts_card', $tenant->accepts_card)" :label="__('Tarjeta (simulada)')" />
            <x-input-error :messages="$errors->get('accepts_cash')" />
        </fieldset>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div class="flex flex-col gap-xs">
                <x-input-label for="prep_time_minutes" :value="__('Tiempo base de preparación (min)')" />
                <x-text-input id="prep_time_minutes" name="prep_time_minutes" type="number" :min="config('delivery.orders.prep_minutes_min')" :max="config('delivery.orders.prep_minutes_max')" :value="old('prep_time_minutes', $tenant->prep_time_minutes)" :has-error="$errors->has('prep_time_minutes')" required />
                <x-input-error :messages="$errors->get('prep_time_minutes')" />
            </div>
            <div class="flex flex-col gap-xs">
                <x-input-label for="pickup_min_order" :value="__('Pedido mínimo para retiro')" />
                <x-text-input id="pickup_min_order" name="pickup_min_order" type="number" step="0.01" min="0" :value="old('pickup_min_order', $tenant->pickup_min_order)" :has-error="$errors->has('pickup_min_order')" required />
                <x-input-error :messages="$errors->get('pickup_min_order')" />
            </div>
        </div>

        <div class="flex justify-end">
            <x-primary-button>{{ __('Guardar cambios') }}</x-primary-button>
        </div>
    </form>
</x-card>
