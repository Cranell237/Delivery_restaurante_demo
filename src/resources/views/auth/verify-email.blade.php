<x-guest-layout>
    <x-slot:title>{{ __('Verify Email Address') }}</x-slot:title>

    <p class="font-body text-body-md text-on-surface-variant">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-alert type="success">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </x-alert>
    @endif

    <div class="flex flex-col gap-sm">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">{{ __('Resend Verification Email') }}</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-secondary-button type="submit" class="w-full">{{ __('Log Out') }}</x-secondary-button>
        </form>
    </div>
</x-guest-layout>
