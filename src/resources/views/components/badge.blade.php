@props(['tone' => 'neutral'])

{{-- Píldora de estado. Tonos genéricos; los 9 colores de pedido vendrán de OrderStatus::color(). --}}
@php
    $tones = [
        'neutral' => 'bg-surface-container text-on-surface',
        'primary' => 'bg-primary-tint text-on-primary-tint',
        'success' => 'bg-success-tint text-on-success-tint',
        'warning' => 'bg-warning-tint text-on-warning-tint',
        'danger' => 'bg-danger-tint text-on-danger-tint',
        'info' => 'bg-info-tint text-on-info-tint',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-xs px-sm py-xs rounded-full font-label text-label-sm', $tones[$tone] ?? $tone]) }}>
    {{ $slot }}
</span>
