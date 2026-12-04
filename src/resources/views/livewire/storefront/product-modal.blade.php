<div>
    @if ($product)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center" x-data @keydown.escape.window="$wire.close()">
            <div class="absolute inset-0 bg-on-surface/50" wire:click="close" aria-hidden="true"></div>

            <div role="dialog" aria-modal="true" aria-labelledby="product-modal-title"
                 class="relative w-full sm:max-w-lg max-h-[92vh] bg-surface-container-lowest rounded-t-xl sm:rounded-lg shadow-xl flex flex-col overflow-hidden">
                <div class="relative shrink-0">
                    @if ($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-44 object-cover">
                    @else
                        <div class="w-full h-20 bg-surface-container"></div>
                    @endif
                    <button type="button" wire:click="close" aria-label="{{ __('Cerrar detalle del producto') }}"
                            class="absolute top-sm right-sm w-9 h-9 rounded-full bg-surface-container-lowest/90 shadow flex items-center justify-center hover:bg-surface-container-lowest">
                        <x-icon name="close" class="text-[20px]" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-lg flex flex-col gap-lg">
                    <header class="flex flex-col gap-xs">
                        <div class="flex items-start justify-between gap-md">
                            <h2 id="product-modal-title" class="font-headline text-title-lg text-on-surface">{{ $product->name }}</h2>
                            <span class="font-title text-title-md text-on-surface tabular-nums shrink-0">{{ $currentTenant->money($product->price) }}</span>
                        </div>
                        @if ($product->description)
                            <p class="font-body text-body-md text-on-surface-variant">{{ $product->description }}</p>
                        @endif
                    </header>

                    @error('choices')
                        <x-alert type="danger">{{ $message }}</x-alert>
                    @enderror

                    @foreach ($product->modifierGroups as $group)
                        @php $single = $group->max_select === 1; @endphp
                        <section class="flex flex-col gap-sm" wire:key="group-{{ $group->id }}">
                            <div class="flex items-center justify-between gap-sm">
                                <div>
                                    <h3 class="font-title text-title-md text-on-surface">{{ $group->name }}</h3>
                                    <p class="font-body text-body-sm text-on-surface-variant">
                                        {{ $single ? __('Elige 1') : ($group->min_select ? __('Elige entre :min y :max', ['min' => $group->min_select, 'max' => $group->max_select]) : __('Hasta :n', ['n' => $group->max_select])) }}
                                    </p>
                                </div>
                                <x-badge :tone="$group->isRequired() ? 'warning' : 'neutral'">{{ $group->isRequired() ? __('Obligatorio') : __('Opcional') }}</x-badge>
                            </div>
                            <div class="flex flex-col divide-y divide-outline-variant border border-outline-variant rounded-md">
                                @foreach ($group->options as $option)
                                    <label wire:key="option-{{ $option->id }}" @class(['flex items-center justify-between gap-sm px-md py-sm', 'cursor-pointer hover:bg-surface-container-low' => $option->is_available, 'opacity-50' => ! $option->is_available])>
                                        <span class="flex items-center gap-sm">
                                            @if ($single)
                                                <input type="radio" wire:model.live="choices.{{ $group->id }}" value="{{ $option->id }}" @disabled(! $option->is_available) class="w-4 h-4 border-outline text-primary focus:ring-brand-orange">
                                            @else
                                                <input type="checkbox" wire:model.live="choices.{{ $group->id }}" value="{{ $option->id }}" @disabled(! $option->is_available) class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-brand-orange">
                                            @endif
                                            <span class="font-body text-body-md text-on-surface">{{ $option->name }}</span>
                                            @unless ($option->is_available)<span class="font-label text-label-sm text-on-surface-variant">({{ __('agotado') }})</span>@endunless
                                        </span>
                                        <span class="font-body text-body-md text-on-surface-variant tabular-nums">+{{ $currentTenant->money($option->price) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </section>
                    @endforeach

                    <label class="flex flex-col gap-xs">
                        <span class="font-label text-label-lg text-on-surface">{{ __('Notas para la cocina') }}</span>
                        <textarea wire:model="notes" rows="2" maxlength="255" placeholder="{{ __('Ej.: sin cebolla') }}"
                                  class="w-full px-md py-sm rounded-md border border-outline bg-surface-container-lowest text-body-md focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none"></textarea>
                    </label>
                </div>

                <footer class="shrink-0 p-md border-t border-outline-variant flex items-center gap-md">
                    <div class="flex items-center gap-xs border border-outline rounded-md">
                        <button type="button" wire:click="decrement" aria-label="{{ __('Disminuir cantidad') }}" class="w-10 h-10 flex items-center justify-center hover:bg-surface-container-low rounded-l-md"><x-icon name="remove" class="text-[20px]" /></button>
                        <span class="w-6 text-center font-title text-title-md tabular-nums" aria-live="polite">{{ $quantity }}</span>
                        <button type="button" wire:click="increment" aria-label="{{ __('Aumentar cantidad') }}" class="w-10 h-10 flex items-center justify-center hover:bg-surface-container-low rounded-r-md"><x-icon name="add" class="text-[20px]" /></button>
                    </div>
                    <x-primary-button type="button" wire:click="add" wire:loading.attr="disabled" class="flex-1 justify-between">
                        <span>{{ __('Agregar') }}</span>
                        <span class="tabular-nums">{{ $currentTenant->money($total) }}</span>
                    </x-primary-button>
                </footer>
            </div>
        </div>
    @endif
</div>
