{{-- Landing de la plataforma (dominio central) — Stitch 01 (RF-TEN-01, RF-TEN-02) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }} — {{ __('Tu restaurante, pedidos en línea en minutos') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-background text-on-background font-body antialiased">
<div class="min-h-screen flex flex-col">
    <header class="sticky top-0 z-30 bg-surface-container-lowest border-b border-outline-variant">
        <div class="max-w-7xl mx-auto px-md lg:px-lg h-16 flex items-center justify-between gap-md">
            <a href="{{ route('home') }}" class="flex items-center gap-sm shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange">
                <x-application-logo class="w-8 h-8 sm:w-9 sm:h-9" />
                <span class="font-headline text-title-md text-on-surface whitespace-nowrap">{{ config('app.name') }}</span>
            </a>
            <nav class="flex items-center gap-sm sm:gap-md shrink-0">
                <a href="{{ route('login') }}" class="font-label text-label-sm text-on-surface-variant hover:text-primary transition-colors duration-state-change px-xs sm:px-sm py-xs rounded-md whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange">
                    {{ __('Iniciar sesión') }}
                </a>
                <a href="#registro" class="inline-flex items-center justify-center min-h-[40px] px-sm sm:px-md py-sm rounded-md bg-primary text-on-primary font-label text-label-sm whitespace-nowrap hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change">
                    {{ __('Registra tu restaurante') }}
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{-- Hero --}}
        <section class="py-2xl lg:py-3xl border-b border-outline-variant bg-surface-container-lowest">
            <div class="max-w-7xl mx-auto px-md lg:px-lg grid grid-cols-1 lg:grid-cols-12 gap-xl items-center">
                <div class="lg:col-span-7 flex flex-col items-start gap-lg">
                    <h1 class="font-display text-display-lg-mobile lg:text-display-lg text-on-surface text-balance">
                        {{ __('Tu restaurante, pedidos en línea en minutos') }}
                    </h1>
                    <p class="font-body text-body-lg text-on-surface-variant max-w-prose text-pretty">
                        {{ __('Recibe pedidos a domicilio y para retirar, gestiona tu menú y sigue cada entrega desde un solo panel.') }}
                    </p>
                    <div class="flex flex-wrap items-center gap-md pt-xs">
                        <a href="#registro" class="inline-flex items-center justify-center gap-sm min-h-[40px] px-lg py-sm rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change shadow-sm">
                            {{ __('Crear mi tienda gratis') }}
                            <x-icon name="arrow_forward" class="text-[18px]" />
                        </a>
                        <a href="#como-funciona" class="inline-flex items-center justify-center min-h-[40px] px-lg py-sm rounded-md bg-surface-container-lowest text-on-surface border border-outline font-label text-label-lg hover:bg-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange transition-colors duration-state-change">
                            {{ __('Cómo funciona') }}
                        </a>
                    </div>
                </div>

                {{-- Maqueta de teléfono con el menú de un restaurante de ejemplo --}}
                <div class="lg:col-span-5 flex justify-center" aria-hidden="true">
                    <div class="w-full max-w-[320px] bg-on-surface rounded-xl p-sm shadow-sm border border-outline">
                        <div class="bg-background rounded-lg overflow-hidden border border-outline-variant flex flex-col">
                            <div class="bg-surface-container-lowest p-md border-b border-outline-variant flex items-center gap-sm">
                                <div class="w-10 h-10 rounded-full bg-brand-orange text-on-primary flex items-center justify-center shrink-0">
                                    <x-icon name="local_pizza" class="text-[20px]" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-title text-title-md text-on-surface">Pizzería Don Mario</p>
                                    <div class="flex items-center gap-xs">
                                        <x-badge tone="success">{{ __('Abierto') }}</x-badge>
                                        <span class="font-body text-label-sm text-on-surface-variant">30–45 min</span>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-surface-container-lowest px-md pt-sm border-b border-outline-variant flex items-center gap-md">
                                <span class="font-label text-label-sm text-primary border-b-2 border-primary pb-sm">{{ __('Pizzas') }}</span>
                                <span class="font-label text-label-sm text-on-surface-variant pb-sm">{{ __('Entradas') }}</span>
                                <span class="font-label text-label-sm text-on-surface-variant pb-sm">{{ __('Bebidas') }}</span>
                            </div>
                            <div class="p-md flex flex-col gap-sm">
                                @foreach ([['Pizza Margarita', 'Mozzarella y albahaca', '8.00'], ['Pizza Pepperoni', 'Pepperoni al horno', '9.50']] as [$product, $detail, $price])
                                    <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-sm flex items-center gap-sm shadow-sm">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-title text-label-lg text-on-surface">{{ $product }}</p>
                                            <p class="font-body text-label-sm text-on-surface-variant">{{ $detail }}</p>
                                            <p class="font-title text-label-lg text-on-surface tabular-nums mt-xs">$ {{ $price }}</p>
                                        </div>
                                        <div class="w-16 h-16 rounded-md bg-primary-tint text-brand-orange flex items-center justify-center shrink-0">
                                            <x-icon name="local_pizza" class="text-[32px]" />
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="p-md pt-xs">
                                <div class="w-full rounded-md bg-primary text-on-primary px-md py-sm flex items-center justify-between">
                                    <span class="font-label text-label-sm">{{ __('Ver carrito · 3 productos') }}</span>
                                    <span class="font-title text-label-lg tabular-nums">$ 21.50</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Cómo funciona --}}
        <section id="como-funciona" class="py-2xl lg:py-3xl">
            <div class="max-w-7xl mx-auto px-md lg:px-lg flex flex-col gap-xl">
                <div class="max-w-2xl">
                    <h2 class="font-headline text-headline-lg text-on-surface mb-sm">{{ __('Cómo funciona') }}</h2>
                    <p class="font-body text-body-lg text-on-surface-variant text-pretty">{{ __('Pon tu tienda en marcha sin conocimientos técnicos ni comisiones por pedido.') }}</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-lg items-stretch">
                    @foreach ([
                        ['storefront', __('Registra tu restaurante'), __('Crea tu cuenta en segundos y obtén tu propia dirección web lista para compartir con tus clientes.')],
                        ['menu_book', __('Arma tu menú'), __('Organiza categorías, agrega fotos, precios y grupos de extras como tamaños o ingredientes adicionales.')],
                        ['notifications_active', __('Recibe pedidos'), __('Acepta órdenes en tu tablero en vivo, asigna repartidores y mantén al cliente informado paso a paso.')],
                    ] as [$icon, $heading, $text])
                        <x-card class="flex flex-col gap-md h-full">
                            <div class="w-11 h-11 rounded-md bg-primary-tint text-brand-orange flex items-center justify-center shrink-0">
                                <x-icon :name="$icon" class="text-[24px]" />
                            </div>
                            <h3 class="font-title text-title-lg text-on-surface">{{ $heading }}</h3>
                            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ $text }}</p>
                        </x-card>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Funcionalidades --}}
        <section class="py-2xl lg:py-3xl bg-surface-container-low border-y border-outline-variant">
            <div class="max-w-7xl mx-auto px-md lg:px-lg flex flex-col gap-xl">
                <div class="max-w-2xl">
                    <h2 class="font-headline text-headline-lg text-on-surface mb-sm">{{ __('Todo lo que necesitas para vender en línea') }}</h2>
                    <p class="font-body text-body-lg text-on-surface-variant text-pretty">{{ __('Herramientas pensadas para restaurantes independientes, pizzerías y dark kitchens.') }}</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg items-stretch">
                    @foreach ([
                        ['restaurant_menu', __('Menú en línea'), __('Catálogo visual rápido desde el celular con categorías y control inmediato de agotados.')],
                        ['shopping_bag', __('Carrito y checkout'), __('Flujo de compra en un paso con direcciones guardadas, cálculo de vuelto en efectivo y retiro en local.')],
                        ['view_kanban', __('Tablero de pedidos en tiempo real'), __('Visualiza cada orden por estado desde Pendiente hasta Entregado.')],
                        ['two_wheeler', __('Repartidores'), __('Vista móvil dedicada para tu equipo de reparto con dirección, teléfono y monto a cobrar.')],
                        ['map', __('Zonas y costos de envío'), __('Configura tarifas, pedidos mínimos y tiempos estimados por cada zona de cobertura de tu ciudad.')],
                        ['bar_chart', __('Reportes de ventas'), __('Consulta ventas diarias, ticket promedio y productos más vendidos.')],
                    ] as [$icon, $heading, $text])
                        <x-card class="flex flex-col gap-sm h-full">
                            <div class="w-10 h-10 rounded-md bg-primary-tint text-brand-orange flex items-center justify-center mb-xs">
                                <x-icon :name="$icon" class="text-[22px]" />
                            </div>
                            <h3 class="font-title text-title-md text-on-surface">{{ $heading }}</h3>
                            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ $text }}</p>
                        </x-card>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Registro del restaurante --}}
        <section id="registro" class="py-2xl lg:py-3xl scroll-mt-16">
            <div class="max-w-xl mx-auto px-md lg:px-lg">
                <x-card class="lg:p-xl flex flex-col gap-lg">
                    <div class="text-center flex flex-col gap-xs">
                        <h2 class="font-headline text-headline-md text-on-surface">{{ __('Registra tu restaurante') }}</h2>
                        <p class="font-body text-body-md text-on-surface-variant">{{ __('Configura tu tienda en menos de dos minutos.') }}</p>
                    </div>

                    <x-restaurant-register-form />

                    <p class="text-center font-body text-body-md text-on-surface-variant">
                        {{ __('¿Ya tienes cuenta?') }}
                        <a href="{{ route('login') }}" class="font-label text-label-lg text-primary hover:text-primary-hover underline-offset-2 hover:underline">{{ __('Inicia sesión') }}</a>
                    </p>
                </x-card>
            </div>
        </section>
    </main>

    <footer class="bg-surface-container-lowest border-t border-outline-variant py-lg">
        <div class="max-w-7xl mx-auto px-md lg:px-lg flex flex-col sm:flex-row items-center justify-between gap-sm">
            <p class="font-body text-body-md text-on-surface-variant">© {{ now()->year }} {{ config('app.name') }}</p>
            <p class="font-body text-label-sm text-on-surface-variant">{{ __('Pedidos en línea para restaurantes') }}</p>
        </div>
    </footer>
</div>
@livewireScriptConfig
</body>
</html>
