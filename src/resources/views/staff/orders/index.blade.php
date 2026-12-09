{{-- Historial de pedidos (RF-PED-09) --}}
<x-layouts.admin :title="__('Historial de pedidos')">
    <form method="GET" action="{{ route('orders.index') }}" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-md grid grid-cols-2 md:grid-cols-6 gap-sm items-end">
        <label class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-on-surface-variant">{{ __('Desde') }}</span>
            <x-text-input type="date" name="from" :value="$filters['from'] ?? ''" />
        </label>
        <label class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-on-surface-variant">{{ __('Hasta') }}</span>
            <x-text-input type="date" name="to" :value="$filters['to'] ?? ''" :has-error="$errors->has('to')" />
        </label>
        <label class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-on-surface-variant">{{ __('Estado') }}</span>
            <x-select name="status">
                <option value="">{{ __('Todos') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-select>
        </label>
        <label class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-on-surface-variant">{{ __('Tipo') }}</span>
            <x-select name="type">
                <option value="">{{ __('Todos') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-select>
        </label>
        <label class="flex flex-col gap-xs">
            <span class="font-label text-label-sm text-on-surface-variant">{{ __('Código') }}</span>
            <x-text-input type="search" name="code" :value="$filters['code'] ?? ''" placeholder="PIZ-000001" />
        </label>
        <div class="flex gap-sm col-span-2 md:col-span-1">
            <x-primary-button class="flex-1 justify-center">{{ __('Filtrar') }}</x-primary-button>
            @if (array_filter($filters))
                <a href="{{ route('orders.index') }}" class="inline-flex items-center px-sm text-primary font-label text-label-lg hover:underline">{{ __('Limpiar') }}</a>
            @endif
        </div>
        @if ($errors->any())
            <div class="col-span-2 md:col-span-6"><x-input-error :messages="$errors->all()" /></div>
        @endif
    </form>

    <div class="mt-md bg-surface-container-lowest border border-outline-variant rounded-lg overflow-x-auto">
        <table class="w-full min-w-[720px] text-left">
            <thead class="bg-surface-container-low font-label text-label-sm text-on-surface-variant">
                <tr>
                    <th class="px-md py-sm">{{ __('Código') }}</th>
                    <th class="px-md py-sm">{{ __('Fecha') }}</th>
                    <th class="px-md py-sm">{{ __('Cliente') }}</th>
                    <th class="px-md py-sm">{{ __('Tipo') }}</th>
                    <th class="px-md py-sm">{{ __('Estado') }}</th>
                    <th class="px-md py-sm">{{ __('Pago') }}</th>
                    <th class="px-md py-sm text-right">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant font-body text-body-md">
                @forelse ($orders as $order)
                    <tr class="hover:bg-surface-container-low">
                        <td class="px-md py-sm">
                            <a href="{{ route('orders.board', ['order' => $order->id]) }}" class="font-label text-label-lg text-primary hover:underline tabular-nums">{{ $order->code }}</a>
                        </td>
                        <td class="px-md py-sm tabular-nums whitespace-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-md py-sm">{{ $order->customer_name }}</td>
                        <td class="px-md py-sm">{{ $order->type->label() }}</td>
                        <td class="px-md py-sm"><span class="px-sm py-xs rounded-full font-label text-label-sm whitespace-nowrap {{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                        <td class="px-md py-sm">
                            @if ($order->payment)
                                <x-badge :tone="$order->payment->status->tone()">{{ $order->payment->method->label() }} · {{ $order->payment->status->label() }}</x-badge>
                            @endif
                        </td>
                        <td class="px-md py-sm text-right tabular-nums whitespace-nowrap">
                            {{ $currentTenant->money($order->total) }}
                            @if ($order->status === \App\Enums\OrderStatus::Delivered)
                                <a href="{{ route('orders.receipt', $order) }}" title="{{ __('Descargar comprobante (PDF)') }}" aria-label="{{ __('Descargar comprobante (PDF) de :code', ['code' => $order->code]) }}" class="ml-xs inline-flex align-middle text-primary hover:opacity-80">
                                    <x-icon name="picture_as_pdf" class="text-[20px]" />
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-md py-xl text-center text-on-surface-variant">{{ __('No hay pedidos con esos filtros.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-md">{{ $orders->links() }}</div>
</x-layouts.admin>
