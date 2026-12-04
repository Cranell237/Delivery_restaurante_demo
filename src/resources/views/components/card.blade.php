{{-- Tarjeta base: fondo blanco, borde stone y sombra suave --}}
<section {{ $attributes->merge(['class' => 'bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm']) }}>
    {{ $slot }}
</section>
