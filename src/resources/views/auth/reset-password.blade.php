<x-guest-layout>
    <x-slot:title>{{ __('Reset Password') }}</x-slot:title>

    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-md">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="flex flex-col gap-xs">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" :has-error="$errors->has('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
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

        <x-primary-button class="w-full mt-xs">{{ __('Reset Password') }}</x-primary-button>
    </form>
</x-guest-layout>
