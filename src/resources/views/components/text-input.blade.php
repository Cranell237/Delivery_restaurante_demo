@props(['disabled' => false, 'hasError' => false])

{{-- Input con el estilo de Stitch. hasError pinta el borde rojo y marca aria-invalid. --}}
<input @disabled($disabled) @if ($hasError) aria-invalid="true" @endif {{ $attributes->class([
    'w-full min-h-[40px] px-md py-sm rounded-md bg-surface-container-lowest text-on-surface font-body text-body-md',
    'placeholder:text-on-surface-variant/60 focus:outline-none focus:ring-2 transition-colors duration-state-change',
    'disabled:bg-surface-container-low disabled:text-on-surface-variant disabled:cursor-not-allowed',
    'border border-danger focus:border-danger focus:ring-danger/20' => $hasError,
    'border border-outline focus:border-brand-orange focus:ring-brand-orange/20' => ! $hasError,
]) }}>
