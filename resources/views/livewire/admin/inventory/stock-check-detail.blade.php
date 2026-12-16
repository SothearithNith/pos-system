{{-- resources/views/livewire/admin/inventory/stock-check-detail.blade.php --}}
@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900';
    $success =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-500/30 transition hover:brightness-110 disabled:opacity-60';
    $danger =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-500 disabled:opacity-60';
    $outline =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50 disabled:opacity-60 dark:bg-white/5 dark:text-slate-200 dark:ring-white/10 dark:hover:bg-white/10';
    $ghost =
        'rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $chip = 'inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-bold tabular-nums ';
    $pageBtn =
        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition disabled:pointer-events-none disabled:opacity-40 ';
    $num = fn($v) => number_format((int) $v);
    $signedNum = fn($v) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs((int) $v));
    $diffTone = fn($d) => $d > 0
        ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300'
        : 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300';

    // Thumbnail (image, or initials). $zoom = click to open the lightbox.
    $thumb = function (?string $url, string $name, string $size = 'h-11 w-11', bool $zoom = true) {
        if (!$url) {
            $initials = e(mb_strtoupper(mb_substr($name ?: '?', 0, 2)));

            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                $initials .
                '</span>';
        }

        $img =
            '<img src="' .
            e($url) .
            '" alt="" loading="lazy" onerror="this.style.display=\'none\'" class="h-full w-full object-cover">';
        $box =
            $size .
            ' shrink-0 overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200 dark:bg-white/5 dark:ring-white/10';

        if (!$zoom) {
            return '<span class="block ' . $box . '">' . $img . '</span>';
        }

        $payload = \Illuminate\Support\Js::from(['src' => $url, 'name' => $name]);

        return '<button type="button" tabindex="-1" title="' .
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

    $check = $stockCheck;
    $counting = $check->status === 'counting';
    $editable = in_array($check->status, ['draft', 'counting'], true);
    $s = $this->stats;
    $filteredCount = $this->filteredLines->count();
    $rows = $this->pageLines;
    $groupStats = $this->groupStats;
    $cur = $page;
    $last = $this->lastPage();
    $from = $filteredCount ? ($cur - 1) * $perPage + 1 : 0;
    $to = min($cur * $perPage, $filteredCount);
    $targets = 'search,filter,perPage,gotoPage,nextPage,previousPage,showAll';

    // line just before this page (to mark the first product as "continued")
    $lineBeforePage = $cur > 1 ? $this->filteredLines->get(($cur - 1) * $perPage - 1) : null;

    // desktop columns of a variant row
    $cols = 'lg:grid-cols-[2.75rem_minmax(0,1fr)_6rem_10.5rem_6.5rem]';

    $headerIcon = [
        'draft' => ['bi-pencil-square', 'from-slate-400 to-slate-600 shadow-slate-500/30'],
        'counting' => ['bi-clipboard-data', 'from-indigo-500 to-violet-600 shadow-indigo-500/30'],
        'completed' => ['bi-clipboard-check', 'from-emerald-500 to-teal-600 shadow-emerald-500/30'],
        'cancelled' => ['bi-clipboard-x', 'from-rose-500 to-pink-600 shadow-rose-500/30'],
    ][$check->status] ?? ['bi-clipboard', 'from-indigo-500 to-violet-600 shadow-indigo-500/30'];

    if ($counting) {
        $tiles = [
            [
                __('Counted'),
                $num($s['counted']) . ' / ' . $num($s['total']),
                'bi-list-check',
                'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
                $s['progress'],
            ],
            [
                __('Matching'),
                $num($s['matched']),
                'bi-check2-circle',
                'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                null,
            ],
            [
                __('Differences'),
                $num($s['diff']),
                'bi-exclamation-diamond',
                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                null,
            ],
            [
                __('Net change (qty)'),
                $signedNum($s['net']),
                'bi-plus-slash-minus',
                $s['net'] < 0
                    ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300'
                    : 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
                null,
            ],
        ];
    } else {
        $tiles = [
            [
                $check->status === 'completed' ? __('Items adjusted') : __('Saved differences'),
                $num($s['total']),
                'bi-boxes',
                'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
                null,
            ],
            [
                __('Stock added (qty)'),
                '+' . $num($s['plus']),
                'bi-box-arrow-in-down',
                'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
                null,
            ],
            [
                __('Stock removed (qty)'),
                '−' . $num(abs($s['minus'])),
                'bi-box-arrow-up',
                'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
                null,
            ],
            [
                __('Net change (qty)'),
                $signedNum($s['net']),
                'bi-plus-slash-minus',
                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                null,
            ],
        ];
    }
@endphp

<div class="space-y-5" x-data="{
    preview: null,
    dirty: false,
    top() { this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' }) },
    next(el) {
        const all = [...document.querySelectorAll('[data-count-input]')];
        const n = all[all.indexOf(el) + 1];
        if (n) {
            n.focus();
            n.select();
        }
    },
}" x-init="window.addEventListener('beforeunload', e => {
    if (dirty) {
        e.preventDefault();
        e.returnValue = '';
    }
})"
    @input="if ($event.target.closest('[data-entry]')) dirty = true" @counts-saved.window="dirty = false"
    @counts-dirty.window="dirty = true" @if ($counting)
    @keydown.window.ctrl.s.prevent="$wire.save()" @keydown.window.meta.s.prevent="$wire.save()"
    @endif>

    @include('livewire.admin.inventory.partials.toast')

    {{-- Back link --}}
    <a href="{{ route('admin.stock-checks') }}" wire:navigate
        class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300">
        <i class="bi bi-arrow-left"></i> {{ __('All stock checks') }}
    </a>

    {{-- Header card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div
            class="flex flex-col gap-4 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-5 py-5 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10 lg:flex-row lg:items-center">
            <span
                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br text-2xl text-white shadow-lg {{ $headerIcon[1] }}"><i
                    class="bi {{ $headerIcon[0] }}"></i></span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-mono text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $check->check_no }}</h1>
                    @include('livewire.admin.inventory.partials.status-badge', [
                        'status' => $check->status,
                    ])
                </div>
                <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                    <span><i class="bi bi-geo-alt"></i> <b
                            class="text-slate-700 dark:text-slate-200">{{ $check->location?->name_en ?? '—' }}</b>
                        @if ($check->location?->code)
                            <span class="font-mono">({{ $check->location->code }})</span>
                        @endif
                    </span>
                    <span><i class="bi bi-calendar3"></i> {{ __('Created') }}
                        {{ $check->created_at?->format('d M Y · H:i') }}</span>
                    @if ($check->started_at)
                        <span><i class="bi bi-play-circle"></i> {{ __('Started') }}
                            {{ $check->started_at->format('d M Y · H:i') }}</span>
                    @endif
                    @if ($check->completed_at)
                        <span><i class="bi bi-check2-circle"></i> {{ __('Completed') }}
                            {{ $check->completed_at->format('d M Y · H:i') }}</span>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($editable)
                    <button type="button" wire:click="$set('confirm', 'cancel')" class="{{ $outline }}"><i
                            class="bi bi-x-circle"></i> {{ __('Cancel check') }}</button>
                @endif
                @if ($check->status === 'draft' && $this->stockCount)
                    <button type="button" wire:click="$set('confirm', 'start')" class="{{ $primary }}"><i
                            class="bi bi-play-fill"></i> {{ __('Start counting') }}</button>
                @endif
            </div>
        </div>

        {{-- Note --}}
        <div class="border-t border-slate-100 px-5 py-3 dark:border-white/10">
            @if ($editingNote)
                <form wire:submit="saveNote" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                    <textarea wire:model="headerNote" rows="2" class="{{ $input }}" placeholder="{{ __('Add a note…') }}"
                        autofocus></textarea>
                    <div class="flex gap-1.5 sm:flex-col">
                        <button type="submit"
                            class="{{ $soft }} !bg-indigo-600 !text-white hover:!bg-indigo-500"><i
                                class="bi bi-check2"></i> {{ __('Save') }}</button>
                        <button type="button" wire:click="$set('editingNote', false)"
                            class="{{ $soft }}">{{ __('Cancel') }}</button>
                    </div>
                </form>
            @else
                <div class="flex items-start gap-2 text-sm">
                    <i class="bi bi-sticky text-amber-500"></i>
                    <p
                        class="flex-1 {{ $check->note ? 'text-slate-600 dark:text-slate-300' : 'italic text-slate-400' }}">
                        {{ $check->note ?: __('No note') }}</p>
                    @if ($editable)
                        <button type="button" wire:click="$set('editingNote', true)" class="{{ $soft }}"><i
                                class="bi bi-pencil"></i> {{ __('Edit') }}</button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($check->status === 'draft')
        {{-- Draft: ready to count --}}
        <div
            class="flex flex-col items-center rounded-2xl bg-white px-6 py-16 text-center ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <span
                class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-3xl text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                    class="bi bi-box-seam"></i></span>
            <p class="mt-4 text-base font-bold text-slate-900 dark:text-white">
                {{ $this->stockCount ? __('Ready to count') : __('Nothing to count yet') }}</p>
            <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
                @if ($this->stockCount)
                    {{ trans_choice('When you start, :n item at this location will be listed with its system quantity.|When you start, all :n items at this location will be listed with their system quantity.', $this->stockCount, ['n' => number_format($this->stockCount)]) }}
                @else
                    {{ __('This location has no stock yet.') }}
                @endif
            </p>
            @if ($this->stockCount)
                <button type="button" wire:click="$set('confirm', 'start')" class="{{ $primary }} mt-6"><i
                        class="bi bi-play-fill"></i> {{ __('Start counting') }}</button>
            @endif
        </div>
    @else
        {{-- Summary tiles --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($tiles as [$text, $value, $icon, $tone, $progress])
                <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                                class="bi {{ $icon }}"></i></span>
                        <div class="min-w-0">
                            <p class="truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $value }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                        </div>
                    </div>
                    @if ($progress !== null)
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                            <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-600 transition-all"
                                style="width: {{ $progress }}%"></div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Lines card --}}
        <div x-ref="list"
            class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

            @if ($counting)
                {{-- Filter tabs --}}
                <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-3 dark:border-white/10">
                    @foreach (['all' => [__('All'), $s['total'], 'bi-grid'], 'pending' => [__('Not counted'), $s['pending'], 'bi-hourglass-split'], 'diff' => [__('Difference'), $s['diff'], 'bi-exclamation-diamond'], 'matched' => [__('Matching'), $s['matched'], 'bi-check2-circle']] as $key => [$text, $total, $icon])
                        <button type="button" wire:key="tab-{{ $key }}"
                            wire:click="$set('filter', '{{ $key }}')"
                            class="flex shrink-0 items-center gap-2 border-b-2 px-3 pb-3 pt-1 text-sm font-semibold transition {{ $filter === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                            <i class="bi {{ $icon }} text-xs"></i> {{ $text }}
                            <span
                                class="rounded-full bg-slate-100 px-2 text-[11px] dark:bg-white/10">{{ number_format($total) }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Search + tools --}}
            <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                        placeholder="{{ __('Search product, SKU, color or size…') }}">
                </div>
                @if ($counting && $s['pending'] > 0)
                    <button type="button" wire:click="$set('confirm', 'match')" class="{{ $soft }} py-2.5"
                        title="{{ __('Fill every uncounted item in this list with its system quantity') }}">
                        <i class="bi bi-check2-all"></i> {{ __('Mark uncounted as matching') }}
                    </button>
                @endif
            </div>

            @if ($counting)
                <p
                    class="flex flex-wrap items-center gap-x-1.5 gap-y-1 border-y border-slate-100 bg-indigo-50/40 px-4 py-2 text-xs text-slate-500 dark:border-white/10 dark:bg-indigo-500/5 dark:text-slate-400">
                    <i class="bi bi-lightbulb text-indigo-500"></i>
                    {{ __('Type the quantity you count, then press') }}
                    <kbd
                        class="rounded-md bg-white px-1.5 font-sans text-[11px] font-semibold ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">Enter</kbd>
                    {{ __('to go to the next item. Press') }}
                    <kbd
                        class="rounded-md bg-white px-1.5 font-sans text-[11px] font-semibold ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">=</kbd>
                    {{ __('when it matches the system. Save anytime with') }}
                    <kbd
                        class="rounded-md bg-white px-1.5 font-sans text-[11px] font-semibold ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">Ctrl
                        + S</kbd>
                </p>
            @endif

            <div wire:loading.delay.short wire:target="{{ $targets }}"
                class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

            @if ($rows->isEmpty())
                <div class="flex flex-col items-center px-6 py-16 text-center">
                    @php
                        [$emptyIcon, $emptyTitle] = match (true) {
                            $search !== '' => ['bi-search', __('No items match “:q”', ['q' => $search])],
                            $counting && $filter === 'pending' => ['bi-emoji-smile', __('Everything has been counted')],
                            $counting && $filter === 'diff' => ['bi-check2-circle', __('No differences so far')],
                            $counting && $filter === 'matched' => ['bi-hourglass-split', __('No matching items yet')],
                            $check->status === 'completed' => [
                                'bi-patch-check',
                                __('All counts matched the system. Nothing was adjusted.'),
                            ],
                            default => ['bi-inbox', __('No counts were saved.')],
                        };
                    @endphp
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                            class="bi {{ $emptyIcon }}"></i></span>
                    <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ $emptyTitle }}</p>
                    @if ($search !== '' || $filter !== 'all')
                        <button type="button" wire:click="showAll"
                            class="{{ $soft }} mt-3">{{ __('Show all items') }}</button>
                    @endif
                </div>
            @else
                {{-- Column header (desktop) --}}
                <div
                    class="hidden items-center gap-4 border-b border-slate-100 bg-slate-50/60 px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:border-white/10 dark:bg-white/[0.02] lg:grid {{ $cols }}">
                    <span></span>
                    <span>{{ __('Variant') }}</span>
                    <span class="text-right">{{ __('System') }}</span>
                    <span class="text-right">{{ __('Counted') }}</span>
                    <span class="text-right">{{ __('Difference') }}</span>
                </div>

                {{-- One card per product --}}
                <div class="space-y-3 p-3 transition sm:p-4" wire:loading.class="opacity-60"
                    wire:target="{{ $targets }}">
                    @foreach ($rows->groupBy('product_id') as $pid => $items)
                        @php
                            $first = $items->first();
                            $g = $groupStats[$pid] ?? ['total' => $items->count(), 'counted' => 0, 'diff' => 0];
                            $isContinued =
                                $loop->first && $lineBeforePage && $lineBeforePage['product_id'] === (string) $pid;
                            $allDone = $g['total'] > 0 && $g['counted'] === $g['total'];
                        @endphp

                        <section wire:key="group-{{ $pid }}"
                            class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">

                            {{-- Product header --}}
                            <header class="flex items-center gap-3 bg-slate-50 px-4 py-3 dark:bg-white/[0.04] sm:px-5">
                                {!! $thumb($first['product_image'], $first['name'], 'h-12 w-12') !!}
                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                        {{ $first['name'] }}
                                        @if ($isContinued)
                                            <span
                                                class="ml-1 text-[11px] font-medium italic text-slate-400">({{ __('continued') }})</span>
                                        @endif
                                    </h3>
                                    <p class="truncate text-[11px] text-slate-400">
                                        @if ($first['name_kh'])
                                            {{ $first['name_kh'] }} ·
                                        @endif
                                        {{ trans_choice(':n variant|:n variants', $g['total'], ['n' => $g['total']]) }}
                                    </p>
                                </div>
                                @if ($counting)
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        @if ($g['diff'] > 0)
                                            <span
                                                class="{{ $chip }} bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
                                                title="{{ __('Differences') }}"><i
                                                    class="bi bi-exclamation-diamond mr-1"></i>{{ $g['diff'] }}</span>
                                        @endif
                                        <span
                                            class="{{ $chip }} {{ $allDone ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-200/70 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                            @if ($allDone)
                                                <i class="bi bi-check2 mr-1"></i>
                                            @endif{{ $g['counted'] }}/{{ $g['total'] }}
                                        </span>
                                    </div>
                                @endif
                            </header>

                            {{-- Variant rows --}}
                            <div class="divide-y divide-slate-100 dark:divide-white/5">
                                @foreach ($items as $line)
                                    @php
                                        $id = $line['variant_id'];
                                        $variantTitle = $line['meta'] ?: __('Standard');
                                        $title = trim($line['name'] . ($line['meta'] ? ' · ' . $line['meta'] : ''));
                                    @endphp

                                    @if ($counting)
                                        {{-- Editable row --}}
                                        @php
                                            $hasNote = filled($entries[$id]['note'] ?? null);
                                            $diffChip =
                                                '<span x-show="d === null" class="text-slate-300 dark:text-slate-600">—</span>' .
                                                '<span x-show="d === 0" x-cloak class="' .
                                                $chip .
                                                'gap-1 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><i class="bi bi-check2"></i>' .
                                                e(__('Match')) .
                                                '</span>' .
                                                '<span x-show="d !== null && d !== 0" x-cloak x-text="(d > 0 ? \'+\' : \'−\') + Math.abs(d)" :class="d > 0 ? \'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300\' : \'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300\'" class="' .
                                                $chip .
                                                'min-w-[2.75rem] justify-center"></span>';
                                        @endphp
                                        <div wire:key="line-{{ $id }}" data-entry x-data="{
                                            sys: {{ (int) $line['system_qty'] }},
                                            noteOpen: {{ $hasNote ? 'true' : 'false' }},
                                            get c() {
                                                const v = this.$wire.entries?.['{{ $id }}']?.qty;
                                                if (v === null || v === undefined || v === '') return null;
                                                const n = Number(v);
                                                return Number.isFinite(n) ? n : null;
                                            },
                                            get d() { return this.c === null ? null : this.c - this.sys },
                                            fill() {
                                                this.$refs.qty.value = this.sys;
                                                this.$refs.qty.dispatchEvent(new Event('input', { bubbles: true }));
                                                this.$dispatch('counts-dirty');
                                                this.next(this.$refs.qty);
                                            },
                                        }"
                                            :class="d === null ? 'bg-white dark:bg-transparent' : (d === 0 ?
                                                'bg-emerald-50/50 dark:bg-emerald-500/[0.05]' :
                                                'bg-amber-50/60 dark:bg-amber-500/[0.06]')"
                                            class="grid grid-cols-[2.75rem_minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4 py-3 transition-colors sm:px-5 {{ $cols }}">

                                            {!! $thumb($line['image'], $title) !!}

                                            <div class="min-w-0">
                                                <div class="flex items-start gap-2">
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="flex items-center gap-1.5 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                            @if ($line['color_code'])
                                                                <span
                                                                    class="h-3 w-3 shrink-0 rounded-full ring-1 ring-slate-300 dark:ring-white/20"
                                                                    style="background-color: {{ $line['color_code'] }}"></span>
                                                            @endif
                                                            <span class="truncate">{{ $variantTitle }}</span>
                                                        </p>
                                                        <p class="truncate text-[11px] text-slate-400">
                                                            <span
                                                                class="font-mono font-semibold text-slate-500 dark:text-slate-400">{{ $line['sku'] }}</span>
                                                            <span class="lg:hidden">· {{ __('System') }} <b
                                                                    class="text-slate-600 dark:text-slate-300">{{ $num($line['system_qty']) }}</b></span>
                                                        </p>
                                                    </div>
                                                    <button type="button" tabindex="-1"
                                                        @click="noteOpen = !noteOpen; $nextTick(() => noteOpen && $refs.note.focus())"
                                                        :class="noteOpen ? 'text-amber-500' :
                                                            'text-slate-300 dark:text-slate-600'"
                                                        title="{{ __('Add a note') }}"
                                                        aria-label="{{ __('Add a note') }}"
                                                        class="shrink-0 rounded-lg p-1 transition hover:bg-slate-100 hover:text-amber-500 dark:hover:bg-white/10"><i
                                                            class="bi bi-sticky"></i></button>
                                                </div>
                                                <input x-show="noteOpen" x-cloak x-ref="note" type="text"
                                                    maxlength="255" wire:model="entries.{{ $id }}.note"
                                                    placeholder="{{ __('Note, e.g. 2 damaged, found in back room') }}"
                                                    class="mt-2 w-full rounded-lg border-0 bg-amber-50/60 px-2.5 py-1.5 text-xs text-slate-700 ring-1 ring-amber-200/70 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-400 dark:bg-amber-500/5 dark:text-slate-200 dark:ring-amber-500/20">
                                                <div class="mt-1.5 lg:hidden">{!! $diffChip !!}</div>
                                            </div>

                                            <p
                                                class="hidden text-right text-sm font-semibold tabular-nums text-slate-500 dark:text-slate-400 lg:block">
                                                {{ $num($line['system_qty']) }}</p>

                                            <div>
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <input type="number" min="0" step="1"
                                                        inputmode="numeric" data-count-input x-ref="qty"
                                                        wire:model="entries.{{ $id }}.qty"
                                                        @keydown.enter.prevent="next($el)"
                                                        @keydown.equal.prevent="fill()" @focus="$el.select()"
                                                        placeholder="—" aria-label="{{ __('Counted quantity') }}"
                                                        class="h-10 w-20 rounded-xl border-0 px-2.5 text-right text-sm font-bold tabular-nums text-slate-900 ring-1 transition placeholder:font-normal placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:text-white sm:w-24 @error("entries.$id.qty") bg-rose-50 ring-rose-400 dark:bg-rose-500/10 dark:ring-rose-500/60 @else bg-white ring-slate-200 dark:bg-slate-800 dark:ring-white/10 @enderror">
                                                    <button type="button" @click="fill()" tabindex="-1"
                                                        title="{{ __('Same as system (:n)', ['n' => $line['system_qty']]) }}"
                                                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-600 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-emerald-500/15 dark:hover:text-emerald-300">=</button>
                                                </div>
                                                @error("entries.$id.qty")
                                                    <p
                                                        class="mt-1 text-right text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                                        {{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div class="hidden text-right lg:block">{!! $diffChip !!}</div>
                                        </div>
                                    @else
                                        {{-- Read-only row --}}
                                        @php $d = (int) $line['difference_qty']; @endphp
                                        <div wire:key="line-{{ $id }}"
                                            class="grid grid-cols-[2.75rem_minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3 sm:px-5 {{ $cols }}">
                                            {!! $thumb($line['image'], $title) !!}
                                            <div class="min-w-0">
                                                <p
                                                    class="flex items-center gap-1.5 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    @if ($line['color_code'])
                                                        <span
                                                            class="h-3 w-3 shrink-0 rounded-full ring-1 ring-slate-300 dark:ring-white/20"
                                                            style="background-color: {{ $line['color_code'] }}"></span>
                                                    @endif
                                                    <span class="truncate">{{ $variantTitle }}</span>
                                                </p>
                                                <p class="truncate text-[11px] text-slate-400">
                                                    <span
                                                        class="font-mono font-semibold text-slate-500 dark:text-slate-400">{{ $line['sku'] }}</span>
                                                    <span class="lg:hidden">· {{ $num($line['system_qty']) }} → <b
                                                            class="text-slate-700 dark:text-slate-200">{{ $num($line['counted_qty']) }}</b></span>
                                                </p>
                                                @if ($line['note'])
                                                    <p
                                                        class="mt-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                                        <i class="bi bi-sticky text-amber-500"></i>
                                                        {{ $line['note'] }}
                                                    </p>
                                                @endif
                                            </div>
                                            <p
                                                class="hidden text-right text-sm tabular-nums text-slate-500 dark:text-slate-400 lg:block">
                                                {{ $num($line['system_qty']) }}</p>
                                            <p
                                                class="hidden text-right text-sm font-bold tabular-nums text-slate-900 dark:text-white lg:block">
                                                {{ $num($line['counted_qty']) }}</p>
                                            <div class="text-right"><span
                                                    class="{{ $chip }} {{ $diffTone($d) }}">{{ $signedNum($d) }}</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div
                    class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 lg:flex-row">
                    <p class="text-xs text-slate-500">
                        {{ __('Showing :from–:to of :total items', ['from' => number_format($from), 'to' => number_format($to), 'total' => number_format($filteredCount)]) }}
                    </p>

                    <div class="flex flex-wrap items-center justify-center gap-3">
                        @if ($last > 1)
                            <nav class="flex items-center gap-1" aria-label="{{ __('Pagination') }}">
                                <button type="button" wire:click="previousPage" @click="top()"
                                    @disabled($cur <= 1) aria-label="{{ __('Previous page') }}"
                                    class="{{ $pageBtn }} text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10"><i
                                        class="bi bi-chevron-left"></i></button>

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

                                <span
                                    class="px-2 text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300 sm:hidden">
                                    {{ __('Page :cur of :last', ['cur' => $cur, 'last' => $last]) }}
                                </span>

                                <button type="button" wire:click="nextPage" @click="top()"
                                    @disabled($cur >= $last) aria-label="{{ __('Next page') }}"
                                    class="{{ $pageBtn }} text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10"><i
                                        class="bi bi-chevron-right"></i></button>
                            </nav>

                            <div x-data="{ p: '' }" class="flex items-center gap-1.5 text-xs text-slate-500">
                                <span>{{ __('Go to') }}</span>
                                <input type="number" min="1" max="{{ $last }}" x-model="p"
                                    placeholder="{{ $cur }}" aria-label="{{ __('Go to page') }}"
                                    @keydown.enter.prevent="if (p) { $wire.gotoPage(Math.min({{ $last }}, Math.max(1, parseInt(p) || 1))); p = ''; top() }"
                                    class="h-8 w-14 rounded-lg border-0 bg-slate-50 px-2 text-center text-xs tabular-nums ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-slate-200 dark:ring-white/10">
                            </div>
                        @endif

                        <select wire:model.live="perPage" aria-label="{{ __('Items per page') }}"
                            class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                            @foreach (\App\Livewire\Admin\Inventory\StockCheckDetail::PER_PAGE as $size)
                                <option value="{{ $size }}">{{ $size }} {{ __('items') }} /
                                    {{ __('page') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
        </div>

        {{-- Floating action bar (counting) --}}
        @if ($counting)
            <div class="sticky bottom-3 z-30">
                <div
                    class="flex flex-col gap-3 rounded-2xl bg-white/95 px-4 py-3 shadow-xl shadow-slate-900/10 ring-1 ring-slate-200/70 backdrop-blur dark:bg-slate-900/95 dark:ring-white/10 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3 text-sm">
                        <span x-show="dirty" x-cloak
                            class="flex items-center gap-2 font-semibold text-amber-600 dark:text-amber-300">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-amber-500"></span>
                            {{ __('Unsaved changes') }}
                        </span>
                        <span x-show="!dirty" class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                            <i class="bi bi-cloud-check text-emerald-500"></i> {{ __('All changes saved') }}
                        </span>
                        <span class="hidden h-4 w-px bg-slate-200 dark:bg-white/10 sm:block"></span>
                        <span class="hidden text-xs tabular-nums text-slate-500 sm:inline">
                            {{ __(':done of :total counted', ['done' => number_format($s['counted']), 'total' => number_format($s['total'])]) }}
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                            class="{{ $outline }} flex-1 sm:flex-none">
                            <i wire:loading.remove wire:target="save" class="bi bi-floppy"></i>
                            <i wire:loading wire:target="save" class="bi bi-arrow-repeat animate-spin"></i>
                            {{ __('Save counts') }}
                        </button>
                        @if ($this->canApprove)
                            <button type="button" wire:click="askComplete" wire:loading.attr="disabled"
                                wire:target="askComplete" class="{{ $success }} flex-1 sm:flex-none">
                                <i class="bi bi-check2-circle"></i> {{ __('Review & complete') }}
                            </button>
                        @else
                            <span class="hidden items-center gap-1.5 text-xs text-slate-400 md:flex"><i
                                    class="bi bi-lock"></i>
                                {{ __('A manager must complete this check') }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Complete modal --}}
    @if ($showComplete && $counting)
        @php $preview = $this->differencePreview; @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-complete" @keydown.escape.window="$wire.set('showComplete', false)">
            <div class="absolute inset-0" wire:click="$set('showComplete', false)"></div>
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50 px-6 py-5 dark:border-white/10 dark:from-emerald-500/10 dark:via-slate-900 dark:to-teal-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-xl text-white shadow-lg shadow-emerald-500/30"><i
                            class="bi bi-clipboard-check"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ __('Complete stock check') }} · <span
                                class="font-mono">{{ $check->check_no }}</span></h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Your counts will be saved and stock at :loc will be updated.', ['loc' => $check->location?->name_en]) }}
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showComplete', false)"
                        aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-6 text-sm text-slate-700 dark:text-slate-200">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ([[__('Counted'), $num($s['counted']), ''], [__('To adjust'), $num($s['diff']), 'text-amber-600 dark:text-amber-300'], [__('Added'), '+' . $num($s['plus']), 'text-sky-600 dark:text-sky-300'], [__('Removed'), '−' . $num(abs($s['minus'])), 'text-rose-600 dark:text-rose-400']] as [$text, $value, $tone])
                            <div class="rounded-xl bg-slate-50 px-3 py-2.5 text-center dark:bg-white/[0.03]">
                                <p class="text-lg font-bold tabular-nums {{ $tone }}">{{ $value }}
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($s['diff'])
                        <p
                            class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-xs dark:bg-white/[0.03]">
                            <span
                                class="text-slate-500 dark:text-slate-400">{{ __('Estimated value change (average cost)') }}</span>
                            <b
                                class="tabular-nums {{ $s['value'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-sky-600 dark:text-sky-300' }}">
                                {{ $s['value'] < 0 ? '−' : '+' }}{{ number_format(abs($s['value']), 2) }}</b>
                        </p>
                    @endif

                    @if ($s['pending'] > 0)
                        <p
                            class="flex gap-2 rounded-xl bg-amber-50/70 px-3 py-2.5 text-xs text-amber-800 ring-1 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/20">
                            <i class="bi bi-exclamation-triangle-fill text-amber-500"></i>
                            <span><b>{{ trans_choice(':n item was not counted.|:n items were not counted.', $s['pending'], ['n' => number_format($s['pending'])]) }}</b>
                                {{ __('They will keep their current system quantity.') }}</span>
                        </p>
                    @endif

                    <section class="space-y-3">
                        <h3 class="{{ $section }}"><i class="bi bi-arrow-left-right"></i>
                            {{ __('Adjustments') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>
                        @if ($preview->isEmpty())
                            <p
                                class="rounded-xl bg-emerald-50/60 px-3 py-3 text-center text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="bi bi-check2-circle"></i>
                                {{ __('No differences. Stock will not change.') }}
                            </p>
                        @else
                            <div
                                class="divide-y divide-slate-100 overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:divide-white/5 dark:ring-white/10">
                                @foreach ($preview->take(10) as $p)
                                    <div class="flex items-center gap-3 px-3 py-2.5">
                                        {!! $thumb($p['image'], $p['name'], 'h-9 w-9', false) !!}
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ $p['name'] }}</p>
                                            <p class="truncate text-[11px] text-slate-400"><span
                                                    class="font-mono">{{ $p['sku'] }}</span>
                                                @if ($p['meta'])
                                                    · {{ $p['meta'] }}
                                                @endif
                                            </p>
                                        </div>
                                        <span
                                            class="text-xs tabular-nums text-slate-500">{{ $num($p['system_qty']) }}
                                            <i class="bi bi-arrow-right"></i>
                                            <b
                                                class="text-slate-800 dark:text-slate-100">{{ $num($p['system_qty'] + $p['diff']) }}</b></span>
                                        <span
                                            class="{{ $chip }} {{ $diffTone($p['diff']) }} min-w-[2.75rem] justify-center">{{ $signedNum($p['diff']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                            @if ($preview->count() > 10)
                                <p class="text-center text-xs text-slate-500">
                                    {{ trans_choice('and :n more item|and :n more items', $preview->count() - 10, ['n' => $preview->count() - 10]) }}
                                </p>
                            @endif
                        @endif
                    </section>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-center text-xs text-slate-400 sm:text-left"><i class="bi bi-info-circle"></i>
                        {{ __('This cannot be undone.') }}</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showComplete', false)"
                            class="{{ $ghost }}">{{ __('Keep counting') }}</button>
                        <button type="button" wire:click="complete" wire:loading.attr="disabled"
                            wire:target="complete" class="{{ $success }}">
                            <i wire:loading.remove wire:target="complete" class="bi bi-check2-all"></i>
                            <i wire:loading wire:target="complete" class="bi bi-arrow-repeat animate-spin"></i>
                            {{ __('Complete & update stock') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Confirm modal (start / cancel / match) --}}
    @if ($confirm)
        @php
            [$title, $text, $button, $icon, $isDanger, $method] = match ($confirm) {
                'start' => [
                    __('Start counting?'),
                    __('Every item at this location will be listed with its system quantity.'),
                    __('Start counting'),
                    'bi-play-fill',
                    false,
                    'start',
                ],
                'cancel' => [
                    __('Cancel this stock check?'),
                    __('Counts will not be applied to stock. This cannot be undone.'),
                    __('Yes, cancel it'),
                    'bi-x-circle',
                    true,
                    'cancel',
                ],
                default => [
                    __('Mark uncounted items as matching?'),
                    trans_choice(
                        'The uncounted item in this list will get its system quantity as the counted quantity. Only do this if you checked it.|The :n uncounted items in this list will get their system quantity as the counted quantity. Only do this if you checked them.',
                        $this->filteredLines->filter(fn($l) => $this->qtyOf($l) === null)->count(),
                        ['n' => $this->filteredLines->filter(fn($l) => $this->qtyOf($l) === null)->count()],
                    ),
                    __('Mark as matching'),
                    'bi-check2-all',
                    false,
                    'matchVisible',
                ],
            };
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-confirm-{{ $confirm }}" @keydown.escape.window="$wire.set('confirm', null)">
            <div class="absolute inset-0" wire:click="$set('confirm', null)"></div>
            <div role="alertdialog" aria-modal="true"
                class="relative w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">
                <div class="flex gap-4 px-6 py-6">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-xl {{ $isDanger ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $title }}</h2>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $text }}</p>
                    </div>
                </div>
                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="$set('confirm', null)"
                        class="{{ $ghost }}">{{ __('Go back') }}</button>
                    <button type="button" wire:click="{{ $method }}" wire:loading.attr="disabled"
                        class="{{ $isDanger ? $danger : $primary }}">
                        <i class="bi {{ $icon }}"></i> {{ $button }}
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
</div>
