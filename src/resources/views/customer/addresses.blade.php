{{-- Mis direcciones (RF-CLI-04) --}}
@php
    $input = 'w-full min-h-[40px] px-md py-sm rounded-md border border-outline bg-surface-container-lowest text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none';
@endphp
<x-layouts.store :title="__('Mis direcciones')" :back="true">
    <main class="flex-1 max-w-3xl w-full mx-auto px-md lg:px-lg py-xl flex flex-col gap-lg">
        <h1 class="font-headline text-headline-md text-on-surface">{{ __('Mis direcciones') }}</h1>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        @forelse ($addresses as $address)
            <article x-data="{ editing: false }" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md flex flex-col gap-sm">
                <div x-show="!editing" class="flex items-start justify-between gap-md">
                    <div>
                        <p class="font-label text-label-lg text-on-surface">{{ $address->label }}</p>
                        <p class="font-body text-body-md text-on-surface-variant">{{ $address->fullAddress() }}</p>
                        <p class="font-body text-body-sm text-on-surface-variant">{{ __('Zona :zone · envío :fee', ['zone' => $address->deliveryZone->name, 'fee' => $currentTenant->money($address->deliveryZone->fee)]) }}</p>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" @click="editing = true" class="p-xs rounded-md text-on-surface-variant hover:text-primary" aria-label="{{ __('Editar :name', ['name' => $address->label]) }}"><x-icon name="edit" class="text-[20px]" /></button>
                        <form method="POST" action="{{ route('addresses.destroy', $address) }}" onsubmit="return confirm(@js(__('¿Eliminar la dirección :name?', ['name' => $address->label])))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-xs rounded-md text-on-surface-variant hover:text-danger" aria-label="{{ __('Eliminar :name', ['name' => $address->label]) }}"><x-icon name="delete" class="text-[20px]" /></button>
                        </form>
                    </div>
                </div>
                <form x-show="editing" x-cloak method="POST" action="{{ route('addresses.update', $address) }}" class="flex flex-col gap-sm">
                    @csrf
                    @method('PUT')
                    @include('customer.partials.address-fields', ['address' => $address])
                    <div class="flex items-center gap-sm">
                        <x-primary-button>{{ __('Guardar') }}</x-primary-button>
                        <button type="button" @click="editing = false" class="font-label text-label-lg text-on-surface-variant">{{ __('Cancelar') }}</button>
                    </div>
                </form>
            </article>
        @empty
            <p class="font-body text-body-md text-on-surface-variant">{{ __('Aún no guardaste direcciones.') }}</p>
        @endforelse

        <form method="POST" action="{{ route('addresses.store') }}" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-sm">
            @csrf
            <h2 class="font-title text-title-md text-on-surface">{{ __('Nueva dirección') }}</h2>
            @include('customer.partials.address-fields', ['address' => null])
            <x-primary-button class="self-start">{{ __('Agregar dirección') }}</x-primary-button>
        </form>
    </main>
</x-layouts.store>
