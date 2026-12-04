@props(['name', 'filled' => false])

{{-- Ícono Material Symbols (Outlined). Uso: <x-icon name="local_pizza" class="text-[24px]" /> --}}
<span aria-hidden="true" {{ $attributes->class(['material-symbols-outlined select-none', 'icon-filled' => $filled]) }}>{{ $name }}</span>
