@props(['title' => null, 'back' => false])

{{-- Tienda del restaurante (lado cliente) — barra superior de Stitch 03 / 06 --}}
@php
    $tenant = $currentTenant;
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $tenant->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-background text-on-background font-body antialiased">
<div class="min-h-screen flex flex-col">
    <header class="bg-surface-container-lowest border-b border-outline-variant">
        <div class="max-w-7xl mx-auto px-md lg:px-lg min-h-16 py-sm flex items-center justify-between gap-md">
            @if ($back)
                <a href="{{ route('home') }}" class="inline-flex items-center gap-xs font-label text-label-lg text-on-surface-variant hover:text-on-surface shrink-0" aria-label="{{ __('Volver al menú') }}">
                    <x-icon name="arrow_back" class="text-[20px]" />
                    <span class="hidden sm:inline">{{ __('Volver al menú') }}</span>
                </a>
            @endif

            <a href="{{ route('home') }}" class="flex items-center gap-sm min-w-0">
                @if ($tenant->logoUrl())
                    <img src="{{ $tenant->logoUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover shrink-0">
                @else
                    <span class="w-9 h-9 rounded-full bg-brand-orange text-on-primary flex items-center justify-center shrink-0"><x-icon name="restaurant" class="text-[20px]" /></span>
                @endif
                <span class="font-headline text-title-md text-on-surface truncate">{{ $tenant->name }}</span>
            </a>

            <nav class="flex items-center gap-md font-label text-label-sm" x-data="{ open: false }">
                @auth
                    @if ($user->role === \App\Enums\UserRole::Customer)
                        <a href="{{ route('orders.mine') }}" class="hidden sm:inline text-on-surface-variant hover:text-primary">{{ __('Mis pedidos') }}</a>
                        <a href="{{ route('addresses.index') }}" class="hidden sm:inline text-on-surface-variant hover:text-primary">{{ __('Mis direcciones') }}</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="hidden sm:inline text-on-surface-variant hover:text-primary">{{ __('Ir al panel') }}</a>
                    @endif
                    <div class="relative">
                        <button type="button" @click="open = !open" @click.outside="open = false" :aria-expanded="open" class="flex items-center gap-xs rounded-full hover:bg-surface-container-low pr-sm">
                            <span class="w-8 h-8 rounded-full bg-primary-tint text-primary flex items-center justify-center" aria-hidden="true">
                                {{ str($user->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                            </span>
                            <span class="hidden md:inline text-on-surface">{{ $user->name }}</span>
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-xs w-48 z-30 bg-surface-container-lowest border border-outline-variant rounded-md shadow-lg py-xs flex flex-col">
                            @if ($user->role === \App\Enums\UserRole::Customer)
                                <a href="{{ route('orders.mine') }}" class="px-md py-sm hover:bg-surface-container-low">{{ __('Mis pedidos') }}</a>
                                <a href="{{ route('addresses.index') }}" class="px-md py-sm hover:bg-surface-container-low">{{ __('Mis direcciones') }}</a>
                            @else
                                <a href="{{ route('dashboard') }}" class="px-md py-sm hover:bg-surface-container-low">{{ __('Ir al panel') }}</a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="px-md py-sm hover:bg-surface-container-low">{{ __('Mi perfil') }}</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-md py-sm hover:bg-surface-container-low text-danger">{{ __('Cerrar sesión') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-on-surface-variant hover:text-primary">{{ __('Iniciar sesión') }}</a>
                    <a href="{{ route('register') }}" class="inline-flex items-center min-h-[36px] px-md rounded-md bg-primary text-on-primary hover:bg-primary-hover">{{ __('Crear cuenta') }}</a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('status'))
        <div class="max-w-7xl w-full mx-auto px-md lg:px-lg pt-md">
            <x-alert type="success">{{ session('status') }}</x-alert>
        </div>
    @endif

    {{ $slot }}
</div>
@livewireScriptConfig
</body>
</html>
