{{-- Inicio de admin/staff (RF-AUT-07). El tablero real (Stitch 10) llega en la Fase 8. --}}
<x-layouts.admin :title="__('Tablero de pedidos')">
    <x-card class="flex items-center gap-md">
        <x-icon name="view_kanban" class="text-[28px] text-brand-orange" />
        <p class="font-body text-body-md text-on-surface-variant">
            {{ __('Hola, :name (:role). Aquí verás los pedidos de :tenant en tiempo real.', ['name' => auth()->user()->name, 'role' => auth()->user()->role->label(), 'tenant' => $currentTenant->name]) }}
        </p>
    </x-card>
</x-layouts.admin>
