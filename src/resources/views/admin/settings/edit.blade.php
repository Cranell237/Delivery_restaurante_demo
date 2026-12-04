{{-- Configuración del restaurante — Stitch 15 (RF-CFG-01…07) --}}
<x-layouts.admin :title="__('Configuración')">
    @php
        $tabs = [
            'details' => __('Datos del restaurante'),
            'hours' => __('Horarios'),
            'zones' => __('Zonas de reparto'),
            'orders' => __('Pedidos y pagos'),
        ];
    @endphp

    <div class="max-w-4xl flex flex-col gap-lg">
        <nav class="-mx-md lg:mx-0 px-md lg:px-0 border-b border-outline-variant flex items-center gap-lg overflow-x-auto" aria-label="{{ __('Secciones') }}">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.settings.edit', ['tab' => $key]) }}" @class([
                    'py-md border-b-2 font-label text-label-lg whitespace-nowrap transition-colors duration-state-change',
                    'border-primary text-primary' => $tab === $key,
                    'border-transparent text-on-surface-variant hover:text-on-surface' => $tab !== $key,
                ]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @include('admin.settings.partials.'.$tab)
    </div>
</x-layouts.admin>
