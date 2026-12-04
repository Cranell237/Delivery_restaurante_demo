@props(['label' => null])

<label class="inline-flex items-center gap-sm cursor-pointer">
    <input type="checkbox" {{ $attributes->merge(['class' => 'w-4 h-4 rounded-sm border-outline text-primary focus:ring-brand-orange']) }}>
    @if ($label)
        <span class="font-body text-body-md text-on-surface-variant">{{ $label }}</span>
    @endif
</label>
