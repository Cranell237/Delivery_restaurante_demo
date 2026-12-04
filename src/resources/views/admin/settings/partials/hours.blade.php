{{-- Pestaña 2: horario semanal con hasta dos turnos por día (RF-CFG-02) --}}
@php
    // Lunes primero; day_of_week: 0 = domingo … 6 = sábado.
    $days = [1 => __('Lunes'), 2 => __('Martes'), 3 => __('Miércoles'), 4 => __('Jueves'), 5 => __('Viernes'), 6 => __('Sábado'), 0 => __('Domingo')];
@endphp
<x-card>
    <form method="POST" action="{{ route('admin.settings.hours') }}" class="flex flex-col gap-md">
        @csrf
        @method('PUT')

        <p class="font-body text-body-md text-on-surface-variant">{{ __('Fuera de este horario el menú se puede ver, pero no se pueden hacer pedidos.') }}</p>

        <div class="divide-y divide-outline-variant">
            @foreach ($days as $day => $label)
                @php
                    $current = ($hours[$day] ?? collect())->values();
                    $open = (bool) old("days.$day.open", $current->isNotEmpty());
                    $shift = fn ($i, $field) => old("days.$day.shifts.$i.$field", isset($current[$i]) ? substr($current[$i]->$field, 0, 5) : '');
                @endphp
                <div class="py-sm flex flex-col sm:flex-row sm:items-start gap-sm" x-data="{ open: @js($open), second: @js(filled($shift(1, 'opens_at'))) }">
                    <div class="sm:w-40 flex items-center justify-between sm:justify-start gap-sm pt-xs">
                        <span class="w-24 font-label text-label-lg text-on-surface">{{ $label }}</span>
                        <input type="hidden" name="days[{{ $day }}][open]" value="0">
                        <x-checkbox name="days[{{ $day }}][open]" value="1" x-model="open" :checked="$open" :label="__('Abierto')" />
                    </div>

                    <div class="flex-1 flex flex-col gap-xs">
                        <span x-show="!open" class="self-start mt-xs px-sm py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label text-label-sm">{{ __('Cerrado') }}</span>
                        <template x-if="open">
                            <div class="flex flex-col gap-xs">
                                @foreach ([0, 1] as $i)
                                    <div class="flex items-center gap-sm flex-wrap" @if ($i === 1) x-show="second" @endif>
                                        <input type="time" name="days[{{ $day }}][shifts][{{ $i }}][opens_at]" value="{{ $shift($i, 'opens_at') }}" aria-label="{{ __('Abre') }}" class="min-h-[36px] px-sm rounded-md border border-outline bg-surface-container-lowest text-body-md tabular-nums focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none" @if ($i === 0) required @endif>
                                        <span aria-hidden="true">–</span>
                                        <input type="time" name="days[{{ $day }}][shifts][{{ $i }}][closes_at]" value="{{ $shift($i, 'closes_at') }}" aria-label="{{ __('Cierra') }}" class="min-h-[36px] px-sm rounded-md border border-outline bg-surface-container-lowest text-body-md tabular-nums focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none" @if ($i === 0) required @endif>
                                        @if ($i === 0)
                                            <button type="button" x-show="!second" @click="second = true" class="font-label text-label-sm text-primary hover:underline">{{ __('+ Agregar turno') }}</button>
                                        @else
                                            <button type="button" @click="second = false; $el.parentElement.querySelectorAll('input').forEach(i => i.value = '')" class="font-label text-label-sm text-on-surface-variant hover:text-danger">{{ __('Quitar') }}</button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </template>
                        <x-input-error :messages="$errors->get('days.'.$day)" />
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-end">
            <x-primary-button>{{ __('Guardar horario') }}</x-primary-button>
        </div>
    </form>
</x-card>
