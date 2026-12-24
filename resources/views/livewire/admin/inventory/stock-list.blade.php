@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 active:scale-[.99] disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ';
    $money = fn($v) => '$' . number_format((float) $v, 2);
    $qty = fn($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $canWrite = (bool) $this->clientId;

    $state = fn($s) => $s->quantity <= 0
        ? ['out', __('Out of stock'), 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500']
        : ($s->quantity <= $s->min_quantity
            ? [
                'low',
                __('Low stock'),
                'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                'bg-amber-500',
            ]
            : [
                'ok',
                __('In stock'),
                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                'bg-emerald-500',
            ]);

    $tiles = [
        [
            '',
            __('Products in stock'),
            $stats['items'],
            'bi-boxes',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            '',
            __('Total units'),
            number_format($stats['units']),
            'bi-stack',
            'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
        ],
        [
            'low',
            __('Low stock'),
            $stats['low'],
            'bi-exclamation-triangle',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            'out',
            __('Out of stock'),
            $stats['out'],
            'bi-x-octagon',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        ],
    ];

    $levelOptions = [['id' => 'low', 'name_en' => __('Low stock')], ['id' => 'out', 'name_en' => __('Out of stock')]];

    $openingTotal = collect($items)->sum(
        fn($r) => (float) $r['quantity'] * (float) ($r['unit_cost'] === '' ? 0 : $r['unit_cost']),
    );
@endphp

<div class="space-y-6" x-data="{ toast: null, t: null, preview: null, closed: {} }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $canWrite ? __('Stock on hand by location. Received purchases add stock automatically.') : __('Stock overview across all clients.') }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <div
                class="hidden rounded-xl bg-white px-3.5 py-2 text-right shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:block">
                <span
                    class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Stock value') }}</span>
                <span
                    class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($stats['value']) }}</span>
            </div>
            @if ($canWrite)
                <button type="button" wire:click="openOpening" class="{{ $primary }}">
                    <i class="bi bi-plus-lg"></i> {{ __('Opening stock') }}
                </button>
            @endif
        </div>
    </div>

    {{-- Summary KPI Tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $k => [$key, $text, $value, $icon, $tone])
            <button type="button" wire:key="tile-{{ $k }}"
                @if ($k >= 2) wire:click="$set('level', '{{ $level === $key ? '' : $key }}')" @else disabled @endif
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $k >= 2 ? 'hover:-translate-y-0.5 hover:shadow-md hover:shadow-slate-900/5' : 'cursor-default' }}
                       {{ $key && $level === $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}">
                    <i class="bi {{ $icon }}"></i>
                </span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tabular-nums tracking-tight text-slate-900 dark:text-white">{{ $value }}</span>
                    <span
                        class="mt-1 block truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Main Table Card --}}
    <div
        class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Filters Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search product, variant, SKU or barcode…') }}" id="">
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap sm:items-center">
                <div class="sm:w-52">
                    <x-searchable-select wire:model.live="locationFilter" :options="$this->locations" :placeholder="__('All locations')" />
                </div>

                <div class="sm:w-44">
                    <x-searchable-select wire:model.live="level" :options="$levelOptions" :placeholder="__('All levels')" />
                </div>

                @if ($search !== '' || $locationFilter !== '' || $level !== '')
                    <button type="button"
                        wire:click="$set('search', ''); $set('locationFilter', ''); $set('level', '')"
                        class="col-span-2 inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-600 transition-all duration-200 hover:border-slate-300 hover:bg-slate-200 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400/30 active:scale-[0.98] dark:border-white/10 dark:bg-white/[0.06] dark:text-slate-300 dark:hover:border-white/20 dark:hover:bg-white/[0.12] dark:hover:text-white dark:focus:ring-white/20 sm:col-span-1">
                        <i class="bi bi-arrow-counterclockwise text-sm"></i>
                        {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short wire:target="search,locationFilter,level,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($stocks->isEmpty())
            <div class="flex flex-col items-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-boxes"></i>
                </span>
                <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('No stock found') }}</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Receive a purchase or add opening stock to get started.') }}</p>
                @if ($canWrite)
                    <button type="button" wire:click="openOpening" class="{{ $primary }} mt-5">
                        <i class="bi bi-plus-lg"></i> {{ __('Opening stock') }}
                    </button>
                @endif
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                            <th class="px-5 py-3.5 font-semibold">{{ __('Product / Variant') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Location') }}</th>
                            <th class="px-3 py-3.5 text-right font-semibold">{{ __('On hand') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Status') }}</th>
                            <th class="px-3 py-3.5 text-right font-semibold">{{ __('Avg cost') }}</th>
                            <th class="px-3 py-3.5 text-right font-semibold">{{ __('Value') }}</th>
                            <th class="w-16 px-5 py-3.5 text-right font-semibold">{{ __('Alert') }}</th>
                        </tr>
                    </thead>

                    @foreach ($groups as $gid => $groupRows)
                        @php
                            $first = $groupRows->first();
                            $product = $first->variant?->product;
                            $pName = $product?->name_en ?? ($first->variant?->name_en ?? __('Unknown product'));
                            $pImg = $this->productImage($product);
                            $alerts = $groupRows->filter(fn($x) => $x->quantity <= $x->min_quantity)->count();
                        @endphp

                        {{-- Product Group Header --}}
                        <tbody wire:key="gh-{{ $gid }}">
                            <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 transition hover:bg-slate-100/70 dark:border-white/5 dark:bg-white/[0.03] dark:hover:bg-white/[0.06]"
                                @click="closed['{{ $gid }}'] = ! closed['{{ $gid }}']">
                                <td colspan="7" class="px-5 py-2.5">
                                    <div class="flex items-center gap-3">
                                        <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                            :class="closed['{{ $gid }}'] ? '-rotate-90' : ''"></i>
                                        @if ($pImg)
                                            <button type="button"
                                                @click.stop="preview = { src: @js($pImg), name: @js($pName) }"
                                                class="h-8 w-8 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $pImg }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <span
                                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-[10px] font-bold text-white">
                                                {{ mb_strtoupper(mb_substr($pName, 0, 2)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0 flex-1 truncate">
                                            <span
                                                class="text-sm font-semibold text-slate-900 dark:text-white">{{ $pName }}</span>
                                            @if ($product?->name_kh)
                                                <span
                                                    class="ml-1.5 text-xs text-slate-400">{{ $product->name_kh }}</span>
                                            @endif
                                        </div>
                                        @if ($alerts)
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                                <i class="bi bi-exclamation-triangle"></i> {{ $alerts }}
                                            </span>
                                        @endif
                                        <span
                                            class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold tabular-nums text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $groupRows->count() }} {{ __('variants') }} ·
                                            {{ $qty($groupRows->sum('quantity')) }} {{ __('units') }}
                                        </span>
                                        @if ($canWrite && $product)
                                            <button type="button" @click.stop
                                                wire:click="openProductMin({{ $first->id }})"
                                                title="{{ __('Set low stock level for this product') }}"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10">
                                                <i class="bi bi-bell"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </tbody>

                        {{-- Variant Rows --}}
                        <tbody wire:key="gb-{{ $gid }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            x-show="! closed['{{ $gid }}']">
                            @foreach ($groupRows as $s)
                                @php
                                    [$key, $text, $tone, $dot] = $state($s);
                                    $thumbUrl = $this->variantImage($s->variant);
                                @endphp
                                <tr wire:key="stock-{{ $s->id }}"
                                    class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                                    <td class="py-3 pl-12 pr-3">
                                        <div class="flex items-center gap-3">
                                            @if ($thumbUrl)
                                                <button type="button"
                                                    @click="preview = { src: @js($thumbUrl), name: @js($pName . ' - ' . $s->variant?->name_en) }"
                                                    class="h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/10">
                                                    <i class="bi bi-image"></i>
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $s->variant?->name_en ?: $pName }}</p>
                                                    @if ($s->variant?->size)
                                                        <span
                                                            class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $s->variant->size->name_en }}</span>
                                                    @endif
                                                    @if ($s->variant?->color)
                                                        <span
                                                            class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $s->variant->color->name_en }}</span>
                                                    @endif
                                                </div>
                                                <p class="font-mono text-xs text-slate-400">
                                                    {{ $s->variant?->sku ?? '—' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-slate-600 dark:text-slate-300">
                                        {{ $s->location?->name_en ?? '—' }}</td>
                                    <td class="px-3 py-3 text-right">
                                        <span
                                            class="text-base font-bold tabular-nums text-slate-900 dark:text-white">{{ $qty($s->quantity) }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="{{ $badge . $tone }}"
                                            title="{{ __('Alert at') }} {{ $qty($s->min_quantity) }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-right tabular-nums text-slate-500 dark:text-slate-400">
                                        {{ $money($s->avg_cost) }}</td>
                                    <td
                                        class="px-3 py-3 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ $money($s->quantity * $s->avg_cost) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canWrite)
                                            <button type="button" wire:click="openMin({{ $s->id }})"
                                                title="{{ __('Set low stock level') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10">
                                                <i class="bi bi-bell"></i>
                                            </button>
                                        @else
                                            <span class="p-2 text-slate-300"><i class="bi bi-lock"></i></span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($groups as $gid => $groupRows)
                    @php
                        $first = $groupRows->first();
                        $product = $first->variant?->product;
                        $pName = $product?->name_en ?? ($first->variant?->name_en ?? __('Unknown product'));
                        $pImg = $this->productImage($product);
                    @endphp
                    <div wire:key="mgh-{{ $gid }}"
                        class="flex items-center bg-slate-50/80 dark:bg-white/[0.04]">
                        <button type="button"
                            @click="closed['{{ $gid }}'] = ! closed['{{ $gid }}']"
                            class="flex min-w-0 flex-1 items-center gap-2.5 px-4 py-2.5 text-left">
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                :class="closed['{{ $gid }}'] ? '-rotate-90' : ''"></i>
                            @if ($pImg)
                                <img src="{{ $pImg }}" alt="" loading="lazy"
                                    class="h-8 w-8 shrink-0 rounded-lg object-cover">
                            @else
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($pName, 0, 2)) }}</span>
                            @endif
                            <span
                                class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pName }}</span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $groupRows->count() }}</span>
                        </button>
                    </div>

                    <div wire:key="mgb-{{ $gid }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        x-show="! closed['{{ $gid }}']">
                        @foreach ($groupRows as $s)
                            @php
                                [$key, $text, $tone, $dot] = $state($s);
                                $thumbUrl = $this->variantImage($s->variant);
                            @endphp
                            <div wire:key="stock-m-{{ $s->id }}" class="flex items-center gap-3 px-4 py-3">
                                @if ($thumbUrl)
                                    <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                        class="h-11 w-11 shrink-0 rounded-xl object-cover">
                                @else
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/10"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ $s->variant?->name_en ?: $pName }}</p>
                                    <p class="truncate text-xs text-slate-400">{{ $s->variant?->sku ?? '—' }} ·
                                        {{ $s->location?->name_en }}</p>
                                    <div class="mt-1 flex items-center gap-2">
                                        <span class="{{ $badge . $tone }}"><span
                                                class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                                        <span
                                            class="text-[11px] tabular-nums text-slate-400">{{ $money($s->quantity * $s->avg_cost) }}</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $qty($s->quantity) }}</p>
                                    @if ($canWrite)
                                        <button type="button" wire:click="openMin({{ $s->id }})"
                                            class="rounded-lg p-1.5 text-slate-400 hover:text-indigo-600"><i
                                                class="bi bi-bell"></i></button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Pill Pagination Footer --}}
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$stocks" />
            </div>
        @endif
    </div>

    {{-- Modals (Opening Stock / Low Stock Level) --}}
    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-{{ $modal }}" x-data="{ show: false }" x-init="$nextTick(() => show = true)">
            <div role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl {{ $modal === 'min' ? 'max-w-md' : 'max-w-3xl' }}">

                {{-- Modal Header --}}
                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                        <i class="bi {{ $modal === 'min' ? 'bi-bell' : 'bi-box-arrow-in-down' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $modal === 'min' ? __('Low stock level') : __('Opening stock') }}
                        </h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            @if ($modal === 'min')
                                {{ $min_apply_all ? $this->current->variant?->product?->name_en : $this->variantLabel($this->current->variant) }}
                            @else
                                {{ __('Add initial stock for standard products at a location.') }}
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm">
                    @if ($modal === 'min')
                        <div>
                            <label for="min_quantity"
                                class="{{ $label }}">{{ __('Alert when stock is at or below') }}</label>
                            <input id="min_quantity" type="number" min="0" step="1"
                                wire:model="min_quantity" wire:keydown.enter="saveMin"
                                class="{{ $input }} tabular-nums" autofocus>
                            @error('min_quantity')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2.5">
                            <label
                                class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/80 dark:bg-slate-800/60 dark:ring-white/10">
                                <div>
                                    <span
                                        class="block text-sm font-semibold text-slate-900 dark:text-white">{{ __('All variants of this product') }}</span>
                                    <span
                                        class="block text-xs text-slate-400">{{ __('Apply to every size and color.') }}</span>
                                </div>
                                <input type="checkbox" wire:model.live="min_apply_all" class="peer sr-only">
                                <span
                                    class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-indigo-600 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                            </label>

                            @if ($min_apply_all && $this->locations->count() > 1)
                                <label
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/80 dark:bg-slate-800/60 dark:ring-white/10">
                                    <div>
                                        <span
                                            class="block text-sm font-semibold text-slate-900 dark:text-white">{{ __('All my locations') }}</span>
                                        <span
                                            class="block text-xs text-slate-400">{{ __('Not only :name.', ['name' => $this->current->location?->name_en]) }}</span>
                                    </div>
                                    <input type="checkbox" wire:model.live="min_all_locations" class="peer sr-only">
                                    <span
                                        class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-indigo-600 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                                </label>
                            @endif
                        </div>
                    @else
                        {{-- Opening Stock Form --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $label }}">{{ __('Stock location') }} <span
                                        class="text-rose-500">*</span></label>
                                <x-searchable-select wire:model.live="location_id" :options="$this->locations"
                                    :placeholder="__('Select location')" />
                                @error('location_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">{{ __('Supplier') }}</label>
                                <x-searchable-select wire:model="supplier_id" :options="$this->suppliers" :placeholder="__('General supplier (default)')" />
                                @error('supplier_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if ($location_id === '')
                            <p
                                class="rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="bi bi-info-circle mr-1"></i>
                                {{ __('Select a location first to pick products.') }}
                            </p>
                        @else
                            @php $ap = $this->activeProduct; @endphp

                            {{-- Step 1: Pick Product --}}
                            <div class="space-y-2" x-data="{ open: false }" @click.outside="open = false">
                                <label class="{{ $label }}">{{ __('1. Choose a product') }}</label>
                                @if ($ap)
                                    <div
                                        class="flex items-center gap-3 rounded-2xl bg-indigo-50/70 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                                        @if ($this->productImage($ap))
                                            <img src="{{ $this->productImage($ap) }}" alt=""
                                                class="h-11 w-11 shrink-0 rounded-xl object-cover">
                                        @else
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($ap->name_en, 0, 2)) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $ap->name_en }}</p>
                                            <p class="text-xs text-slate-400">{{ $this->variantResults->count() }}
                                                {{ __('variants available') }}</p>
                                        </div>
                                        <button type="button" wire:click="clearProduct"
                                            class="{{ $soft }}">{{ __('Change') }}</button>
                                    </div>
                                @else
                                    <button type="button"
                                        @click="open = !open; if (open) $nextTick(() => $refs.psearch.focus())"
                                        class="{{ $input }} flex items-center justify-between text-left">
                                        <span class="text-slate-400"><i
                                                class="bi bi-search mr-1.5"></i>{{ __('Search and select a product…') }}</span>
                                        <i class="bi bi-chevron-down text-xs"></i>
                                    </button>
                                    <div x-show="open" x-cloak
                                        class="rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                        <input type="search" x-ref="psearch"
                                            wire:model.live.debounce.300ms="productSearch"
                                            class="{{ $input }}"
                                            placeholder="{{ __('Type product name…') }}">
                                        <div class="mt-2 max-h-60 space-y-0.5 overflow-y-auto">
                                            @forelse ($this->productResults as $pr)
                                                <button type="button" wire:key="pr-{{ $pr->getKey() }}"
                                                    wire:click="selectProduct('{{ $pr->getKey() }}')"
                                                    @click="open = false"
                                                    class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                                    @if ($this->productImage($pr))
                                                        <img src="{{ $this->productImage($pr) }}" alt=""
                                                            class="h-9 w-9 shrink-0 rounded-lg object-cover">
                                                    @else
                                                        <span
                                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($pr->name_en, 0, 2)) }}</span>
                                                    @endif
                                                    <span class="min-w-0 flex-1">
                                                        <span
                                                            class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pr->name_en }}</span>
                                                        <span
                                                            class="block truncate text-xs text-slate-400">{{ $pr->name_kh ?: '—' }}</span>
                                                    </span>
                                                    <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                                                </button>
                                            @empty
                                                <p class="py-6 text-center text-xs text-slate-400">
                                                    {{ __('No products available for opening stock.') }}</p>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Step 2: Pick Variants --}}
                            @if ($ap)
                                <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200 dark:ring-white/10">
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                                        <span
                                            class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('2. Choose variants') }}</span>
                                        <div class="flex items-center gap-2">
                                            <input type="search" wire:model.live.debounce.250ms="variantSearch"
                                                placeholder="{{ __('Filter SKU / name…') }}"
                                                class="w-36 rounded-lg border-0 bg-white px-2.5 py-1 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                            <button type="button" wire:click="addAllVariants"
                                                class="{{ $soft }} py-1">
                                                <i class="bi bi-check2-all"></i> {{ __('Add all') }}
                                            </button>
                                        </div>
                                    </div>
                                    <div
                                        class="max-h-56 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                                        @forelse ($this->variantResults as $v)
                                            @php $added = collect($items)->firstWhere('variant_id', (string) $v->getKey()); @endphp
                                            <button type="button" wire:key="v-{{ $v->getKey() }}"
                                                wire:click="addItem('{{ $v->getKey() }}')"
                                                class="flex w-full items-center gap-3 px-3.5 py-2.5 text-left transition hover:bg-indigo-50/60 dark:hover:bg-white/5">
                                                @if ($this->variantImage($v))
                                                    <img src="{{ $this->variantImage($v) }}" alt=""
                                                        class="h-9 w-9 shrink-0 rounded-lg object-cover">
                                                @else
                                                    <span
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-white/10"><i
                                                            class="bi bi-image"></i></span>
                                                @endif
                                                <span class="min-w-0 flex-1">
                                                    <span
                                                        class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $v->name_en ?: '—' }}</span>
                                                    <span
                                                        class="block truncate font-mono text-xs text-slate-400">{{ $v->sku ?? '—' }}</span>
                                                </span>
                                                @if ($added)
                                                    <span
                                                        class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">×{{ $added['quantity'] }}</span>
                                                @else
                                                    <span
                                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                            class="bi bi-plus-lg"></i></span>
                                                @endif
                                            </button>
                                        @empty
                                            <p class="py-6 text-center text-xs text-slate-400">
                                                {{ __('No variants available.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                            {{-- Step 3: Quantities & Costs --}}
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span
                                        class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('3. Quantities & Unit Cost') }}
                                        ({{ count($items) }})</span>
                                    @if ($items)
                                        <span
                                            class="text-xs font-bold tabular-nums text-indigo-600 dark:text-indigo-400">{{ __('Total:') }}
                                            {{ $money($openingTotal) }}</span>
                                    @endif
                                </div>
                                @error('items')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror

                                @if (!$items)
                                    <div
                                        class="rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center text-xs text-slate-400 dark:border-white/10">
                                        {{ __('No variants added yet.') }}
                                    </div>
                                @else
                                    <div
                                        class="max-h-64 divide-y divide-slate-100 overflow-y-auto rounded-2xl ring-1 ring-slate-200 dark:divide-white/5 dark:ring-white/10">
                                        @foreach ($items as $i => $item)
                                            <div wire:key="item-{{ $item['variant_id'] }}" class="space-y-2.5 p-3">
                                                <div class="flex items-center gap-3">
                                                    @if (!empty($item['image']))
                                                        <img src="{{ $item['image'] }}" alt=""
                                                            class="h-10 w-10 shrink-0 rounded-xl object-cover">
                                                    @else
                                                        <span
                                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/10"><i
                                                                class="bi bi-image"></i></span>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                            {{ $item['product_name'] }}</p>
                                                        <p class="truncate text-xs text-slate-400">
                                                            {{ $item['variant_name'] }}</p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="removeItem({{ $i }})"
                                                        class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label
                                                            class="{{ $label }}">{{ __('Qty') }}</label>
                                                        <input type="number" min="1" step="1"
                                                            wire:model.blur="items.{{ $i }}.quantity"
                                                            class="{{ $input }} tabular-nums">
                                                    </div>
                                                    <div>
                                                        <label
                                                            class="{{ $label }}">{{ __('Unit cost') }}</label>
                                                        <input type="number" min="0" step="any"
                                                            wire:model.blur="items.{{ $i }}.unit_cost"
                                                            class="{{ $input }} tabular-nums"
                                                            placeholder="0.00">
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                    <button type="button" wire:click="{{ $modal === 'min' ? 'saveMin' : 'saveOpening' }}"
                        wire:loading.attr="disabled" class="{{ $primary }}">
                        <i class="bi bi-check2-circle"></i>
                        {{ $modal === 'min' ? __('Save changes') : __('Save opening stock') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Full Image Preview (Lightbox) --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl ring-1 ring-white/20">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </figure>
    </div>

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
