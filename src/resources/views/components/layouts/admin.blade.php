@props(['title' => null])

{{-- Panel del restaurante (admin/staff) — shell de Stitch 09/13/15/16: barra lateral + barra superior --}}
@php
    $user = auth()->user();
    $tenant = $currentTenant;
    $links = array_filter([
        ['admin.dashboard', 'monitoring', __('Dashboard'), $user->isAdmin(), ['admin.dashboard']],
        ['orders.board', 'view_kanban', __('Tablero de pedidos'), true, ['orders.board']],
        ['orders.index', 'history', __('Historial'), true, ['orders.index']],
        ['admin.menu.index', 'restaurant_menu', __('Menú'), $user->isAdmin(), ['admin.menu.*', 'admin.products.*', 'admin.categories.*']],
        ['admin.settings.edit', 'settings', __('Configuración'), $user->isAdmin(), ['admin.settings.*', 'admin.zones.*']],
        ['admin.users.index', 'group', __('Usuarios'), $user->isAdmin(), ['admin.users.*']],
    ], fn ($link) => $link[3]);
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
<div class="min-h-screen lg:flex" x-data="{ nav: false }">
    {{-- Barra lateral --}}
    <aside :class="nav ? 'block' : 'hidden'" class="lg:block lg:w-64 shrink-0 bg-surface-container-lowest border-b lg:border-b-0 lg:border-r border-outline-variant lg:min-h-screen lg:sticky lg:top-0 lg:h-screen">
        <div class="h-full flex flex-col justify-between">
            <div class="p-md flex flex-col gap-lg">
                <div class="hidden lg:flex items-center gap-sm">
                    @if ($tenant->logoUrl())
                        <img src="{{ $tenant->logoUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover shrink-0">
                    @else
                        <x-application-logo class="w-9 h-9 shrink-0" />
                    @endif
                    <span class="font-headline text-title-md text-on-surface">{{ $tenant->name }}</span>
                </div>

                {{-- RF-CFG-03: interruptor Abierto / Pausado (admin y staff) --}}
                <form method="POST" action="{{ route('admin.settings.pause') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" @class([
                        'w-full flex items-center justify-between px-sm py-xs rounded-md border font-label text-label-sm transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange',
                        'bg-success-tint border-success/30 text-on-success-tint' => ! $tenant->is_paused,
                        'bg-warning-tint border-warning/30 text-on-warning-tint' => $tenant->is_paused,
                    ]) title="{{ __('Cambiar') }}">
                        <span>{{ $tenant->is_paused ? __('Pausado') : __('Recibiendo pedidos') }}</span>
                        <span @class(['w-8 h-4 rounded-full relative inline-flex items-center p-0.5', 'bg-success justify-end' => ! $tenant->is_paused, 'bg-outline justify-start' => $tenant->is_paused])>
                            <span class="w-3 h-3 rounded-full bg-surface-container-lowest"></span>
                        </span>
                    </button>
                </form>

                <nav aria-label="{{ __('Panel administrativo') }}" class="flex flex-col gap-xs">
                    @foreach ($links as [$route, $icon, $label, $visible, $patterns])
                        @php $active = request()->routeIs(...$patterns); @endphp
                        <a href="{{ route($route) }}" @class([
                            'flex items-center gap-sm px-sm py-sm rounded-md font-label text-label-lg transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange',
                            'bg-primary-tint text-primary' => $active,
                            'text-on-surface-variant hover:bg-surface-container-low' => ! $active,
                        ]) @if ($active) aria-current="page" @endif>
                            <x-icon :name="$icon" class="text-[20px]" />
                            {{ $label }}
                        </a>
                    @endforeach
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-sm px-sm py-sm rounded-md font-label text-label-lg text-on-surface-variant hover:bg-surface-container-low">
                        <x-icon name="storefront" class="text-[20px]" />
                        {{ __('Ver mi tienda') }}
                    </a>
                </nav>
            </div>

            <div class="p-md border-t border-outline-variant flex flex-col gap-xs">
                <a href="{{ route('profile.edit') }}" class="font-label text-label-sm text-on-surface hover:text-primary">{{ $user->name }} · {{ $user->role->label() }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="font-label text-label-sm text-on-surface-variant hover:text-danger">{{ __('Cerrar sesión') }}</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="min-h-16 bg-surface-container-lowest border-b border-outline-variant px-md lg:px-lg py-sm flex items-center justify-between gap-md flex-wrap">
            <div class="flex items-center gap-sm">
                <button type="button" class="lg:hidden p-xs rounded-md hover:bg-surface-container-low" @click="nav = !nav" :aria-expanded="nav" aria-label="{{ __('Menú de navegación') }}">
                    <x-icon name="menu" class="text-[24px]" />
                </button>
                <h1 class="font-headline text-title-lg text-on-surface">{{ $title }}</h1>
            </div>

            <div class="flex items-center gap-sm flex-wrap">
                @if (session('status'))
                    <div role="status" class="inline-flex items-center gap-xs px-md py-xs rounded-md bg-success-tint border border-success/30 text-on-success-tint font-label text-label-sm">
                        <x-icon name="check_circle" class="text-[16px]" />
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div role="alert" class="inline-flex items-center gap-xs px-md py-xs rounded-md bg-danger-tint border border-danger/30 text-on-danger-tint font-label text-label-sm">
                        <x-icon name="error" class="text-[16px]" />
                        {{ session('error') }}
                    </div>
                @endif
                {{ $actions ?? '' }}
                <livewire:staff.notification-bell />
            </div>
        </header>

        <main class="flex-1 p-md lg:p-lg">
            {{ $slot }}
        </main>
    </div>
</div>
@livewireScriptConfig
</body>
</html>
