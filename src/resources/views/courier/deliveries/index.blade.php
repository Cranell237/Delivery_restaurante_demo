{{-- Inicio del repartidor (RF-AUT-07). "Mis entregas" (Stitch 12) llega en la Fase 8. --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-headline text-title-lg text-on-surface">{{ __('Mis entregas') }}</h2>
    </x-slot>

    <div class="py-xl">
        <div class="max-w-7xl mx-auto px-md lg:px-lg">
            <x-card class="flex items-center gap-md">
                <x-icon name="two_wheeler" class="text-[28px] text-brand-orange" />
                <p class="font-body text-body-md text-on-surface-variant">
                    {{ __('Hola, :name. Aquí verás los pedidos que te asignen en :tenant.', ['name' => auth()->user()->name, 'tenant' => $currentTenant->name]) }}
                </p>
            </x-card>
        </div>
    </div>
</x-app-layout>
