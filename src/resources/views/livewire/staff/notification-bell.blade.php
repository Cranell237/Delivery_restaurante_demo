<div wire:poll.{{ $pollSeconds }}s class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
            class="relative p-xs rounded-md hover:bg-surface-container-low"
            aria-label="{{ trans_choice('{0} Notificaciones|{1} 1 notificación sin leer|[2,*] :count notificaciones sin leer', $unread, ['count' => $unread]) }}">
        <x-icon name="notifications" class="text-[24px] text-on-surface-variant" />
        @if ($unread > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-danger text-on-primary font-label text-[11px] leading-[18px] text-center tabular-nums">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-xs w-80 max-w-[calc(100vw-2rem)] z-40 bg-surface-container-lowest border border-outline-variant rounded-md shadow-lg">
        <div class="px-md py-sm border-b border-outline-variant flex items-center justify-between gap-sm">
            <span class="font-title text-label-lg text-on-surface">{{ __('Pedidos nuevos') }}</span>
            @if ($unread > 0)
                <button type="button" wire:click="readAll" class="font-label text-label-sm text-primary hover:underline">{{ __('Marcar todo como leído') }}</button>
            @endif
        </div>
        <ul class="max-h-96 overflow-y-auto divide-y divide-outline-variant">
            @forelse ($items as $item)
                <li wire:key="notification-{{ $item->id }}">
                    <button type="button" wire:click="open('{{ $item->id }}')" class="w-full text-left px-md py-sm hover:bg-surface-container-low flex items-start gap-sm">
                        <x-icon :name="($item->data['type'] ?? '') === 'pickup' ? 'shopping_bag' : 'two_wheeler'" class="text-[20px] text-brand-orange mt-0.5" />
                        <span class="flex-1 min-w-0">
                            <span class="block font-label text-label-lg text-on-surface tabular-nums">{{ $item->data['code'] ?? '' }} · {{ $item->data['total'] ?? '' }}</span>
                            <span class="block font-body text-label-sm text-on-surface-variant truncate">{{ $item->data['customer'] ?? '' }} · {{ $item->created_at->locale(app()->getLocale())->diffForHumans() }}</span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="px-md py-lg text-center font-body text-body-sm text-on-surface-variant">{{ __('No tienes avisos pendientes.') }}</li>
            @endforelse
        </ul>
    </div>
</div>
