{{-- Dashboard del restaurante — Stitch 09 (RF-DSH-01…04, HU-09) --}}
@php
    use App\Enums\OrderStatus;

    $tenant = $currentTenant;
    $rangeLabels = ['today' => __('Hoy'), '7d' => __('7 días'), '30d' => __('30 días')];
    $periodLabel = $range === 'today' ? __('hoy') : __('en :n', ['n' => $rangeLabels[$range]]);
    $maxStatus = max(1, $byStatus->max('count') ?? 0);
    $maxDay = max(0.01, (float) $dailySales->max(fn ($d) => (float) $d['amount']));
    $today = now()->toDateString();
    $isLong = $dailySales->count() > 7;
    // Barras con el tono fuerte de los colores de estado de CLAUDE.md.
    $barColor = fn (OrderStatus $s) => match ($s) {
        OrderStatus::Pending => 'bg-amber-500',
        OrderStatus::Accepted => 'bg-sky-500',
        OrderStatus::Preparing => 'bg-indigo-500',
        OrderStatus::Ready => 'bg-violet-500',
        OrderStatus::OnTheWay => 'bg-blue-500',
        OrderStatus::Delivered => 'bg-green-600',
        OrderStatus::Rejected => 'bg-red-500',
        OrderStatus::Cancelled => 'bg-stone-400',
        OrderStatus::Failed => 'bg-rose-500',
    };
