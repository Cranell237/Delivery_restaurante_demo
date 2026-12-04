{{-- Restaurante inactivo — Stitch 02 "restaurante no disponible" (RF-TEN-04) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Restaurante no disponible') }} · {{ $tenant->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="bg-background text-on-background font-body antialiased">
    <main class="min-h-screen flex flex-col items-center justify-center px-md py-xl">
        <div class="w-full max-w-md flex flex-col gap-lg">
            <div class="flex flex-col items-center gap-sm text-center">
                <x-application-logo class="w-12 h-12 shadow-sm rounded-full" />
                <p class="font-headline text-title-lg text-on-surface">{{ $tenant->name }}</p>
            </div>

            <section class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg sm:p-xl shadow-sm flex flex-col items-center text-center gap-lg">
                <div class="w-14 h-14 rounded-full bg-surface-container-low text-on-surface-variant flex items-center justify-center">
                    <x-icon name="schedule" class="text-[28px]" />
                </div>
                <div class="flex flex-col gap-xs">
                    <h1 class="font-headline text-headline-md text-on-surface">{{ __('Restaurante no disponible') }}</h1>
                    <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ __('Este restaurante no está recibiendo pedidos en este momento.') }}</p>
                </div>
                <a href="{{ request()->getScheme().'://'.config('app.central_domain').(in_array(request()->getPort(), [80, 443]) ? '' : ':'.request()->getPort()) }}" class="w-full inline-flex items-center justify-center min-h-[40px] px-md py-sm rounded-md bg-surface-container-lowest text-on-surface border border-outline font-label text-label-lg hover:bg-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-offset-2 transition-colors duration-state-change">
                    {{ __('Volver') }}
                </a>
            </section>
        </div>
    </main>
</body>
</html>
