<x-guest-layout>
    <x-slot:title>{{ __('Log in') }}</x-slot:title>

    @if (request()->boolean('registered'))
        <x-alert type="success">{{ __('¡Tu restaurante está listo! Inicia sesión con el correo y la contraseña que registraste.') }}</x-alert>
    @endif

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-md">
        @csrf

        <div class="flex flex-col gap-xs">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" :has-error="$errors->has('email')" placeholder="cliente@correo.com" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-xs">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" :has-error="$errors->has('password')" placeholder="••••••••" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between gap-sm flex-wrap">
            <x-checkbox id="remember_me" name="remember" :label="__('Remember me')" />

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="font-label text-label-sm text-primary hover:text-primary-hover hover:underline underline-offset-2 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-orange">{{ __('Forgot your password?') }}</a>
            @endif
        </div>

        <x-primary-button class="w-full mt-xs">{{ __('Log in') }}</x-primary-button>
    </form>

    @if (Route::has('register'))
        <x-slot:footer>
            {{ __('¿No tienes cuenta?') }}
            <a href="{{ route('register') }}" class="font-label text-label-lg text-primary hover:text-primary-hover hover:underline underline-offset-2">{{ __('Regístrate') }}</a>
        </x-slot:footer>
    @endif
</x-guest-layout>
