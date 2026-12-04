<x-guest-layout>
    <x-slot:title>{{ __('Confirm Password') }}</x-slot:title>

    <p class="font-body text-body-md text-on-surface-variant">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-md">
        @csrf

        <div class="flex flex-col gap-xs">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" :has-error="$errors->has('password')" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button class="w-full mt-xs">{{ __('Confirm') }}</x-primary-button>
    </form>
</x-guest-layout>
