<x-guest-layout>
    <x-slot:title>{{ __('Crear cuenta') }}</x-slot:title>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-md">
        @csrf

        <div class="flex flex-col gap-xs">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" :has-error="$errors->has('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" :has-error="$errors->has('email')" placeholder="cliente@correo.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="phone" :value="__('Teléfono')" />
            <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" :has-error="$errors->has('phone')" placeholder="0991234567" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" :has-error="$errors->has('password')" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" :has-error="$errors->has('password_confirmation')" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full mt-xs">{{ __('Registrarme') }}</x-primary-button>
    </form>

    <x-slot:footer>
        {{ __('¿Ya tienes cuenta?') }}
        <a href="{{ route('login') }}" class="font-label text-label-lg text-primary hover:text-primary-hover hover:underline underline-offset-2">{{ __('Inicia sesión') }}</a>
    </x-slot:footer>
</x-guest-layout>
