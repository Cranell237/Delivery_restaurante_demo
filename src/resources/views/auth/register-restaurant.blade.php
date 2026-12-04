{{-- Dominio central: /register = registro de restaurante (RF-TEN-02, HU-01) --}}
<x-guest-layout>
    <x-slot:title>{{ __('Registra tu restaurante') }}</x-slot:title>

    <p class="-mt-md font-body text-body-md text-on-surface-variant">{{ __('Configura tu tienda en menos de dos minutos.') }}</p>

    <x-restaurant-register-form />

    <x-slot:footer>
        {{ __('¿Ya tienes cuenta?') }}
        <a href="{{ route('login') }}" class="font-label text-label-lg text-primary hover:text-primary-hover hover:underline underline-offset-2">{{ __('Inicia sesión') }}</a>
    </x-slot:footer>
</x-guest-layout>
