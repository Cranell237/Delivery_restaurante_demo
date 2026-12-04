{{-- Formulario de registro de restaurante (Stitch 01). Se usa en el landing y en /register del dominio central. --}}
<form method="POST" action="{{ route('register') }}" class="flex flex-col gap-md"
      x-data="{
          restaurant: @js(old('restaurant_name', '')),
          get slug() {
              return this.restaurant.normalize('NFD').replace(/[̀-ͯ]/g, '')
                  .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'tu-restaurante';
          },
      }">
    @csrf

    <div class="flex flex-col gap-xs">
        <x-input-label for="restaurant_name" :value="__('Nombre del restaurante')" />
        <x-text-input id="restaurant_name" type="text" name="restaurant_name" x-model="restaurant" :value="old('restaurant_name')" :has-error="$errors->has('restaurant_name')" placeholder="Pizzería Don Mario" aria-describedby="store-url-hint" required autocomplete="organization" />
        <p id="store-url-hint" class="font-body text-label-sm text-on-surface-variant">
            {{ __('Tu tienda estará en:') }}
            <span class="font-medium text-on-surface" x-text="slug + '.{{ config('app.central_domain') }}'">tu-restaurante.{{ config('app.central_domain') }}</span>
        </p>
        <x-input-error :messages="$errors->get('restaurant_name')" />
    </div>

    <div class="flex flex-col gap-xs">
        <x-input-label for="name" :value="__('Tu nombre')" />
        <x-text-input id="name" type="text" name="name" :value="old('name')" :has-error="$errors->has('name')" placeholder="Mario Rossi" required autocomplete="name" />
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div class="flex flex-col gap-xs">
        <x-input-label for="email" :value="__('Correo electrónico')" />
        <x-text-input id="email" type="email" name="email" :value="old('email')" :has-error="$errors->has('email')" placeholder="mario@pizzeriadonmario.com" required autocomplete="email" />
        <x-input-error :messages="$errors->get('email')" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
        <div class="flex flex-col gap-xs">
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" type="password" name="password" :has-error="$errors->has('password')" placeholder="••••••••" required autocomplete="new-password" />
        </div>
        <div class="flex flex-col gap-xs">
            <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" :has-error="$errors->has('password')" placeholder="••••••••" required autocomplete="new-password" />
        </div>
    </div>
    <x-input-error :messages="$errors->get('password')" class="-mt-sm" />

    <x-primary-button class="w-full mt-xs">{{ __('Crear restaurante') }}</x-primary-button>
</form>
