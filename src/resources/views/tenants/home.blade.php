{{-- Portada del restaurante en su subdominio. El menú público (Stitch 03) llega en la Fase 7. --}}
<x-guest-layout>
    <div class="flex flex-col items-center text-center gap-md">
        <div class="w-14 h-14 rounded-full bg-primary-tint text-brand-orange flex items-center justify-center">
            <x-icon name="restaurant_menu" class="text-[28px]" />
        </div>
        <div class="flex flex-col gap-xs">
            <h1 class="font-headline text-headline-md text-on-surface">{{ __('Bienvenido a :name', ['name' => $tenant->name]) }}</h1>
            <p class="font-body text-body-md text-on-surface-variant text-pretty">{{ __('Nuestro menú en línea estará disponible muy pronto.') }}</p>
        </div>

        @auth
            <p class="font-body text-body-md text-on-surface">{{ __('Hola, :name', ['name' => auth()->user()->name]) }}</p>
            <div class="w-full flex flex-col sm:flex-row gap-sm">
                <a href="{{ route('profile.edit') }}" class="flex-1 inline-flex items-center justify-center min-h-[40px] px-md py-sm rounded-md bg-surface-container-lowest text-on-surface border border-outline font-label text-label-lg hover:bg-surface-container-low transition-colors duration-state-change">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <x-primary-button class="w-full">{{ __('Log Out') }}</x-primary-button>
                </form>
            </div>
        @else
            <div class="w-full flex flex-col sm:flex-row gap-sm">
                <a href="{{ route('login') }}" class="flex-1 inline-flex items-center justify-center min-h-[40px] px-md py-sm rounded-md bg-surface-container-lowest text-on-surface border border-outline font-label text-label-lg hover:bg-surface-container-low transition-colors duration-state-change">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="flex-1 inline-flex items-center justify-center min-h-[40px] px-md py-sm rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover transition-colors duration-state-change">{{ __('Crear cuenta') }}</a>
            </div>
        @endauth
    </div>
</x-guest-layout>
