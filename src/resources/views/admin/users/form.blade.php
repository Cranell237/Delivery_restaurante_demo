{{-- Alta / edición de un usuario del personal (RF-AUT-05) --}}
@php $editing = $user->exists; @endphp
<x-layouts.admin :title="$editing ? __('Editar usuario') : __('Nuevo usuario')">
    <x-slot:actions>
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-xs font-label text-label-lg text-on-surface-variant hover:text-on-surface">
            <x-icon name="arrow_back" class="text-[18px]" />
            {{ __('Volver') }}
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}"
          class="max-w-2xl bg-surface-container-lowest border border-outline-variant rounded-lg p-lg flex flex-col gap-md">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <x-input-label for="name" :value="__('Nombre')" />
            <x-text-input id="name" name="name" class="mt-xs" :value="old('name', $user->name)" required autofocus :has-error="$errors->has('name')" />
            <x-input-error :messages="$errors->get('name')" class="mt-xs" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div>
                <x-input-label for="email" :value="__('Correo electrónico')" />
                <x-text-input id="email" name="email" type="email" class="mt-xs" :value="old('email', $user->email)" required :has-error="$errors->has('email')" />
                <x-input-error :messages="$errors->get('email')" class="mt-xs" />
            </div>
            <div>
                <x-input-label for="phone" :value="__('Teléfono (opcional)')" />
                <x-text-input id="phone" name="phone" class="mt-xs" :value="old('phone', $user->phone)" :has-error="$errors->has('phone')" />
                <x-input-error :messages="$errors->get('phone')" class="mt-xs" />
            </div>
        </div>

        <div>
            <x-input-label for="role" :value="__('Rol')" />
            <x-select id="role" name="role" class="mt-xs" :has-error="$errors->has('role')">
                @foreach ([\App\Enums\UserRole::Admin, \App\Enums\UserRole::Staff, \App\Enums\UserRole::Courier] as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('role')" class="mt-xs" />
            <p class="mt-xs font-body text-body-sm text-on-surface-variant">{{ __('Administrador: todo el panel · Operador: tablero de pedidos · Repartidor: sus entregas.') }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <div>
                <x-input-label for="password" :value="$editing ? __('Nueva contraseña (opcional)') : __('Contraseña')" />
                <x-text-input id="password" name="password" type="password" class="mt-xs" autocomplete="new-password" :required="! $editing" :has-error="$errors->has('password')" />
                <x-input-error :messages="$errors->get('password')" class="mt-xs" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
                <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-xs" autocomplete="new-password" />
            </div>
        </div>

        <div class="pt-md border-t border-outline-variant flex justify-end gap-sm">
            <a href="{{ route('admin.users.index') }}" class="font-label text-label-lg text-on-surface-variant hover:text-on-surface px-md self-center">{{ __('Cancelar') }}</a>
            <x-primary-button>{{ $editing ? __('Guardar cambios') : __('Crear usuario') }}</x-primary-button>
        </div>
    </form>
</x-layouts.admin>
