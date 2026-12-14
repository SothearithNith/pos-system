@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ';
    $money = fn($v) => number_format((float) $v, 2);
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $thumb = function ($variant, string $size = 'h-12 w-12', bool $zoom = false) {
        $url = $this->variantImage($variant);

        if (!$url) {
            $initials = e(mb_strtoupper(mb_substr($variant?->product?->name_en ?? ($variant?->name_en ?? '?'), 0, 2)));

            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                $initials .
                '</span>';
        }

        return '<span class="block ' .
            $size .
            ' shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10"><img src="' .
            e($url) .
            '" alt="" loading="lazy" class="h-full w-full object-cover"></span>';
    };
    $qty = fn($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $canWrite = (bool) $this->clientId;
    $state = fn($s) => $s->quantity <= 0
        ? ['out', __('Out of stock'), 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500']
        : ($s->quantity <= $s->min_quantity
            ? [
                'low',
                __('Low stock'),
                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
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

    // ---- Pagination window: 1 … 4 5 6 … 20 ----
    $curPage = $stocks->currentPage();
    $lastPage = $stocks->lastPage();
    $pagerItems = [];
    $prevPage = null;
    foreach (
        collect([1, $lastPage, $curPage - 1, $curPage, $curPage + 1])
            ->filter(fn($p) => $p >= 1 && $p <= $lastPage)
            ->unique()
            ->sort()
            ->values()
        as $p
    ) {
        if ($prevPage !== null && $p - $prevPage > 1) {
            $pagerItems[] = '…';
        }
        $pagerItems[] = $p;
        $prevPage = $p;
    }
    $pageBtn =
        'flex h-9 min-w-9 items-center justify-center rounded-lg px-2.5 text-sm font-medium tabular-nums transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null, closed: {} }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $canWrite ? __('Stock on hand by location. Received purchases add stock here automatically.') : __('Stock of every client.') }}
        </p>
        @if ($canWrite)
            <button type="button" wire:click="openOpening" class="{{ $primary }}">
                <i class="bi bi-plus-lg"></i> {{ __('Opening stock') }}
            </button>
        @endif
    </div>

    {{-- Tiles: low / out tiles double as filters --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $k => [$key, $text, $value, $icon, $tone])
            <button type="button" wire:key="tile-{{ $k }}"
                @if ($k >= 2) wire:click="$set('level', '{{ $level === $key ? '' : $key }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900 {{ $k >= 2 ? 'hover:shadow-md' : 'cursor-default' }} {{ $key && $level === $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tabular-nums text-slate-900 dark:text-white">{{ $value }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div data-card
        class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search name, SKU or barcode…') }}">
            </div>
            <select wire:model.live="locationFilter" aria-label="{{ __('Location') }}"
                class="{{ $input }} lg:w-52">
                <option value="">{{ __('All locations') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
            <select wire:model.live="level" aria-label="{{ __('Stock level') }}" class="{{ $input }} lg:w-44">
                <option value="">{{ __('All levels') }}</option>
                <option value="low">{{ __('Low stock') }}</option>
                <option value="out">{{ __('Out of stock') }}</option>
            </select>
        </div>

        <div wire:loading.delay.short wire:target="search,locationFilter,level,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($stocks->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-boxes"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No stock found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Receive a purchase or add opening stock to start.') }}
                </p>
            </div>
        @else
            {{-- ============ Desktop table ============ --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-white/10">
                            <th class="px-5 py-3 font-semibold">{{ __('Variant') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Location') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('On hand') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Avg cost') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Value') }}</th>
                            <th class="w-14 px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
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

                        {{-- Product header (click to collapse) --}}
                        <tbody wire:key="gh-{{ $gid }}">
                            <tr class="cursor-pointer select-none bg-slate-50/70 transition hover:bg-slate-100/70 dark:bg-white/[0.03] dark:hover:bg-white/[0.06]"
                                @click="closed['{{ $gid }}'] = ! closed['{{ $gid }}']">
                                <td colspan="7" class="px-5 py-2">
                                    <div class="flex items-center gap-3">
                                        <i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform duration-200"
                                            :class="closed['{{ $gid }}'] ? '-rotate-90' : ''"></i>
                                        @if ($pImg)
                                            <button type="button" aria-label="{{ __('Preview image') }}"
                                                @click.stop="preview = { src: @js($pImg), name: @js($pName) }"
                                                class="h-8 w-8 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $pImg }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <span
                                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($pName, 0, 2)) }}</span>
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
                                            <span class="text-xs font-semibold text-amber-600 dark:text-amber-400"
                                                title="{{ __('Low stock') }}"><i
                                                    class="bi bi-exclamation-triangle"></i> {{ $alerts }}</span>
                                        @endif
                                        <span class="text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                            {{ trans_choice('{1} :count variant|[2,*] :count variants', $groupRows->count()) }}
                                            <span class="mx-1 text-slate-300 dark:text-slate-600">·</span>
                                            {{ $qty($groupRows->sum('quantity')) }} {{ __('units') }}</span>
                                        @if ($canWrite && $product)
                                            <button type="button" @click.stop
                                                wire:click="openProductMin({{ $first->id }})"
                                                title="{{ __('Set low stock level for this product') }}"
                                                aria-label="{{ __('Set low stock level for this product') }}"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10"><i
                                                    class="bi bi-bell"></i></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </tbody>

                        <tbody wire:key="gb-{{ $gid }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            x-show="! closed['{{ $gid }}']">
                            @foreach ($groupRows as $s)
                                @php [$key, $text, $tone, $dot] = $state($s); @endphp
                                <tr wire:key="stock-{{ $s->id }}"
                                    class="text-slate-700 transition hover:bg-slate-50/80 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                    <td class="py-2.5 pl-12 pr-3">
                                        <div class="flex items-center gap-3">
                                            @php $thumbUrl = $this->variantImage($s->variant); @endphp
                                            @if ($thumbUrl)
                                                <button type="button" title="{{ __('Preview image') }}"
                                                    aria-label="{{ __('Preview image') }}"
                                                    @click="preview = { src: @js($thumbUrl), name: @js($pName . ' - ' . $s->variant?->name_en) }"
                                                    class="group relative h-10 w-10 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                    <span
                                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                            class="bi bi-arrows-fullscreen text-[10px]"></i></span>
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-base text-slate-300 dark:bg-white/10"><i
                                                        class="bi bi-image"></i></span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-slate-900 dark:text-white">
                                                    {{ $s->variant?->name_en ?: $pName }}</p>
                                                <p class="font-mono text-xs text-slate-400">
                                                    {{ $s->variant?->sku ?? '—' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">
                                        {{ $s->location?->name_en ?? '—' }}</td>
                                    <td class="px-3 py-2.5 text-right">
                                        <span
                                            class="text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $qty($s->quantity) }}</span>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="{{ $badge . $tone }}"
                                            title="{{ __('Alert at') }} {{ $qty($s->min_quantity) }}"><span
                                                class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-500 dark:text-slate-400">
                                        {{ $money($s->avg_cost) }}</td>
                                    <td
                                        class="px-3 py-2.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ $money($s->quantity * $s->avg_cost) }}</td>
                                    <td class="px-5 py-2.5">
                                        <div class="flex justify-end">
                                            @if ($canWrite)
                                                <button type="button" wire:click="openMin({{ $s->id }})"
                                                    title="{{ __('Set low stock level') }}"
                                                    aria-label="{{ __('Set low stock level') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10"><i
                                                        class="bi bi-bell"></i></button>
                                            @else
                                                <span class="p-2 text-slate-300" title="{{ __('Read only') }}"><i
                                                        class="bi bi-lock"></i></span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>

            {{-- ============ Mobile list ============ --}}
            <div class="md:hidden">
                @foreach ($groups as $gid => $groupRows)
                    @php
                        $first = $groupRows->first();
                        $product = $first->variant?->product;
                        $pName = $product?->name_en ?? ($first->variant?->name_en ?? __('Unknown product'));
                        $pImg = $this->productImage($product);
                    @endphp
                    <div wire:key="mgh-{{ $gid }}"
                        class="flex items-center bg-slate-50/70 dark:bg-white/[0.03]">
                        <button type="button"
                            @click="closed['{{ $gid }}'] = ! closed['{{ $gid }}']"
                            class="flex min-w-0 flex-1 items-center gap-2.5 px-4 py-2.5 text-left">
                            <i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"
                                :class="closed['{{ $gid }}'] ? '-rotate-90' : ''"></i>
                            @if ($pImg)
                                <img src="{{ $pImg }}" alt="" loading="lazy"
                                    class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-white/10">
                            @else
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($pName, 0, 2)) }}</span>
                            @endif
                            <span
                                class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pName }}</span>
                            <span
                                class="text-xs tabular-nums text-slate-500 dark:text-slate-400">{{ $groupRows->count() }}</span>
                        </button>
                        @if ($canWrite && $product)
                            <button type="button" wire:click="openProductMin({{ $first->id }})"
                                aria-label="{{ __('Set low stock level for this product') }}"
                                class="mr-3 shrink-0 rounded-lg p-2 text-slate-400 hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10"><i
                                    class="bi bi-bell"></i></button>
                        @endif
                    </div>

                    <div wire:key="mgb-{{ $gid }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        x-show="! closed['{{ $gid }}']">
                        @foreach ($groupRows as $s)
                            @php [$key, $text, $tone, $dot] = $state($s); @endphp
                            <div wire:key="stock-m-{{ $s->id }}"
                                class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200">
                                @php $thumbUrl = $this->variantImage($s->variant); @endphp
                                @if ($thumbUrl)
                                    <button type="button" title="{{ __('Preview image') }}"
                                        aria-label="{{ __('Preview image') }}"
                                        @click="preview = { src: @js($thumbUrl), name: @js($pName . ' - ' . $s->variant?->name_en) }"
                                        class="h-11 w-11 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
                                        <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                            class="h-full w-full object-cover">
                                    </button>
                                @else
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-lg text-slate-300 dark:bg-white/10"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900 dark:text-white">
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
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <p class="text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $qty($s->quantity) }}</p>
                                    @if ($canWrite)
                                        <button type="button" wire:click="openMin({{ $s->id }})"
                                            aria-label="{{ __('Set low stock level') }}"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10"><i
                                                class="bi bi-bell"></i></button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- ============ Footer: summary + rows per page + pager ============ --}}
            <div
                class="flex flex-col gap-4 border-t border-slate-100 px-5 py-4 dark:border-white/10 lg:flex-row lg:items-center lg:justify-between">
                <div
                    class="flex flex-col gap-1 text-center text-xs text-slate-500 dark:text-slate-400 sm:flex-row sm:items-center sm:gap-3 lg:text-left">
                    <p>
                        {{ __('Showing') }}
                        <b
                            class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ $stocks->firstItem() }}–{{ $stocks->lastItem() }}</b>
                        {{ __('of') }}
                        <b
                            class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($stocks->total()) }}</b>
                    </p>
                    <span class="hidden h-3 w-px bg-slate-200 dark:bg-white/10 sm:block"></span>
                    <p>{{ __('Stock value') }}
                        <b
                            class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ $money($stats['value']) }}</b>
                    </p>
                </div>

                <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-end">
                    <label class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ __('Rows') }}</span>
                        <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                            class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-700 ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                            @foreach ([10, 25, 50] as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>

                    @if ($lastPage > 1)
                        <nav role="navigation" aria-label="{{ __('Page navigation') }}"
                            class="flex items-center gap-1">
                            <button type="button" wire:click="previousPage" wire:loading.attr="disabled"
                                @click="$el.closest('[data-card]').scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                @disabled($stocks->onFirstPage()) aria-label="{{ __('Previous') }}"
                                class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-chevron-left text-xs"></i>
                            </button>

                            @foreach ($pagerItems as $n => $p)
                                @if ($p === '…')
                                    <span wire:key="pg-gap-{{ $n }}"
                                        class="flex h-9 w-7 items-center justify-center text-slate-400">…</span>
                                @elseif ($p === $curPage)
                                    <span wire:key="pg-{{ $p }}" aria-current="page"
                                        class="{{ $pageBtn }} bg-gradient-to-br from-indigo-500 to-violet-600 font-semibold text-white shadow-sm shadow-indigo-500/30">{{ $p }}</span>
                                @else
                                    <button type="button" wire:key="pg-{{ $p }}"
                                        wire:click="gotoPage({{ $p }})"
                                        @click="$el.closest('[data-card]').scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                        aria-label="{{ __('Go to page :page', ['page' => $p]) }}"
                                        class="{{ $pageBtn }} text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ $p }}</button>
                                @endif
                            @endforeach

                            <button type="button" wire:click="nextPage" wire:loading.attr="disabled"
                                @click="$el.closest('[data-card]').scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                @disabled(!$stocks->hasMorePages()) aria-label="{{ __('Next') }}"
                                class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-chevron-right text-xs"></i>
                            </button>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-{{ $modal }}">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl {{ $modal === 'min' ? 'max-w-md' : 'max-w-3xl' }}">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $modal === 'min' ? 'bi-bell' : 'bi-box-arrow-in-down' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $modal === 'min' ? __('Low stock level') : __('Opening stock') }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            @if ($modal === 'min')
                                {{ $min_apply_all ? $this->current->variant?->product?->name_en : $this->variantLabel($this->current->variant) }}
                                ·
                                {{ $min_apply_all && $min_all_locations ? __('All locations') : $this->current->location?->name_en }}
                            @else
                                {{ __('Add the first stock of products to a location.') }}
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="relative min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    @if ($modal === 'min')
                        @unless ($min_apply_all)
                            <p>{{ __('On hand') }}: <b>{{ $qty($this->current->quantity) }}</b></p>
                        @endunless
                        <div>
                            <label for="min_quantity"
                                class="{{ $label }}">{{ __('Alert when stock is at or below') }}</label>
                            <input id="min_quantity" type="number" min="0" step="1"
                                wire:model="min_quantity" wire:keydown.enter="saveMin" class="{{ $input }}"
                                autofocus>
                            @error('min_quantity')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        @php
                            $options = [
                                [
                                    'min_apply_all',
                                    $min_apply_all,
                                    'bi-layers',
                                    __('All variants of this product'),
                                    __('Use this level for every size and color.'),
                                ],
                            ];

                            if ($min_apply_all && $this->locations->count() > 1) {
                                $options[] = [
                                    'min_all_locations',
                                    $min_all_locations,
                                    'bi-geo-alt',
                                    __('All my locations'),
                                    __('Not only :name.', ['name' => $this->current->location?->name_en]),
                                ];
                            }
                        @endphp

                        <div class="space-y-2.5">
                            @foreach ($options as [$model, $on, $icon, $title, $hint])
                                <label wire:key="opt-{{ $model }}"
                                    class="flex cursor-pointer items-center gap-3 rounded-2xl p-3 ring-1 transition {{ $on ? 'bg-indigo-50/70 ring-indigo-300 dark:bg-indigo-500/10 dark:ring-indigo-500/40' : 'bg-slate-50 ring-slate-200 hover:ring-indigo-300 dark:bg-slate-800/60 dark:ring-white/10' }}">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg transition {{ $on ? 'bg-indigo-600 text-white' : 'bg-white text-slate-400 dark:bg-white/10' }}"><i
                                            class="bi {{ $icon }}"></i></span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</span>
                                        <span
                                            class="block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span>
                                    </span>
                                    <input type="checkbox" wire:model.live="{{ $model }}"
                                        class="peer sr-only">
                                    <span
                                        class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:bg-indigo-600 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-600 dark:peer-checked:bg-indigo-500"></span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $label }}">{{ __('Stock location') }} <span
                                        class="text-rose-500">*</span></label>
                                <select wire:model.live="location_id" class="{{ $input }}">
                                    <option value="">{{ __('Select location') }}</option>
                                    @foreach ($this->locations as $l)
                                        <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('location_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">{{ __('Supplier') }}</label>
                                <select wire:model="supplier_id" class="{{ $input }}">
                                    <option value="">{{ __('General supplier (default)') }}</option>
                                    @foreach ($this->suppliers as $sp)
                                        <option value="{{ $sp->id }}">{{ $sp->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Products: 1) choose a product  2) choose its variants  3) enter quantities --}}
                        <section class="space-y-4">
                            <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}
                                <span
                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] dark:bg-white/10">{{ count($this->items) }}</span>
                                <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>
                            @error('items')
                                <p class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror

                            @if ($location_id === '')
                                <p
                                    class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="bi bi-info-circle"></i> {{ __('Select a location first.') }}
                                </p>
                            @endif
                            @php
                                $ap = $this->activeProduct;
                                $pthumb = function ($product, string $size = 'h-11 w-11') {
                                    $url = $this->productImage($product);

                                    return $url
                                        ? '<img src="' .
                                                e($url) .
                                                '" alt="" loading="lazy" class="' .
                                                $size .
                                                ' shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">'
                                        : '<span class="flex ' .
                                                $size .
                                                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                                                e(mb_strtoupper(mb_substr($product?->name_en ?? '?', 0, 2))) .
                                                '</span>';
                                };
                                $step =
                                    'mr-1.5 inline-flex h-4 w-4 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white';
                            @endphp

                            {{-- Step 1: product --}}
                            <div wire:key="product-picker" x-data="{ open: false }" @click.outside="open = false"
                                @keydown.escape="open = false">
                                <label class="{{ $label }}"><span
                                        class="{{ $step }}">1</span>{{ __('Choose a product') }}</label>

                                @if ($ap)
                                    <div
                                        class="flex items-center gap-3 rounded-2xl bg-indigo-50/60 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                                        {!! $pthumb($ap, 'h-12 w-12') !!}
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $ap->name_en }}</p>
                                            <p class="text-xs text-slate-400">{{ $ap->name_kh ?: '—' }} ·
                                                {{ $this->variantResults->count() }} {{ __('variants') }}</p>
                                        </div>
                                        <button type="button" wire:click="clearProduct"
                                            class="{{ $soft }}"><i class="bi bi-arrow-left-right"></i>
                                            {{ __('Change') }}</button>
                                    </div>
                                @else
                                    <button type="button"
                                        @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                        :aria-expanded="open"
                                        class="{{ $input }} flex items-center justify-between text-left"
                                        @disabled($location_id === '')>
                                        <span class="flex items-center gap-2 text-slate-400"><i
                                                class="bi bi-search"></i>
                                            {{ __('Search and select a product…') }}</span>
                                        <i class="bi bi-chevron-down text-xs transition-transform"
                                            :class="open && 'rotate-180'"></i>
                                    </button>

                                    <div x-show="open" x-cloak
                                        class="mt-2 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                        <input type="search" x-ref="search"
                                            wire:model.live.debounce.300ms="productSearch" @keydown.enter.prevent
                                            class="{{ $input }}"
                                            placeholder="{{ __('Search product name…') }}">
                                        <div class="mt-2 max-h-72 space-y-0.5 overflow-y-auto">
                                            @forelse ($this->productResults as $pr)
                                                <button type="button" wire:key="pr-{{ $pr->getKey() }}"
                                                    wire:click="selectProduct('{{ $pr->getKey() }}')"
                                                    @click="open = false"
                                                    class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                                    {!! $pthumb($pr) !!}
                                                    <span class="min-w-0 flex-1">
                                                        <span
                                                            class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pr->name_en }}</span>
                                                        <span
                                                            class="block truncate text-xs text-slate-400">{{ $pr->name_kh ?: '—' }}</span>
                                                    </span>
                                                    <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                                                </button>
                                            @empty
                                                <p class="px-3 py-6 text-center text-xs text-slate-400">
                                                    {{ __('No products found') }}</p>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Step 2: variants of the chosen product --}}
                            @if ($ap)
                                <div
                                    class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                    <div
                                        class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-white/10">
                                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><span
                                                class="{{ $step }}">2</span>{{ __('Choose variants') }}</span>
                                        <button type="button" wire:click="addAllVariants"
                                            class="{{ $soft }}"><i class="bi bi-check2-all"></i>
                                            {{ __('Add all') }}</button>
                                    </div>
                                    <div
                                        class="max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                                        @forelse ($this->variantResults as $v)
                                            @php $added = collect($this->items)->firstWhere('variant_id', (string) $v->getKey()); @endphp
                                            <button type="button" wire:key="v-{{ $v->getKey() }}"
                                                wire:click="addItem('{{ $v->getKey() }}')"
                                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-indigo-50/60 dark:hover:bg-white/5">
                                                {!! $thumb($v, 'h-11 w-11', false) !!}
                                                <span class="min-w-0 flex-1">
                                                    <span
                                                        class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $v->name_en ?: '—' }}</span>
                                                    <span
                                                        class="block truncate font-mono text-xs text-slate-400">{{ $v->sku ?? ($v->code ?? ($v->barcode ?? '—')) }}</span>
                                                </span>
                                                @if ($added)
                                                    <span
                                                        class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i
                                                            class="bi bi-check2"></i> ×
                                                        {{ $added['quantity'] }}</span>
                                                @else
                                                    <span
                                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                            class="bi bi-plus-lg"></i></span>
                                                @endif
                                            </button>
                                        @empty
                                            <p class="px-4 py-6 text-center text-xs text-slate-400">
                                                {{ __('No variants available for this product.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                            {{-- Step 3: quantities, grouped by product --}}
                            <div>
                                <p class="{{ $label }}"><span
                                        class="{{ $step }}">3</span>{{ __('Enter quantities') }}</p>

                                @if (!$this->items)
                                    <div
                                        class="flex flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-white/10">
                                        <span
                                            class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-white/10"><i
                                                class="bi bi-box-seam"></i></span>
                                        <p class="mt-2 text-xs text-slate-400">{{ __('No products added yet.') }}</p>
                                    </div>
                                @endif

                                @php
                                    $lineGroups = collect($this->items)
                                        ->map(fn($it, $k) => $it + ['_i' => $k])
                                        ->groupBy(fn($it) => $it['product_id'] ?? '');
                                @endphp

                                <div class="space-y-4">
                                    @foreach ($lineGroups as $pid => $rows)
                                        @php $firstRow = $rows->first(); @endphp
                                        <div wire:key="group-{{ $pid }}"
                                            class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                                            <div
                                                class="flex items-center gap-3 bg-slate-50 px-4 py-3 dark:bg-white/[0.04]">
                                                @if (!empty($firstRow['product_image']))
                                                    <img src="{{ $firstRow['product_image'] }}" alt=""
                                                        loading="lazy"
                                                        class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                                @else
                                                    <span
                                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($firstRow['product_name'] ?? '?', 0, 2)) }}</span>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $firstRow['product_name'] ?? '—' }}</p>
                                                    <p class="text-xs text-slate-400">{{ $rows->count() }}
                                                        {{ __('variants') }}</p>
                                                </div>
                                                <p class="text-right text-xs tabular-nums text-slate-400">
                                                    {{ __('Amount') }}
                                                    <span
                                                        class="block text-sm font-bold text-slate-900 dark:text-white">{{ $money($rows->sum(fn($r) => (float) $r['quantity'] * (float) ($r['unit_cost'] === '' ? 0 : $r['unit_cost']))) }}</span>
                                                </p>
                                            </div>

                                            <div class="divide-y divide-slate-100 dark:divide-white/5">
                                                @foreach ($rows as $item)
                                                    @php $i = $item['_i']; @endphp
                                                    <div wire:key="item-{{ $item['variant_id'] }}" class="p-3">
                                                        <div class="flex items-center gap-3">
                                                            @if (!empty($item['image']))
                                                                <button type="button"
                                                                    aria-label="{{ __('Preview image') }}"
                                                                    @click="preview = { src: @js($item['image']), name: @js($item['label']) }"
                                                                    class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                                    <img src="{{ $item['image'] }}" alt=""
                                                                        loading="lazy"
                                                                        class="h-full w-full object-cover">
                                                                </button>
                                                            @else
                                                                <span
                                                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-300 dark:bg-white/10"><i
                                                                        class="bi bi-image"></i></span>
                                                            @endif
                                                            <div class="min-w-0 flex-1">
                                                                <p
                                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                                    {{ $item['variant_name'] ?? $item['label'] }}</p>
                                                                <p class="text-xs tabular-nums text-slate-400">
                                                                    {{ __('Amount') }} <span
                                                                        class="font-semibold text-slate-700 dark:text-slate-200">{{ $money((float) $item['quantity'] * (float) ($item['unit_cost'] === '' ? 0 : $item['unit_cost'])) }}</span>
                                                                </p>
                                                            </div>
                                                            <button type="button"
                                                                wire:click="removeItem({{ $i }})"
                                                                aria-label="{{ __('Remove') }}"
                                                                title="{{ __('Remove') }}"
                                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                                    class="bi bi-trash3"></i></button>
                                                        </div>

                                                        <div class="mt-3 grid grid-cols-2 gap-3">
                                                            @foreach (['quantity' => __('Qty'), 'unit_cost' => __('Unit cost')] as $field => $fieldText)
                                                                <div>
                                                                    <label
                                                                        class="{{ $label }}">{{ $fieldText }}</label>
                                                                    <input type="number"
                                                                        min="{{ $field === 'quantity' ? 1 : 0 }}"
                                                                        step="{{ $field === 'quantity' ? 1 : 'any' }}"
                                                                        wire:model.blur="items.{{ $i }}.{{ $field }}"
                                                                        class="{{ $input }} tabular-nums">
                                                                </div>
                                                            @endforeach
                                                        </div>

                                                        @foreach ($errors->get("items.$i.*") as $messages)
                                                            <p class="mt-2 text-xs text-rose-500">{{ $messages[0] }}
                                                            </p>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endif
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                    <button type="button" wire:click="{{ $modal === 'min' ? 'saveMin' : 'saveOpening' }}"
                        wire:loading.attr="disabled" class="{{ $primary }}">
                        {{ $modal === 'min' ? __('Save changes') : __('Save opening stock') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Full image preview (lightbox) --}}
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

    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
