@props(['hasError' => false])

{{-- Select con el estilo de los inputs de Stitch. Uso: <x-select name="role">…<option>…</x-select> --}}
<select @if ($hasError) aria-invalid="true" @endif {{ $attributes->class([
    'w-full min-h-[40px] px-md py-sm rounded-md bg-surface-container-lowest text-on-surface font-body text-body-md',
    'focus:outline-none focus:ring-2 transition-colors duration-state-change',
    'border border-danger focus:border-danger focus:ring-danger/20' => $hasError,
    'border border-outline focus:border-brand-orange focus:ring-brand-orange/20' => ! $hasError,
]) }}>
    {{ $slot }}
</select>
