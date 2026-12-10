@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ';
    $chip = 'inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-bold tabular-nums ';
    $pageBtn =
        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition disabled:pointer-events-none disabled:opacity-40 ';
    $money = fn($v) => number_format((float) $v, 2);
    $qty = fn($v) => rtrim(rtrim(number_format(abs((float) $v), 2), '0'), '.');
    $label = fn($t) => __(\Illuminate\Support\Str::headline((string) $t));
    $canSeeAll = !$this->clientId;

    // tone by direction: in = emerald, out = rose, adjustment = amber, transfer = indigo
    $toneOf = function ($m) {
        $t = (string) $m->type;
        if (str_contains($t, 'adjust')) {
            return ['bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300', 'bg-amber-500'];
        }
        if (str_contains($t, 'transfer')) {
            return ['bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300', 'bg-indigo-500'];
        }

        return $this->isOut($m)
            ? ['bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500']
            : ['bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', 'bg-emerald-500'];
    };

    // signed, coloured quantity of one movement
    $signed = fn($m) => $this->isOut($m)
        ? '<span class="font-bold tabular-nums text-rose-600 dark:text-rose-400">−' . e($qty($m->quantity)) . '</span>'
        : '<span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">+' .
            e($qty($m->quantity)) .
            '</span>';

    // in / out / net chips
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

    // Thumbnail (image, or initials). $zoom = click to open the lightbox.
    $thumb = function (?string $url, string $name, string $size = 'h-12 w-12', bool $zoom = false) {
        if (!$url) {
            $initials = e(mb_strtoupper(mb_substr($name ?: '?', 0, 2)));

            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                $initials .
                '</span>';
        }

        $img = '<img src="' . e($url) . '" alt="" loading="lazy" class="h-full w-full object-cover">';
        $box = $size . ' shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10';

        if (!$zoom) {
            return '<span class="block ' . $box . '">' . $img . '</span>';
        }

        $payload = \Illuminate\Support\Js::from(['src' => $url, 'name' => $name]);

        return '<button type="button" title="' .
            e(__('Preview image')) .
            '" aria-label="' .
            e(__('Preview image')) .
            '" @click.stop="preview = ' .
            $payload .
            '" class="group relative block ' .
            $box .
            ' transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">' .
            $img .
            '<span class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i class="bi bi-arrows-fullscreen text-xs"></i></span></button>';
    };
    $variantThumb = fn($v, $size = 'h-10 w-10') => $thumb(
        $this->variantImage($v),
        $this->variantLabel($v),
        $size,
        true,
    );

    // variant line: name + SKU
    $variantName = fn($v) => trim(
        ($v?->name_en ?? ($v?->name ?? '—')) .
            ($v?->sku ?? ($v?->code ?? $v?->barcode) ? ' · ' . ($v->sku ?? ($v->code ?? $v->barcode)) : ''),
        ' ·',
    );

    // page numbers with gaps: 1 … 4 5 6 … 12
    $pageList = function (int $cur, int $last) {
        $out = [];
        for ($i = 1; $i <= $last; $i++) {
            if ($i === 1 || $i === $last || abs($i - $cur) <= 1) {
                $out[] = $i;
            } elseif (end($out) !== '…') {
                $out[] = '…';
            }
        }

        return $out;
    };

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

    // tabs: every type in range, plus the selected one even when it has 0
    $tabs = collect(['' => $counts->sum()])->merge($counts);
    if ($type !== '' && !$tabs->has($type)) {
        $tabs->put($type, 0);
    }

    $cur = $products->currentPage();
    $last = $products->lastPage();
@endphp

