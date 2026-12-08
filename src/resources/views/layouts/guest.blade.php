<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ $currentTenant?->name ?? config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    {{-- Diseño Stitch: pantalla 02 (auth). Tarjeta centrada sobre una foto a pantalla completa. --}}
    <body class="bg-on-surface text-on-background font-body antialiased">
        {{-- Foto de fondo fija + velo oscuro para que la tarjeta y los textos se lean bien --}}
        <div aria-hidden="true" class="fixed inset-0 -z-10">
            <img src="{{ asset('images/login-bg.jpg') }}" alt="" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/55"></div>
        </div>

        <main class="min-h-screen flex flex-col items-center justify-center px-md py-xl">
            <div class="w-full max-w-md flex flex-col gap-lg">
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-xs font-label text-label-lg text-white/85 hover:text-white transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange rounded-sm">
                        <x-icon name="arrow_back" class="text-[18px]" />
                        {{ __('Volver al inicio') }}
                    </a>
                </div>

                <div class="flex flex-col items-center gap-sm text-center">
                    <a href="{{ url('/') }}">
                        @if ($currentTenant?->logoUrl())
                            <img src="{{ $currentTenant->logoUrl() }}" alt="{{ __('Logo de :name', ['name' => $currentTenant->name]) }}" class="w-16 h-16 rounded-full object-cover shadow-md bg-surface-container-lowest">
                        @else
                            <x-application-logo class="w-12 h-12 shadow-sm rounded-full" />
                        @endif
                    </a>
                    {{-- En el subdominio se muestra el restaurante; en el dominio central, la plataforma --}}
                    <p class="font-headline text-title-lg text-white drop-shadow">{{ $currentTenant?->name ?? config('app.name') }}</p>
                </div>

                <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg sm:p-xl shadow-xl flex flex-col gap-lg">
                    @isset($title)
                        <header>
                            <h1 class="font-headline text-headline-md text-on-surface">{{ $title }}</h1>
                        </header>
                    @endisset

                    {{ $slot }}

                    @isset($footer)
                        <footer class="pt-md border-t border-outline-variant text-center font-body text-body-md text-on-surface-variant">
                            {{ $footer }}
                        </footer>
                    @endisset
                </section>
            </div>
        </main>
        @livewireScriptConfig
    </body>
</html>
