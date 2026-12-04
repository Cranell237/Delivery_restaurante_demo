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
    {{-- Diseño Stitch: pantalla 02 (auth). Tarjeta centrada sobre fondo stone. --}}
    <body class="bg-background text-on-background font-body antialiased">
        <main class="min-h-screen flex flex-col items-center justify-center px-md py-xl">
            <div class="w-full max-w-md flex flex-col gap-lg">
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-xs font-label text-label-lg text-on-surface-variant hover:text-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange rounded-sm">
                        <x-icon name="arrow_back" class="text-[18px]" />
                        {{ __('Volver al inicio') }}
                    </a>
                </div>

                <div class="flex flex-col items-center gap-sm text-center">
                    <a href="{{ url('/') }}">
                        <x-application-logo class="w-12 h-12 shadow-sm rounded-full" />
                    </a>
                    {{-- En el subdominio se muestra el restaurante; en el dominio central, la plataforma --}}
                    <p class="font-headline text-title-lg text-on-surface">{{ $currentTenant?->name ?? config('app.name') }}</p>
                </div>

                <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg sm:p-xl shadow-sm flex flex-col gap-lg">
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
