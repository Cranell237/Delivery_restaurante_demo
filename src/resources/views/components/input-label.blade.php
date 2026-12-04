@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-label text-label-lg text-on-surface']) }}>
    {{ $value ?? $slot }}
</label>