<div class="space-y-5" x-data="{
    preview: null,
    top() { this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' }) },
}">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Every stock in and out, grouped by product and variant.') }}</p>
    </div>

    {{-- Summary tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$text, $value, $icon, $tone])
            <div
                class="flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <div class="min-w-0">
                    <p class="truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $value }}
                    </p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- List card --}}
    <div x-ref="list"
        class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-3 dark:border-white/10">
            @foreach ($tabs as $t => $total)
                <button type="button" wire:key="tab-{{ $t ?: 'all' }}"
                    wire:click="$set('type', @js((string) $t))"
                    class="flex shrink-0 items-center gap-2 border-b-2 px-3 pb-3 pt-1 text-sm font-semibold transition {{ $type === (string) $t ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                    {{ $t !== '' ? $label($t) : __('All') }}
                    <span class="rounded-full bg-slate-100 px-2 text-[11px] dark:bg-white/10">{{ $total }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search product, SKU or note…') }}">
            </div>
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="from" max="{{ $to }}"
                    aria-label="{{ __('From date') }}" title="{{ __('From date') }}"
                    class="{{ $input }} dark:[color-scheme:dark] lg:w-40">
                <span class="text-slate-400">–</span>
                <input type="date" wire:model.live="to" min="{{ $from }}" aria-label="{{ __('To date') }}"
                    title="{{ __('To date') }}" class="{{ $input }} dark:[color-scheme:dark] lg:w-40">
                @if ($from !== now()->toDateString() || $to !== now()->toDateString())
                    <button type="button" wire:click="today" class="{{ $soft }}">{{ __('Today') }}</button>
                @endif
                @if ($from || $to)
                    <button type="button" wire:click="clearDates" title="{{ __('Show all dates') }}"
                        aria-label="{{ __('Show all dates') }}" class="{{ $soft }}"><i
                            class="bi bi-x-lg"></i></button>
                @endif
            </div>
            <select wire:model.live="locationId" aria-label="{{ __('Location') }}"
                class="{{ $input }} lg:w-48">
                <option value="">{{ __('All locations') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
        </div>

        @if ($groups->isNotEmpty())
            <div
                class="flex items-center justify-between gap-2 border-y border-slate-100 bg-slate-50/60 px-4 py-2 dark:border-white/10 dark:bg-white/[0.02]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Product / variant') }}
                </p>
                <div class="flex gap-1.5">
                    <button type="button" @click="$dispatch('groups', true)" class="{{ $soft }}"><i
                            class="bi bi-arrows-expand"></i> {{ __('Expand all') }}</button>
                    <button type="button" @click="$dispatch('groups', false)" class="{{ $soft }}"><i
                            class="bi bi-arrows-collapse"></i> {{ __('Collapse all') }}</button>
                </div>
            </div>
        @endif

        <div wire:loading.delay.short
            wire:target="search,type,locationId,from,to,today,clearDates,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($groups->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-arrow-left-right"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">
                    {{ __('No stock movements found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            {{-- Product groups --}}
            <div class="divide-y divide-slate-100 transition dark:divide-white/5" wire:loading.class="opacity-60"
                wire:target="search,type,locationId,from,to,today,clearDates,perPage,gotoPage,nextPage,previousPage">
                @foreach ($groups as $g)
                    @php $p = $g['product']; @endphp
                    <div wire:key="product-{{ $p->getKey() }}" x-data="{ open: true }"
                        @groups.window="open = $event.detail">

                        {{-- Product header --}}
                        <div role="button" tabindex="0" @click="open = !open" @keydown.enter.prevent="open = !open"
                            :aria-expanded="open"
                            class="flex cursor-pointer flex-wrap items-center gap-3 px-4 py-3.5 transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03] sm:px-5">
                            {!! $thumb($this->productImage($p), $p->name_en ?? '—', 'h-12 w-12', true) !!}
                            <div class="min-w-0 flex-1 basis-40">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">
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
                            <i class="bi bi-chevron-down text-slate-400 transition" :class="open && 'rotate-180'"></i>
                        </div>

                        {{-- Variants --}}
                        <div x-show="open" x-collapse>
                            <div class="space-y-2 px-4 pb-4 sm:px-5">
                                @foreach ($g['variants'] as $v)
                                    @php
                                        $variant = $v['variant'];
                                        $lastMove = $v['last'];
                                        $hidden = max(
                                            0,
                                            $v['moves']->count() -
                                                \App\Livewire\Admin\Inventory\StockMovementList::PREVIEW,
                                        );
                                    @endphp
                                    <div wire:key="variant-{{ $p->getKey() }}-{{ $lastMove->variant_id }}"
                                        x-data="{ open: false, more: false }" @groups.window="open = $event.detail"
                                        class="overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">

                                        {{-- Variant row --}}
                                        <div role="button" tabindex="0" @click="open = !open"
                                            @keydown.enter.prevent="open = !open" :aria-expanded="open"
                                            class="flex cursor-pointer flex-wrap items-center gap-3 p-3 transition hover:bg-slate-100/70 dark:hover:bg-white/[0.04]">
                                            {!! $variantThumb($variant) !!}
                                            <div class="min-w-0 flex-1 basis-36">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $variantName($variant) ?: '—' }}</p>
                                                <p class="truncate text-[11px] text-slate-400">
                                                    {{ trans_choice(':n move|:n moves', $v['moves']->count(), ['n' => $v['moves']->count()]) }}
                                                    · {{ __('Bal.') }} <b
                                                        class="text-slate-600 dark:text-slate-300">{{ $qty($lastMove->balance_after) }}</b>
                                                    @ {{ $lastMove->location?->name_en ?? '—' }}
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-1.5">{!! $chips($v['in'], $v['out'], $v['net']) !!}</div>
                                            <i class="bi bi-chevron-down text-xs text-slate-400 transition"
                                                :class="open && 'rotate-180'"></i>
                                        </div>

                                        {{-- Movements of the variant --}}
                                        <div x-show="open" x-collapse>
                                            <div
                                                class="divide-y divide-slate-200/70 border-t border-slate-200/70 bg-white dark:divide-white/5 dark:border-white/10 dark:bg-slate-900">
                                                @foreach ($v['moves'] as $i => $m)
                                                    @php [$tone, $dot] = $toneOf($m); @endphp
                                                    <div wire:key="move-{{ $m->id }}"
                                                        @if ($i >= \App\Livewire\Admin\Inventory\StockMovementList::PREVIEW) x-show="more" x-cloak @endif
                                                        class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-3 py-2.5 text-xs sm:grid-cols-[9rem_5rem_5rem_minmax(0,1fr)_minmax(0,1fr)_7rem_auto]">
                                                        <span class="{{ $badge . $tone }} w-fit"><span
                                                                class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $label($m->type) }}</span>
                                                        <span
                                                            class="text-right text-sm sm:text-left">{!! $signed($m) !!}</span>
                                                        <span
                                                            class="tabular-nums text-slate-500 dark:text-slate-400">{{ __('Bal.') }}
                                                            <b
                                                                class="text-slate-800 dark:text-slate-100">{{ $qty($m->balance_after) }}</b></span>
                                                        <span class="truncate text-slate-500 dark:text-slate-400"><i
                                                                class="bi bi-geo-alt"></i>
                                                            {{ $m->location?->name_en ?? '—' }}</span>
                                                        <span
                                                            class="truncate font-mono font-semibold text-slate-600 dark:text-slate-300">
                                                            {{ $this->referenceLabel($m, $purchaseNos) }}
                                                            @if ($m->supplier)
                                                                <span class="font-sans font-normal text-slate-400">·
                                                                    {{ $m->supplier->name_en }}</span>
                                                            @endif
                                                        </span>
                                                        <span
                                                            class="tabular-nums text-slate-400">{{ $m->created_at?->format('d M · H:i') }}</span>
                                                        <button type="button"
                                                            wire:click="view(@js((string) $m->id))"
                                                            title="{{ __('View') }}"
                                                            aria-label="{{ __('View') }}"
                                                            class="justify-self-end rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600 dark:hover:bg-white/10"><i
                                                                class="bi bi-eye"></i></button>
                                                    </div>
                                                @endforeach

                                                @if ($hidden > 0)
                                                    <button type="button" @click="more = !more"
                                                        class="flex w-full items-center justify-center gap-1.5 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50/60 dark:text-indigo-300 dark:hover:bg-white/[0.03]">
                                                        <span
                                                            x-show="!more">{{ trans_choice('Show :n more|Show :n more', $hidden, ['n' => $hidden]) }}</span>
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

            {{-- Pagination --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 lg:flex-row">
                <p class="text-xs text-slate-500">
                    {{ __('Showing :from–:to of :total products', ['from' => $products->firstItem(), 'to' => $products->lastItem(), 'total' => $products->total()]) }}
                </p>

                <div class="flex flex-wrap items-center justify-center gap-3">
                    @if ($last > 1)
                        <nav class="flex items-center gap-1" aria-label="{{ __('Pagination') }}">
                            <button type="button" wire:click="previousPage" @click="top()"
                                @disabled($cur <= 1) aria-label="{{ __('Previous page') }}"
                                class="{{ $pageBtn }} text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10"><i
                                    class="bi bi-chevron-left"></i></button>

                            {{-- numbers (tablet / desktop) --}}
                            <div class="hidden items-center gap-1 sm:flex">
                                @foreach ($pageList($cur, $last) as $pg)
                                    @if ($pg === '…')
                                        <span class="px-1 text-xs text-slate-400">…</span>
                                    @else
                                        <button type="button" wire:key="pg-{{ $pg }}"
                                            wire:click="gotoPage({{ $pg }})" @click="top()"
                                            @if ($pg === $cur) aria-current="page" @endif
                                            class="{{ $pageBtn }} {{ $pg === $cur ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/30' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10' }}">{{ $pg }}</button>
                                    @endif
                                @endforeach
                            </div>

                            {{-- compact (mobile) --}}
                            <span
                                class="px-2 text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300 sm:hidden">
                                {{ __('Page :cur of :last', ['cur' => $cur, 'last' => $last]) }}
                            </span>

                            <button type="button" wire:click="nextPage" @click="top()" @disabled($cur >= $last)
                                aria-label="{{ __('Next page') }}"
                                class="{{ $pageBtn }} text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10"><i
                                    class="bi bi-chevron-right"></i></button>
                        </nav>

                        {{-- jump to page --}}
                        <div x-data="{ p: '' }" class="flex items-center gap-1.5 text-xs text-slate-500">
                            <span>{{ __('Go to') }}</span>
                            <input type="number" min="1" max="{{ $last }}" x-model="p"
                                placeholder="{{ $cur }}" aria-label="{{ __('Go to page') }}"
                                @keydown.enter.prevent="if (p) { $wire.gotoPage(Math.min({{ $last }}, Math.max(1, parseInt(p) || 1))); p = ''; top() }"
                                class="h-8 w-14 rounded-lg border-0 bg-slate-50 px-2 text-center text-xs tabular-nums ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-slate-200 dark:ring-white/10">
                        </div>
                    @endif

                    <select wire:model.live="perPage" aria-label="{{ __('Products per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([5, 10, 20] as $size)
                            <option value="{{ $size }}">{{ $size }} {{ __('products') }} /
                                {{ __('page') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    {{-- View modal --}}
    @if ($c = $this->current)
        @php
            [$tone, $dot] = $toneOf($c);
            $out = $this->isOut($c);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-view-{{ $c->id }}" @keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $out ? 'bi-box-arrow-up' : 'bi-box-arrow-in-down' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ __('Stock movement') }} · <span class="font-mono">#{{ $c->id }}</span>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $c->created_at?->format('d M Y · H:i') }} · {{ $c->location?->name_en }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-6 text-sm text-slate-700 dark:text-slate-200">
                    <div
                        class="flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        {!! $variantThumb($c->variant, 'h-14 w-14') !!}
                        <div class="min-w-0 flex-1 basis-40">
                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                {{ $c->variant?->product?->name_en ?? '—' }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $variantName($c->variant) ?: '—' }}</p>
                            <span class="mt-2 {{ $badge . $tone }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $label($c->type) }}</span>
                        </div>
                        <div class="ml-auto text-right">
                            <p class="text-xl">{!! $signed($c) !!}</p>
                            <p class="text-xs tabular-nums text-slate-400">{{ __('Balance after') }} <b
                                    class="text-slate-700 dark:text-slate-200">{{ $qty($c->balance_after) }}</b></p>
                        </div>
                    </div>

                    <section class="space-y-3">
                        <h3 class="{{ $section }}"><i class="bi bi-info-circle"></i> {{ __('Details') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>
                        @php
                            $details = [
                                __('Location') =>
                                    ($c->location?->name_en ?? '—') .
                                    ($c->location?->code ? ' (' . $c->location->code . ')' : ''),
                                __('Supplier') => $c->supplier?->name_en ?? '—',
                                __('Reference') => $this->referenceLabel($c, $purchaseNos),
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
                                    class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/[0.03]">
                                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $text }}</dt>
                                    <dd class="truncate text-right font-semibold tabular-nums">{{ $value }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($c->note)
                            <p
                                class="rounded-xl bg-amber-50/60 px-3 py-2 text-xs text-slate-600 dark:bg-amber-500/5 dark:text-slate-300">
                                <i class="bi bi-sticky text-amber-500"></i> {{ $c->note }}
                            </p>
                        @endif
                    </section>
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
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
</div>