@endphp
<x-layouts.admin :title="__('Dashboard')">
    <div class="flex flex-col gap-lg">
        {{-- Rango --}}
        <nav class="inline-flex self-start rounded-md border border-outline bg-surface-container-lowest p-xs gap-xs" aria-label="{{ __('Período') }}">
            @foreach ($rangeLabels as $key => $label)
                <a href="{{ route('admin.dashboard', $key === 'today' ? [] : ['range' => $key]) }}" @if ($range === $key) aria-current="page" @endif @class([
                    'px-md py-xs rounded-sm font-label text-label-sm',
                    'bg-primary text-on-primary' => $range === $key,
                    'text-on-surface-variant hover:bg-surface-container-low' => $range !== $key,
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        {{-- KPIs (RF-DSH-01) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-md">
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-xs">
                <span class="font-label text-label-sm text-on-surface-variant">{{ __('Pedidos :p', ['p' => $periodLabel]) }}</span>
                <span class="font-headline text-headline-lg text-on-surface tabular-nums whitespace-nowrap" data-metric="orders">{{ $summary['orders'] }}</span>
            </article>
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-xs">
                <span class="font-label text-label-sm text-on-surface-variant">{{ __('Ventas :p', ['p' => $periodLabel]) }}</span>
                <span class="font-headline text-headline-lg text-on-surface tabular-nums whitespace-nowrap" data-metric="sales">{{ $tenant->money($summary['sales']) }}</span>
            </article>
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-xs">
                <span class="font-label text-label-sm text-on-surface-variant">{{ __('Ticket promedio') }}</span>
                <span class="font-headline text-headline-lg text-on-surface tabular-nums whitespace-nowrap" data-metric="average">{{ $tenant->money($summary['average']) }}</span>
            </article>
            <a href="{{ route('orders.board') }}" class="bg-warning-tint border border-warning/30 rounded-lg p-lg shadow-sm flex flex-col gap-xs hover:shadow-md">
                <span class="font-label text-label-sm text-on-warning-tint">{{ __('Pedidos pendientes ahora') }}</span>
                <span class="font-headline text-headline-lg text-on-warning-tint tabular-nums whitespace-nowrap" data-metric="pending">{{ $summary['pending'] }}</span>
            </a>
        </section>
        <p class="-mt-sm font-body text-body-sm text-on-surface-variant">{{ __('Las ventas no incluyen pedidos rechazados, cancelados ni fallidos.') }}</p>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-lg">
            {{-- Pedidos por estado --}}
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-md">
                <h2 class="font-title text-title-md text-on-surface">{{ __('Pedidos por estado') }}</h2>
                @forelse ($byStatus as $row)
                    <div class="flex flex-col gap-xs">
                        <div class="flex justify-between font-label text-label-sm">
                            <span class="text-on-surface">{{ $row['status']->label() }}</span>
                            <span class="text-on-surface-variant tabular-nums">{{ $row['count'] }}</span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-surface-container-low overflow-hidden">
                            <div class="h-full rounded-full {{ $barColor($row['status']) }}" style="width: {{ round($row['count'] / $maxStatus * 100, 1) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="font-body text-body-md text-on-surface-variant">{{ __('Todavía no hay pedidos en este período.') }}</p>
                @endforelse
            </article>

            {{-- Ventas por día (RF-DSH-03) --}}
            <article class="bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-md">
                <h2 class="font-title text-title-md text-on-surface">{{ __('Ventas últimos :n días', ['n' => $dailySales->count()]) }}</h2>
                <div class="flex-1 min-h-[180px] flex items-end {{ $isLong ? 'gap-0.5' : 'gap-sm' }} pt-md" role="img"
                     aria-label="{{ $dailySales->map(fn ($d) => $d['date']->format('d/m').': '.$tenant->money($d['amount']))->implode(', ') }}">
                    @foreach ($dailySales as $i => $day)
                        @php $isToday = $day['date']->toDateString() === $today; @endphp
                        <div class="flex-1 min-w-0 flex flex-col items-center gap-xs h-full justify-end" title="{{ $day['date']->format('d/m') }} · {{ $tenant->money($day['amount']) }}">
                            <div @class([
                                'w-full rounded-t-sm',
                                'bg-primary' => $isToday,
                                'bg-primary-tint border border-brand-orange/30' => ! $isToday,
                            ]) style="height: {{ max(2, round((float) $day['amount'] / $maxDay * 160)) }}px"></div>
                            <span @class(['font-label text-label-sm', 'text-on-surface' => $isToday, 'text-on-surface-variant' => ! $isToday, 'invisible' => $isLong && ! $isToday && $i % 5 !== 0])>
                                {{ $isToday ? __('Hoy') : ($isLong ? $day['date']->format('d') : str($day['date']->locale(app()->getLocale())->translatedFormat('D'))->ucfirst()->rtrim('.')) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
            {{-- Top 5 (RF-DSH-02) --}}
            <article class="lg:col-span-8 bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-md">
                <h2 class="font-title text-title-md text-on-surface">{{ __('Top 5 productos') }}</h2>
                @if ($topProducts->isEmpty())
                    <p class="font-body text-body-md text-on-surface-variant">{{ __('Todavía no hay ventas en este período.') }}</p>
                @else
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant text-on-surface-variant font-label text-label-sm">
                                <th class="py-sm">{{ __('Producto') }}</th>
                                <th class="py-sm text-right">{{ __('Unidades') }}</th>
                                <th class="py-sm text-right">{{ __('Ingresos') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant font-body text-body-md">
                            @foreach ($topProducts as $product)
                                <tr>
                                    <td class="py-sm text-on-surface">{{ $product->product_name }}</td>
                                    <td class="py-sm text-right tabular-nums text-on-surface-variant">{{ $product->units }}</td>
                                    <td class="py-sm text-right tabular-nums text-on-surface">{{ $tenant->money($product->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </article>

            {{-- Tiempos promedio (RF-DSH-04) --}}
            <article class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-lg p-lg shadow-sm flex flex-col gap-md">
                <h2 class="font-title text-title-md text-on-surface">{{ __('Tiempos promedio') }}</h2>
                <div class="flex flex-col gap-md pt-xs">
                    @foreach (['prep' => __('Preparación'), 'delivery' => __('Entrega')] as $key => $label)
                        <div class="p-md rounded-md bg-surface-container-low border border-outline-variant flex items-center justify-between">
                            <span class="font-body text-body-md text-on-surface-variant">{{ $label }}</span>
                            <span class="font-headline text-title-lg text-on-surface tabular-nums">{{ $times[$key] !== null ? __(':n min', ['n' => $times[$key]]) : '—' }}</span>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>
    </div>
</x-layouts.admin>
