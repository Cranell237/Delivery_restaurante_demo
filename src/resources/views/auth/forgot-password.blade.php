<x-guest-layout>
    <x-slot:title>{{ __('Recuperar contraseña') }}</x-slot:title>

    <p class="font-body text-body-md text-on-surface-variant">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-md">
        @csrf

        <div class="flex flex-col gap-xs">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" :has-error="$errors->has('email')" placeholder="cliente@correo.com" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full mt-xs">{{ __('Email Password Reset Link') }}</x-primary-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="font-label text-label-lg text-primary hover:text-primary-hover hover:underline underline-offset-2">{{ __('Volver a iniciar sesión') }}</a>
    </x-slot:footer>
</x-guest-layout>
