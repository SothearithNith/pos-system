@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ';
    $chip = 'inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-bold tabular-nums ';
    $money = fn($v) => '$' . number_format((float) $v, 2);
    $qty = fn($v) => rtrim(rtrim(number_format(abs((float) $v), 2), '0'), '.');
    $label = fn($t) => __(\Illuminate\Support\Str::headline((string) $t));
    $canSeeAll = !$this->clientId;
    $todayStr = now()->toDateString();
    $isToday = $from === $todayStr && $to === $todayStr;
    $hasFilters = $search !== '' || $type !== '' || $locationId !== '' || !$isToday;

    $toneOf = function ($m) {
        $t = (string) $m->type;
        if (str_contains($t, 'adjust')) {
            return ['bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', 'bg-amber-500'];
        }
        if (str_contains($t, 'transfer')) {
            return ['bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300', 'bg-indigo-500'];
        }

        return $this->isOut($m)
            ? ['bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500']
            : ['bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', 'bg-emerald-500'];
    };

    $signed = fn($m) => $this->isOut($m)
        ? '<span class="font-bold tabular-nums text-rose-600 dark:text-rose-400">−' . e($qty($m->quantity)) . '</span>'
        : '<span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">+' .
            e($qty($m->quantity)) .
            '</span>';

    $chips = fn($in, $out, $net) => '<span class="' .
        $chip .
        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">+' .
        e($qty($in)) .
        '</span>' .
        '<span class="' .
        $chip .
        'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">−' .
        e($qty($out)) .
        '</span>' .
        '<span class="' .
        $chip .
        'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200" title="' .
        e(__('Net')) .
        '">' .
        ($net >= 0 ? '+' : '−') .
        e($qty($net)) .
        '</span>';

    $tiles = [
        [
            __('Movements'),
            $counts->sum(),
            'bi-arrow-left-right',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            __('Products'),
            $products->total(),
            'bi-boxes',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            __('Stock in (qty)'),
            '+' . $qty($inQty),
            'bi-box-arrow-in-down',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        [
            __('Stock out (qty)'),
            '−' . $qty($outQty),
            'bi-box-arrow-up',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        ],
    ];

    $tabs = collect(['' => $counts->sum()])->merge($counts);
    if ($type !== '' && !$tabs->has($type)) {
        $tabs->put($type, 0);
    }
@endphp

<div class="space-y-6" x-data="{ preview: null }">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Complete audit trail of every stock in and out, grouped by product and variant.') }}
            </p>
        </div>

        <div
            class="inline-flex self-start rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <button type="button" wire:click="today"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isToday ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                {{ __('Today') }}
            </button>
            <button type="button" wire:click="clearDates"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ !$from && !$to ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                {{ __('All dates') }}
            </button>
        </div>
    </div>

    {{-- Summary KPI Tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$text, $value, $icon, $tone])
            <div
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}">
                    <i class="bi {{ $icon }}"></i>
                </span>
                <div class="min-w-0">
                    <p
                        class="truncate text-2xl font-bold leading-none tabular-nums tracking-tight text-slate-900 dark:text-white">
                        {{ $value }}</p>
                    <p class="mt-1 truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $text }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Main Ledger Card --}}
    <div
        class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Movement Type Tabs --}}
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-2 dark:border-white/10">
            @foreach ($tabs as $t => $total)
                @php $active = $type === (string) $t; @endphp
                <button type="button" wire:key="tab-{{ $t ?: 'all' }}"
                    wire:click="$set('type', @js((string) $t))"
                    class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition
                           {{ $active ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    {{ $t !== '' ? $label($t) : __('All') }}
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $active ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                        {{ $total }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    id="" placeholder="{{ __('Search product, SKU, barcode or note…') }}">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="w-full sm:w-64">
                    <x-date-range from="from" to="to" />
                </div>

                <div class="w-full sm:w-48">
                    <x-searchable-select wire:model.live="locationId" :options="$this->locations" :placeholder="__('All locations')" />
                </div>

                @if ($hasFilters)
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3 py-2.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        @if ($groups->isNotEmpty())
            <div
                class="flex items-center justify-between gap-2 border-y border-slate-100 bg-slate-50/70 px-5 py-2 dark:border-white/10 dark:bg-white/[0.02]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    {{ __('Product / Variant Ledger') }}</p>
                <div class="flex gap-1.5">
                    <button type="button" @click="$dispatch('groups', true)" class="{{ $soft }} py-1"><i
                            class="bi bi-arrows-expand"></i> {{ __('Expand all') }}</button>
                    <button type="button" @click="$dispatch('groups', false)" class="{{ $soft }} py-1"><i
                            class="bi bi-arrows-collapse"></i> {{ __('Collapse all') }}</button>
                </div>
            </div>
        @endif

        <div wire:loading.delay.short
            wire:target="search,type,locationId,from,to,today,clearDates,resetFilters,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($groups->isEmpty())
            <div class="flex flex-col items-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-arrow-left-right"></i>
                </span>
                <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">
                    {{ __('No stock movements found') }}</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try expanding the date range or clearing your filters.') }}</p>
            </div>
        @else
            {{-- Product Groups --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach ($groups as $g)
                    @php
                        $p = $g['product'];
                        $pImg = $this->productImage($p);
                    @endphp
                    <div wire:key="product-{{ $p->getKey() }}" x-data="{ open: true }"
                        @groups.window="open = $event.detail">

                        {{-- Product Group Header --}}
                        <div role="button" tabindex="0" @click="open = !open" @keydown.enter.prevent="open = !open"
                            class="flex cursor-pointer flex-wrap items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                            @if ($pImg)
                                <button type="button"
                                    @click.stop="preview = { src: @js($pImg), name: @js($p->name_en ?? '—') }"
                                    class="h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                    <img src="{{ $pImg }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover">
                                </button>
                            @else
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                    {{ mb_strtoupper(mb_substr($p->name_en ?? '?', 0, 2)) }}
                                </span>
                            @endif

                            <div class="min-w-0 flex-1 basis-40">
                                <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $p->name_en ?? '—' }}</p>
                                <p class="truncate text-xs text-slate-400">
                                    @if ($p->name_kh)
                                        {{ $p->name_kh }} ·
                                    @endif
                                    {{ trans_choice(':n variant|:n variants', $g['variants']->count(), ['n' => $g['variants']->count()]) }}
                                    · {{ trans_choice(':n move|:n moves', $g['moves'], ['n' => $g['moves']]) }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5">{!! $chips($g['in'], $g['out'], $g['net']) !!}</div>
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition"
                                :class="open && 'rotate-180'"></i>
                        </div>

                        {{-- Variants --}}
                        <div x-show="open" x-collapse>
                            <div class="space-y-2.5 px-4 pb-4 sm:px-5">
                                @foreach ($g['variants'] as $v)
                                    @php
                                        $variant = $v['variant'];
                                        $lastMove = $v['last'];
                                        $vImg = $this->variantImage($variant);
                                        $hidden = max(
                                            0,
                                            $v['moves']->count() -
                                                \App\Livewire\Admin\Inventory\StockMovementList::PREVIEW,
                                        );
                                    @endphp
                                    <div wire:key="variant-{{ $p->getKey() }}-{{ $lastMove->variant_id }}"
                                        x-data="{ open: false, more: false }" @groups.window="open = $event.detail"
                                        class="overflow-hidden rounded-2xl bg-slate-50/70 ring-1 ring-slate-200/80 dark:bg-white/[0.03] dark:ring-white/10">

                                        {{-- Variant Row --}}
                                        <div role="button" tabindex="0" @click="open = !open"
                                            @keydown.enter.prevent="open = !open"
                                            class="flex cursor-pointer flex-wrap items-center gap-3 p-3 transition hover:bg-slate-100/70 dark:hover:bg-white/[0.04]">
                                            @if ($vImg)
                                                <button type="button"
                                                    @click.stop="preview = { src: @js($vImg), name: @js($this->variantLabel($variant)) }"
                                                    class="h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $vImg }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-300 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                                    <i class="bi bi-image"></i>
                                                </span>
                                            @endif

                                            <div class="min-w-0 flex-1 basis-36">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p
                                                        class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                        {{ $variant?->name_en ?: '—' }}</p>
                                                    @if ($variant?->size)
                                                        <span
                                                            class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $variant->size->name_en }}</span>
                                                    @endif
                                                    @if ($variant?->color)
                                                        <span
                                                            class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $variant->color->name_en }}</span>
                                                    @endif
                                                </div>
                                                <p class="truncate text-[11px] text-slate-400">
                                                    <span class="font-mono">{{ $variant?->sku ?? '—' }}</span>
                                                    · {{ __('Bal.') }} <b
                                                        class="text-slate-600 dark:text-slate-300">{{ $qty($lastMove->balance_after) }}</b>
                                                    @ {{ $lastMove->location?->name_en ?? '—' }}
                                                </p>
                                            </div>

                                            <div class="flex items-center gap-1.5">{!! $chips($v['in'], $v['out'], $v['net']) !!}</div>
                                            <i class="bi bi-chevron-down text-xs text-slate-400 transition"
                                                :class="open && 'rotate-180'"></i>
                                        </div>

                                        {{-- Movement Lines --}}
                                        <div x-show="open" x-collapse>
                                            <div
                                                class="divide-y divide-slate-100 border-t border-slate-200/70 bg-white dark:divide-white/5 dark:border-white/10 dark:bg-slate-900">
                                                @foreach ($v['moves'] as $i => $m)
                                                    @php [$tone, $dot] = $toneOf($m); @endphp
                                                    <div wire:key="move-{{ $m->id }}"
                                                        @if ($i >= \App\Livewire\Admin\Inventory\StockMovementList::PREVIEW) x-show="more" x-cloak @endif
                                                        class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-3.5 py-2.5 text-xs transition hover:bg-slate-50/70 dark:hover:bg-white/[0.02] sm:grid-cols-[9rem_4.5rem_5.5rem_minmax(0,1fr)_minmax(0,1fr)_7.5rem_auto]">
                                                        <span class="{{ $badge . $tone }} w-fit">
                                                            <span
                                                                class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $label($m->type) }}
                                                        </span>
                                                        <span
                                                            class="text-right text-sm sm:text-left">{!! $signed($m) !!}</span>
                                                        <span class="tabular-nums text-slate-500 dark:text-slate-400">
                                                            {{ __('Bal.') }} <b
                                                                class="text-slate-800 dark:text-slate-100">{{ $qty($m->balance_after) }}</b>
                                                        </span>
                                                        <span class="truncate text-slate-500 dark:text-slate-400">
                                                            <i class="bi bi-geo-alt"></i>
                                                            {{ $m->location?->name_en ?? '—' }}
                                                        </span>
                                                        <span
                                                            class="truncate font-mono font-semibold text-slate-600 dark:text-slate-300">
                                                            {{ $this->referenceLabel($m, $purchaseNos, $saleNos) }}
                                                            @if ($m->supplier)
                                                                <span class="font-sans font-normal text-slate-400">·
                                                                    {{ $m->supplier->name_en }}</span>
                                                            @endif
                                                        </span>
                                                        <span
                                                            class="tabular-nums text-slate-400">{{ $m->created_at?->format('d M · H:i') }}</span>
                                                        <button type="button"
                                                            wire:click="view(@js((string) $m->id))"
                                                            title="{{ __('View details') }}"
                                                            class="justify-self-end rounded-lg p-1.5 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-white/10">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                    </div>
                                                @endforeach

                                                @if ($hidden > 0)
                                                    <button type="button" @click="more = !more"
                                                        class="flex w-full items-center justify-center gap-1.5 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50/60 dark:text-indigo-300 dark:hover:bg-white/[0.03]">
                                                        <span
                                                            x-show="!more">{{ __('Show :n more', ['n' => $hidden]) }}</span>
                                                        <span x-show="more" x-cloak>{{ __('Show less') }}</span>
                                                        <i class="bi bi-chevron-down transition"
                                                            :class="more && 'rotate-180'"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pill Pagination Footer --}}
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$products" />
            </div>
        @endif
    </div>

    {{-- View Movement Modal --}}
    @if ($c = $this->current)
        @php
            [$tone, $dot] = $toneOf($c);
            $out = $this->isOut($c);
            $cImg = $this->variantImage($c->variant);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-view-{{ $c->id }}" @keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                        <i class="bi {{ $out ? 'bi-box-arrow-up' : 'bi-box-arrow-in-down' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-base font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ __('Stock movement') }} · <span class="font-mono">#{{ $c->id }}</span>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $c->created_at?->format('d M Y · H:i') }} · {{ $c->location?->name_en }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    <div
                        class="flex flex-wrap items-center gap-3.5 rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        @if ($cImg)
                            <img src="{{ $cImg }}" alt=""
                                class="h-14 w-14 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                        @else
                            <span
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-200/70 text-slate-400 dark:bg-white/10"><i
                                    class="bi bi-image text-xl"></i></span>
                        @endif
                        <div class="min-w-0 flex-1 basis-40">
                            <p class="truncate font-bold text-slate-900 dark:text-white">
                                {{ $c->variant?->product?->name_en ?? '—' }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $c->variant?->name_en ?? '—' }} · <span
                                    class="font-mono">{{ $c->variant?->sku ?? '—' }}</span></p>
                            <span class="mt-1.5 {{ $badge . $tone }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $label($c->type) }}</span>
                        </div>
                        <div class="ml-auto text-right">
                            <p class="text-2xl">{!! $signed($c) !!}</p>
                            <p class="text-xs tabular-nums text-slate-400">{{ __('Bal.') }} <b
                                    class="text-slate-700 dark:text-slate-200">{{ $qty($c->balance_after) }}</b></p>
                        </div>
                    </div>

                    @php
                        $details = [
                            __('Location') =>
                                ($c->location?->name_en ?? '—') .
                                ($c->location?->code ? ' (' . $c->location->code . ')' : ''),
                            __('Supplier') => $c->supplier?->name_en ?? '—',
                            __('Reference') => $this->referenceLabel($c, $purchaseNos, $saleNos),
                            __('Unit cost') => $c->unit_cost !== null ? $money($c->unit_cost) : '—',
                            __('Value') =>
                                $c->unit_cost !== null
                                    ? $money(abs((float) $c->quantity) * (float) $c->unit_cost)
                                    : '—',
                            __('Date') => $c->created_at?->format('d M Y · H:i') ?? '—',
                        ];
                        if ($canSeeAll && ($c->client_id ?? null)) {
                            $details[__('Client')] = '#' . $c->client_id;
                        }
                    @endphp
                    <dl class="grid gap-2 sm:grid-cols-2">
                        @foreach ($details as $text => $value)
                            <div
                                class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-white/[0.03]">
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $text }}</dt>
                                <dd
                                    class="truncate text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($c->note)
                        <p
                            class="rounded-xl bg-amber-50/70 px-3.5 py-2.5 text-xs text-slate-700 dark:bg-amber-500/10 dark:text-slate-300">
                            <i class="bi bi-sticky mr-1 text-amber-500"></i> {{ $c->note }}
                        </p>
                    @endif
                </div>

                <div
                    class="flex justify-end border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2">{{ __('Close') }}</button>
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
</div>
