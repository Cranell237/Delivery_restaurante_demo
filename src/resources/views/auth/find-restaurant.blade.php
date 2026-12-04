{{-- Dominio central: /login pide el subdominio del restaurante y redirige a su login --}}
<x-guest-layout>
    <x-slot:title>{{ __('Inicia sesión') }}</x-slot:title>

    <p class="-mt-md font-body text-body-md text-on-surface-variant">{{ __('Cada restaurante tiene su propia dirección. Escríbela para continuar.') }}</p>

    <form method="POST" action="{{ route('tenants.find') }}" class="flex flex-col gap-md">
        @csrf

        <div class="flex flex-col gap-xs">
            <x-input-label for="slug" :value="__('Dirección de tu restaurante')" />
            <div class="flex items-stretch">
                <x-text-input id="slug" type="text" name="slug" :value="old('slug')" :has-error="$errors->has('slug')" class="rounded-r-none" placeholder="pizzeria" required autofocus autocapitalize="none" />
                <span class="inline-flex items-center px-sm rounded-r-md border border-l-0 border-outline bg-surface-container-low font-body text-body-md text-on-surface-variant whitespace-nowrap">.{{ config('app.central_domain') }}</span>
            </div>
            <x-input-error :messages="$errors->get('slug')" />
        </div>

        <x-primary-button class="w-full mt-xs">
            {{ __('Continuar') }}
            <x-icon name="arrow_forward" class="text-[18px]" />
        </x-primary-button>
    </form>

    <x-slot:footer>
        {{ __('¿Aún no tienes restaurante?') }}
        <a href="{{ route('register') }}" class="font-label text-label-lg text-primary hover:text-primary-hover hover:underline underline-offset-2">{{ __('Regístralo gratis') }}</a>
    </x-slot:footer>
</x-guest-layout>
