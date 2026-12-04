@props(['messages'])

@if ($messages)
    <ul role="alert" {{ $attributes->merge(['class' => 'font-body text-label-sm text-danger space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
