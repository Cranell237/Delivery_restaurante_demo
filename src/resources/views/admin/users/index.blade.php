{{-- Usuarios del personal — Stitch 16 (RF-AUT-05, RF-AUT-06, RN-61, RN-62) --}}
<x-layouts.admin :title="__('Usuarios del personal')">
    <x-slot:actions>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-xs min-h-[36px] px-md rounded-md bg-primary text-on-primary font-label text-label-lg hover:bg-primary-hover">
            <x-icon name="person_add" class="text-[18px]" />
            {{ __('Nuevo usuario') }}
        </a>
    </x-slot:actions>

    <div class="flex flex-col gap-md">
        <x-alert type="info">{{ __('Debe existir al menos un administrador activo. Los usuarios no se borran: se desactivan para conservar su historial.') }}</x-alert>

        <nav class="flex flex-wrap gap-sm" aria-label="{{ __('Filtrar por rol') }}">
            @foreach (['' => __('Todos'), 'admin' => __('Administradores'), 'staff' => __('Operadores'), 'courier' => __('Repartidores')] as $value => $label)
                @php $active = (string) request('role') === $value; @endphp
                <a href="{{ route('admin.users.index', array_filter(['role' => $value])) }}" @class([
                    'px-md py-xs rounded-full border font-label text-label-sm',
                    'bg-primary-tint border-primary text-primary' => $active,
                    'border-outline-variant text-on-surface-variant hover:bg-surface-container-low' => ! $active,
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        <section class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-outline-variant font-label text-label-sm text-on-surface-variant">
                        <th class="px-md py-sm">{{ __('Usuario') }}</th>
                        <th class="px-md py-sm hidden md:table-cell">{{ __('Correo') }}</th>
                        <th class="px-md py-sm">{{ __('Rol') }}</th>
                        <th class="px-md py-sm hidden lg:table-cell">{{ __('Teléfono') }}</th>
                        <th class="px-md py-sm">{{ __('Estado') }}</th>
                        <th class="px-md py-sm text-right">{{ __('Acciones') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @foreach ($users as $staff)
                        @php $canToggle = $staff->is_active ? auth()->user()->can('deactivate', $staff) : true; @endphp
                        <tr @class(['opacity-60' => ! $staff->is_active])>
                            <td class="px-md py-sm">
                                <div class="flex items-center gap-sm">
                                    <span class="w-9 h-9 rounded-full bg-primary-tint text-primary font-label text-label-sm flex items-center justify-center shrink-0" aria-hidden="true">
                                        {{ str($staff->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-label text-label-lg text-on-surface truncate">{{ $staff->name }}</p>
                                        <p class="md:hidden font-body text-body-sm text-on-surface-variant truncate">{{ $staff->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-md py-sm hidden md:table-cell font-body text-body-md text-on-surface-variant">{{ $staff->email }}</td>
                            <td class="px-md py-sm">
                                <x-badge :tone="match ($staff->role->value) { 'admin' => 'primary', 'courier' => 'info', default => 'neutral' }">{{ $staff->role->label() }}</x-badge>
                            </td>
                            <td class="px-md py-sm hidden lg:table-cell font-body text-body-md text-on-surface-variant tabular-nums">{{ $staff->phone ?? '—' }}</td>
                            <td class="px-md py-sm">
                                <form method="POST" action="{{ route('admin.users.status', $staff) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" role="switch" aria-checked="{{ $staff->is_active ? 'true' : 'false' }}"
                                        aria-label="{{ __('Activo: :name', ['name' => $staff->name]) }}"
                                        @disabled(! $canToggle)
                                        title="{{ $canToggle ? ($staff->is_active ? __('Desactivar') : __('Activar')) : __('Último administrador activo') }}"
                                        @class(['w-10 h-5 rounded-full relative inline-flex items-center p-0.5 transition-colors disabled:cursor-not-allowed disabled:opacity-60', 'bg-success justify-end' => $staff->is_active, 'bg-outline justify-start' => ! $staff->is_active])>
                                        <span class="w-4 h-4 rounded-full bg-surface-container-lowest shadow"></span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-md py-sm text-right">
                                <a href="{{ route('admin.users.edit', $staff) }}" class="inline-flex p-xs rounded-md text-on-surface-variant hover:text-primary" aria-label="{{ __('Editar :name', ['name' => $staff->name]) }}">
                                    <x-icon name="edit" class="text-[20px]" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{ $users->links() }}
    </div>
</x-layouts.admin>
