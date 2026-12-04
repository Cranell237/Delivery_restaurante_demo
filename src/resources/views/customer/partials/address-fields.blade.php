{{-- Campos de dirección compartidos (alta y edición). $address = null al crear. --}}
<div class="grid grid-cols-1 sm:grid-cols-[2fr_1fr] gap-sm">
    <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Calle') }}</span><input name="street" value="{{ $address?->street ?? old('street') }}" required maxlength="120" class="{{ $input }}"></label>
    <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Número') }}</span><input name="number" value="{{ $address?->number ?? old('number') }}" maxlength="20" class="{{ $input }}"></label>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-sm">
    <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Referencia') }}</span><input name="reference" value="{{ $address?->reference ?? old('reference') }}" maxlength="120" class="{{ $input }}"></label>
    <label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Zona') }}</span>
        <x-select name="delivery_zone_id" required>
            <option value="">{{ __('Elige tu zona') }}</option>
            @foreach ($zones as $zone)
                <option value="{{ $zone->id }}" @selected((int) ($address?->delivery_zone_id ?? old('delivery_zone_id')) === $zone->id)>{{ $zone->name }} ({{ $currentTenant->money($zone->fee) }})</option>
            @endforeach
        </x-select>
    </label>
</div>
<label class="flex flex-col gap-xs"><span class="font-label text-label-sm">{{ __('Nombre para reconocerla') }}</span><input name="label" value="{{ $address?->label ?? old('label') }}" required maxlength="40" placeholder="{{ __('Casa, Oficina…') }}" class="{{ $input }}"></label>
