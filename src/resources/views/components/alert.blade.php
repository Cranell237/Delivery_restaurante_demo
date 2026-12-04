@props(['type' => 'info'])

@php
    $styles = [
        'success' => ['bg-success-tint text-on-success-tint border-success/30', 'check_circle'],
        'warning' => ['bg-warning-tint text-on-warning-tint border-warning/30', 'warning'],
        'danger' => ['bg-danger-tint text-on-danger-tint border-danger/30', 'error'],
        'info' => ['bg-info-tint text-on-info-tint border-info/30', 'info'],
    ][$type] ?? ['bg-info-tint text-on-info-tint border-info/30', 'info'];
@endphp

<div role="{{ $type === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-sm p-md rounded-md border font-body text-body-md', $styles[0]]) }}>
    <x-icon :name="$styles[1]" class="text-[20px] shrink-0" />
    <div>{{ $slot }}</div>
</div>
