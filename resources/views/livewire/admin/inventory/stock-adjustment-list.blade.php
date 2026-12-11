{{-- resources/views/livewire/admin/inventory/stock-adjustment-list.blade.php --}}
@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $dateInput = $input . ' [color-scheme:light] dark:[color-scheme:dark]';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $approveBtn =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-500/30 transition hover:bg-emerald-700 disabled:opacity-60';
    $dangerBtn =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-700 disabled:opacity-60';
    $soft =
        'inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 disabled:pointer-events-none disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $iconBtn =
        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $step =
        'mr-1.5 inline-flex h-4 w-4 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white';
    $err = 'mt-1 text-xs text-rose-500';
    $menuItem =
        'flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5';
    $pageBtn =
        'flex h-9 min-w-9 items-center justify-center rounded-lg px-2.5 text-sm font-medium tabular-nums transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';

    $num = fn($v) => number_format((int) $v);
    $money = fn($v) => number_format((float) $v, 2);
    $signed = fn($v) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs((int) $v));
    $diffTone = fn($d) => $d > 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : ($d < 0
            ? 'text-rose-600 dark:text-rose-400'
            : 'text-slate-400');

    // status => [label, tone, dot]
    $statusOf = [
        'draft' => [__('Draft'), 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300', 'bg-amber-500'],
        'approved' => [
            __('Approved'),
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
            'bg-emerald-500',
        ],
        'cancelled' => [
            __('Cancelled'),
            'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400',
            'bg-slate-400',
        ],
    ];
    $statusBadge = function (string $s) use ($statusOf, $badge) {
        [$text, $tone, $dot] = $statusOf[$s] ?? [ucfirst($s), 'bg-slate-100 text-slate-500', 'bg-slate-400'];

        return '<span class="' .
            $badge .
            $tone .
            '"><span class="h-1.5 w-1.5 rounded-full ' .
            $dot .
            '"></span>' .
            e($text) .
            '</span>';
    };

    $reasonOf = $this->reasons;
    $reasonBadge = function (?string $r) use ($reasonOf, $badge) {
        [$text, $icon, $tone] = $reasonOf[$r] ?? [ucfirst((string) $r), 'bi-dot', 'bg-slate-100 text-slate-600'];

        return '<span class="' . $badge . $tone . '"><i class="bi ' . $icon . '"></i>' . e($text) . '</span>';
    };

    // image (click to preview) or initials
    $thumb = function (?string $url, string $name, string $size = 'h-10 w-10', bool $zoom = true) {
        if (!$url) {
            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-lg bg-slate-100 text-base text-slate-300 dark:bg-white/10"><i class="bi bi-image"></i></span>';
        }

        $img = '<img src="' . e($url) . '" alt="" loading="lazy" class="h-full w-full object-cover">';

        if (!$zoom) {
            return '<span class="block ' .
                $size .
                ' shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-white/10">' .
                $img .
                '</span>';
        }

        $data = e(json_encode(['src' => $url, 'name' => $name]));

        return '<button type="button" aria-label="' .
            e(__('Preview image')) .
            '" @click.stop="preview = ' .
            $data .
            '" class="group relative ' .
            $size .
            ' shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">' .
            $img .
            '<span class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i class="bi bi-arrows-fullscreen text-[10px]"></i></span></button>';
    };
    $pthumb = fn(?string $url, string $name, string $size = 'h-11 w-11') => $url
        ? '<img src="' .
            e($url) .
            '" alt="" loading="lazy" class="' .
            $size .
            ' shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">'
        : '<span class="flex ' .
            $size .
            ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
            e(mb_strtoupper(mb_substr($name ?: '?', 0, 2))) .
            '</span>';
    $swatch = fn(?string $code) => $code
        ? '<span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full ring-1 ring-black/10 dark:ring-white/20" style="background-color: ' .
            e($code) .
            '"></span>'
        : '';

    // row "more" menu (desktop + mobile)
    $rowMenu = function ($adj) use ($iconBtn, $menuItem) {
        $id = e(json_encode((string) $adj->id));
        $items =
            '<button type="button" @click="open = false" wire:click="openView(' .
            $id .
            ')" class="' .
            $menuItem .
            '"><i class="bi bi-eye text-slate-400"></i>' .
            e(__('View')) .
            '</button>';
        if ($adj->status === 'draft') {
            $items .=
                '<button type="button" @click="open = false" wire:click="openEdit(' .
                $id .
                ')" class="' .
                $menuItem .
                '"><i class="bi bi-pencil text-slate-400"></i>' .
                e(__('Edit')) .
                '</button>';
            $items .=
                '<button type="button" @click="open = false" wire:click="askConfirm(\'cancel\', ' .
                $id .
                ')" class="' .
                $menuItem .
                '"><i class="bi bi-x-circle text-slate-400"></i>' .
                e(__('Cancel adjustment')) .
                '</button>';
        }
        if (in_array($adj->status, ['draft', 'cancelled'], true)) {
            $items .=
                '<div class="my-1 h-px bg-slate-100 dark:bg-white/10"></div><button type="button" @click="open = false" wire:click="askConfirm(\'delete\', ' .
                $id .
                ')" class="' .
                $menuItem .
                ' !text-rose-600 dark:!text-rose-400"><i class="bi bi-trash3"></i>' .
                e(__('Delete')) .
                '</button>';
        }

        return '<div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">' .
            '<button type="button" @click="open = !open" aria-label="' .
            e(__('More actions')) .
            '" class="' .
            $iconBtn .
            '"><i class="bi bi-three-dots-vertical"></i></button>' .
            '<div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute right-0 z-20 mt-1 w-48 overflow-hidden rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">' .
            $items .
            '</div></div>';
    };

    $counts = $this->statusCounts;
    $adjustments = $this->adjustments;

    // Tiles double as status filters
    $tiles = [
        [
            '',
            __('All adjustments'),
            $counts->sum(),
            'bi-clipboard-data',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            'draft',
            __('Waiting approval'),
            $counts['draft'] ?? 0,
            'bi-hourglass-split',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            'approved',
            __('Approved'),
            $counts['approved'] ?? 0,
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        [
            'cancelled',
            __('Cancelled'),
            $counts['cancelled'] ?? 0,
            'bi-x-circle',
            'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400',
        ],
    ];

    $periods = [
        'day' => __('Day'),
        'week' => __('Week'),
        'month' => __('Month'),
        'custom' => __('Custom'),
        'all' => __('All time'),
    ];
    $currentLabel = ['day' => __('Today'), 'week' => __('This week'), 'month' => __('This month')][$period] ?? '';
    $isStepper = in_array($period, ['day', 'week', 'month'], true);
    $periodLabel = $this->periodLabel;
    $otherFilters = $search !== '' || $status !== '' || $locationId !== '' || $reason !== '';
    $filtered = $otherFilters || $period !== 'day' || $anchor !== '' || $dateFrom !== '' || $dateTo !== '';
    $targets =
        'search,status,locationId,reason,period,anchor,dateFrom,dateTo,setPeriod,shift,goToCurrent,perPage,gotoPage,nextPage,previousPage,clearFilters';

    // ---- Pagination window: 1 … 4 5 6 … 20 ----
    $curPage = $adjustments->currentPage();
    $lastPage = $adjustments->lastPage();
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
    $toTop = "\$el.closest('[data-card]').scrollIntoView({ behavior: 'smooth', block: 'start' })";
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Correct stock for damaged, expired, lost or found items. Stock only changes after approval.') }}
        </p>
        <button type="button" wire:click="openCreate" class="{{ $primary }}">
            <i class="bi bi-plus-lg"></i> {{ __('New adjustment') }}
        </button>
    </div>

    {{-- Tiles: click to filter by status --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $k => [$key, $text, $value, $icon, $tone])
            <button type="button" wire:key="tile-{{ $k }}"
                wire:click="$set('status', '{{ $key }}')"
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition hover:shadow-md dark:bg-slate-900 {{ $status === $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tabular-nums text-slate-900 dark:text-white">{{ number_format($value) }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div data-card
        class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Filters --}}
        <div class="space-y-3 border-b border-slate-100 p-4 dark:border-white/10">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                        placeholder="{{ __('Search number or note…') }}">
                </div>
                <select wire:model.live="locationId" aria-label="{{ __('Location') }}"
                    class="{{ $input }} lg:w-52">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($this->locations as $l)
                        <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                    @endforeach
                </select>
                <select wire:model.live="reason" aria-label="{{ __('Reason') }}" class="{{ $input }} lg:w-44">
                    <option value="">{{ __('All reasons') }}</option>
                    @foreach ($reasonOf as $key => [$text])
                        <option value="{{ $key }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/5" role="group"
                    aria-label="{{ __('Date filter') }}">
                    @foreach ($periods as $key => $text)
                        <button type="button" wire:key="period-{{ $key }}"
                            wire:click="setPeriod('{{ $key }}')"
                            aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $period === $key ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white' }}">
                            {{ $text }}
                        </button>
                    @endforeach
                </div>

                @if ($isStepper)
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="shift(-1)"
                            class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"
                            aria-label="{{ __('Previous') }}"><i class="bi bi-chevron-left text-xs"></i></button>
                        <span
                            class="min-w-[9.5rem] text-center text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $periodLabel }}</span>
                        <button type="button" wire:click="shift(1)"
                            class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"
                            aria-label="{{ __('Next') }}"><i class="bi bi-chevron-right text-xs"></i></button>
                    </div>
                    <input type="date" value="{{ $this->anchorValue }}"
                        wire:change="$set('anchor', $event.target.value)" aria-label="{{ __('Jump to date') }}"
                        class="{{ $dateInput }} !w-auto !py-1.5 text-xs">
                    @unless ($this->isCurrentPeriod)
                        <button type="button" wire:click="goToCurrent" class="{{ $soft }}"><i
                                class="bi bi-calendar-check"></i> {{ $currentLabel }}</button>
                    @endunless
                @elseif ($period === 'custom')
                    <label
                        class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">{{ __('From') }}
                        <input type="date" wire:model.live="dateFrom" max="{{ $dateTo ?: '' }}"
                            class="{{ $dateInput }} !w-auto !py-1.5 text-xs"></label>
                    <label
                        class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">{{ __('To') }}
                        <input type="date" wire:model.live="dateTo" min="{{ $dateFrom ?: '' }}"
                            class="{{ $dateInput }} !w-auto !py-1.5 text-xs"></label>
                @endif

                @if ($filtered)
                    <button type="button" wire:click="clearFilters"
                        class="ml-auto text-xs font-semibold text-slate-500 transition hover:text-rose-600 dark:text-slate-400">
                        <i class="bi bi-x-circle"></i> {{ __('Reset filters') }}</button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short wire:target="{{ $targets }}"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($adjustments->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-clipboard-data"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No stock adjustments') }}
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($period !== 'all')
                        {{ __('Nothing found for :period.', ['period' => $periodLabel]) }}
                    @elseif ($otherFilters)
                        {{ __('Try changing your search or filters.') }}
                    @else
                        {{ __('Create your first adjustment to correct stock.') }}
                    @endif
                </p>
                @if ($period !== 'all')
                    <button type="button" wire:click="setPeriod('all')"
                        class="{{ $soft }} mt-4">{{ __('Show all dates') }}</button>
                @endif
            </div>
        @else
            {{-- ============ Desktop table ============ --}}
            <div class="hidden overflow-x-auto md:block" wire:loading.class="opacity-60"
                wire:target="{{ $targets }}">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-white/10">
                            <th class="px-5 py-3 font-semibold">{{ __('Adjustment') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Location') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Reason') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Items') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Date') }}</th>
                            <th class="w-28 px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($adjustments as $adj)
                            @php $date = $adj->approved_at ?? $adj->created_at; @endphp
                            <tr wire:key="adj-{{ $adj->id }}"
                                class="text-slate-700 transition hover:bg-slate-50/80 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                <td class="px-5 py-3">
                                    <button type="button" wire:click="openView(@js((string) $adj->id))"
                                        class="font-mono text-sm font-semibold text-slate-900 transition hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $adj->adjustment_no }}</button>
                                    @if ($adj->note)
                                        <p class="max-w-[16rem] truncate text-xs text-slate-400"
                                            title="{{ $adj->note }}">{{ $adj->note }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <p class="text-slate-600 dark:text-slate-300">
                                        {{ $adj->location?->name_en ?? '—' }}</p>
                                    @if ($adj->location?->code)
                                        <p class="font-mono text-xs text-slate-400">{{ $adj->location->code }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3">{!! $reasonBadge($adj->reason) !!}</td>
                                <td class="px-3 py-3">{!! $statusBadge($adj->status) !!}</td>
                                <td
                                    class="px-3 py-3 text-right text-base font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $num($adj->items_count) }}</td>
                                <td class="px-3 py-3 text-xs">
                                    <p class="tabular-nums text-slate-700 dark:text-slate-300">
                                        {{ $date?->format('d M Y, H:i') }}</p>
                                    <p class="text-slate-400">{{ $date?->diffForHumans() }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($adj->status === 'draft' && $this->canApprove)
                                            <button type="button"
                                                wire:click="askConfirm('approve', @js((string) $adj->id))"
                                                title="{{ __('Approve') }}" aria-label="{{ __('Approve') }}"
                                                class="{{ $iconBtn }} hover:!bg-emerald-50 hover:!text-emerald-600 dark:hover:!bg-emerald-500/10"><i
                                                    class="bi bi-check2-circle"></i></button>
                                        @endif
                                        <button type="button" wire:click="openView(@js((string) $adj->id))"
                                            title="{{ __('View') }}" aria-label="{{ __('View') }}"
                                            class="{{ $iconBtn }}"><i class="bi bi-eye"></i></button>
                                        {!! $rowMenu($adj) !!}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ============ Mobile list ============ --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($adjustments as $adj)
                    @php $date = $adj->approved_at ?? $adj->created_at; @endphp
                    <div wire:key="adj-m-{{ $adj->id }}"
                        class="flex items-start gap-3 px-4 py-3 text-slate-700 dark:text-slate-200">
                        <button type="button" wire:click="openView(@js((string) $adj->id))"
                            class="min-w-0 flex-1 text-left">
                            <p class="font-mono text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $adj->adjustment_no }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $adj->location?->name_en ?? '—' }} ·
                                {{ $date?->format('d M, H:i') }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                {!! $statusBadge($adj->status) !!}
                                {!! $reasonBadge($adj->reason) !!}
                            </div>
                        </button>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <p class="text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $num($adj->items_count) }}
                                <span class="text-[11px] font-medium text-slate-400">{{ __('items') }}</span>
                            </p>
                            {!! $rowMenu($adj) !!}
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ============ Footer: summary + rows per page + pager ============ --}}
            <div
                class="flex flex-col gap-4 border-t border-slate-100 px-5 py-4 dark:border-white/10 lg:flex-row lg:items-center lg:justify-between">
                <p class="text-center text-xs text-slate-500 dark:text-slate-400 lg:text-left">
                    {{ __('Showing') }}
                    <b
                        class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ $adjustments->firstItem() }}–{{ $adjustments->lastItem() }}</b>
                    {{ __('of') }}
                    <b
                        class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($adjustments->total()) }}</b>
                </p>

                <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-end">
                    <label class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ __('Rows') }}</span>
                        <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                            class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-700 ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                            @foreach (\App\Livewire\Admin\Inventory\StockAdjustmentList::PER_PAGE as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>

                    @if ($lastPage > 1)
                        <nav role="navigation" aria-label="{{ __('Page navigation') }}"
                            class="flex items-center gap-1">
                            <button type="button" wire:click="previousPage" wire:loading.attr="disabled"
                                @click="{{ $toTop }}" @disabled($adjustments->onFirstPage())
                                aria-label="{{ __('Previous') }}"
                                class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-chevron-left text-xs"></i></button>

                            @foreach ($pagerItems as $n => $p)
                                @if ($p === '…')
                                    <span wire:key="pg-gap-{{ $n }}"
                                        class="flex h-9 w-7 items-center justify-center text-slate-400">…</span>
                                @elseif ($p === $curPage)
                                    <span wire:key="pg-{{ $p }}" aria-current="page"
                                        class="{{ $pageBtn }} bg-gradient-to-br from-indigo-500 to-violet-600 font-semibold text-white shadow-sm shadow-indigo-500/30">{{ $p }}</span>
                                @else
                                    <button type="button" wire:key="pg-{{ $p }}"
                                        wire:click="gotoPage({{ $p }})" @click="{{ $toTop }}"
                                        aria-label="{{ __('Go to page :page', ['page' => $p]) }}"
                                        class="{{ $pageBtn }} text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ $p }}</button>
                                @endif
                            @endforeach

                            <button type="button" wire:click="nextPage" wire:loading.attr="disabled"
                                @click="{{ $toTop }}" @disabled(!$adjustments->hasMorePages())
                                aria-label="{{ __('Next') }}"
                                class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-chevron-right text-xs"></i></button>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- ===================================================================
         Create / edit modal
         =================================================================== --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-form" @keydown.escape.window="if (!preview) $wire.closeForm()">
            <form wire:submit="save" role="dialog" aria-modal="true" x-data="{
                next(el) {
                        const all = [...$el.closest('form').querySelectorAll('[data-qty-input]')];
                        const n = all[all.indexOf(el) + 1];
                        if (n) { n.focus();
                            n.select(); }
                    },
                    valid(r) { return r.qty !== '' && r.qty !== null && Number.isFinite(Number(r.qty)) },
                    get rows() { return Object.values(this.$wire.items || {}) },
                    get changed() { return this.rows.filter(r => this.valid(r) && Number(r.qty) !== Number(r.system)).length },
                    get net() { return this.rows.reduce((s, r) => this.valid(r) ? s + (Number(r.qty) - Number(r.system)) : s, 0) },
            }"
                class="relative flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi bi-sliders"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit adjustment') : __('New adjustment') }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Saved as a draft. Stock only changes when it is approved.') }}</p>
                    </div>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="relative min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="formLocationId" class="{{ $label }}">{{ __('Stock location') }}
                                <span class="text-rose-500">*</span></label>
                            <select id="formLocationId" wire:model.live="formLocationId"
                                class="{{ $input }} @error('formLocationId') !ring-rose-400 @enderror">
                                <option value="">{{ __('Select location') }}</option>
                                @foreach ($this->locations as $l)
                                    <option value="{{ $l->id }}">
                                        {{ $l->name_en }}{{ $l->code ? ' (' . $l->code . ')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('formLocationId')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="formNote" class="{{ $label }}">{{ __('Note') }}</label>
                            <input id="formNote" type="text" wire:model="formNote" class="{{ $input }}"
                                placeholder="{{ __('e.g. Water damage in back storage') }}">
                            @error('formNote')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <p class="{{ $label }}">{{ __('Reason') }} <span class="text-rose-500">*</span>
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach (['damaged', 'expired', 'lost', 'found', 'other'] as $key)
                                @php
                                    [$text, $icon, $tone] = $reasonOf[$key];
                                    $on = $formReason === $key;
                                @endphp
                                <button type="button" wire:key="reason-{{ $key }}"
                                    wire:click="$set('formReason', '{{ $key }}')"
                                    aria-pressed="{{ $on ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold ring-1 transition {{ $on ? 'bg-indigo-50 text-indigo-700 ring-2 ring-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-300' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/5' }}">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-lg {{ $tone }}"><i
                                            class="bi {{ $icon }}"></i></span>
                                    {{ $text }}
                                </button>
                            @endforeach
                        </div>
                        @error('formReason')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Products: 1) choose a product  2) choose its variants  3) enter quantities --}}
                    <section class="space-y-4">
                        <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}
                            <span
                                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] dark:bg-white/10">{{ count($items) }}</span>
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>
                        @error('items')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror

                        @if ($formLocationId === '')
                            <p
                                class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="bi bi-info-circle"></i> {{ __('Select a location first.') }}
                            </p>
                        @endif

                        @php $ap = $this->activeProduct; @endphp

                        {{-- Step 1: product --}}
                        <div wire:key="product-picker" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape.stop="open = false">
                            <label class="{{ $label }}"><span
                                    class="{{ $step }}">1</span>{{ __('Choose a product') }}</label>

                            @if ($ap)
                                <div
                                    class="flex items-center gap-3 rounded-2xl bg-indigo-50/60 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                                    {!! $pthumb($this->productImage($ap), $ap->name_en ?? '', 'h-12 w-12') !!}
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $ap->name_en }}</p>
                                        <p class="text-xs text-slate-400">{{ $ap->name_kh ?: '—' }} ·
                                            {{ trans_choice('{1} :count variant|[2,*] :count variants', $ap->variants()->count()) }}
                                        </p>
                                    </div>
                                    <button type="button" wire:click="clearProduct" class="{{ $soft }}"><i
                                            class="bi bi-arrow-left-right"></i> {{ __('Change') }}</button>
                                </div>
                            @else
                                <button type="button"
                                    @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                    :aria-expanded="open"
                                    class="{{ $input }} flex items-center justify-between text-left"
                                    @disabled($formLocationId === '')>
                                    <span class="flex items-center gap-2 text-slate-400"><i class="bi bi-search"></i>
                                        {{ __('Search and select a product…') }}</span>
                                    <i class="bi bi-chevron-down text-xs transition-transform"
                                        :class="open && 'rotate-180'"></i>
                                </button>

                                <div x-show="open" x-cloak
                                    class="mt-2 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                    <input type="search" x-ref="search"
                                        wire:model.live.debounce.300ms="productSearch"
                                        @keydown.enter.prevent="$wire.addByCode()" class="{{ $input }}"
                                        placeholder="{{ __('Product name, SKU or barcode…') }}">
                                    <p class="mt-1.5 px-1 text-[11px] text-slate-400"><i class="bi bi-upc-scan"></i>
                                        {{ __('Scan or type an exact SKU / barcode and press Enter to add it directly.') }}
                                    </p>

                                    <div class="mt-2 max-h-72 space-y-0.5 overflow-y-auto"
                                        wire:loading.class="opacity-60" wire:target="productSearch">
                                        @forelse ($this->productResults as $pr)
                                            <button type="button" wire:key="pr-{{ $pr['id'] }}"
                                                wire:click="selectProduct('{{ $pr['id'] }}')"
                                                @click="open = false"
                                                class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                                {!! $pthumb($pr['image'], $pr['name']) !!}
                                                <span class="min-w-0 flex-1">
                                                    <span
                                                        class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pr['name'] }}</span>
                                                    <span
                                                        class="block truncate text-xs text-slate-400">{{ $pr['name_kh'] ?: '—' }}
                                                        ·
                                                        {{ trans_choice('{1} :count variant|[2,*] :count variants', $pr['variants']) }}</span>
                                                </span>
                                                @if ($pr['added'])
                                                    <span
                                                        class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i
                                                            class="bi bi-check2"></i> {{ $pr['added'] }}</span>
                                                @endif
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
                            @php
                                $variants = $this->variantResults;
                                $remaining = $variants->where('added', false)->count();
                            @endphp
                            <div
                                class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-white/10">
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><span
                                            class="{{ $step }}">2</span>{{ __('Choose variants') }}</span>
                                    <button type="button" wire:click="addAllVariants" @disabled($remaining === 0)
                                        class="{{ $soft }}">
                                        <i class="bi bi-check2-all"></i> {{ __('Add all') }}
                                        @if ($remaining)
                                            <span class="tabular-nums text-slate-400">{{ $remaining }}</span>
                                        @endif
                                    </button>
                                </div>
                                <div class="border-b border-slate-100 p-2 dark:border-white/10">
                                    <div class="relative">
                                        <i
                                            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                                        <input type="search" wire:model.live.debounce.250ms="variantSearch"
                                            @keydown.enter.prevent class="{{ $input }} !py-2 pl-9 text-xs"
                                            placeholder="{{ __('Filter by SKU, barcode, color or size…') }}">
                                    </div>
                                </div>
                                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5"
                                    wire:loading.class="opacity-60"
                                    wire:target="variantSearch,toggleVariant,addAllVariants">
                                    @forelse ($variants as $v)
                                        <button type="button" wire:key="v-{{ $v['variant_id'] }}"
                                            wire:click="toggleVariant('{{ $v['variant_id'] }}')"
                                            aria-pressed="{{ $v['added'] ? 'true' : 'false' }}"
                                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition {{ $v['added'] ? 'bg-emerald-50/40 dark:bg-emerald-500/5' : 'hover:bg-indigo-50/60 dark:hover:bg-white/5' }}">
                                            {!! $thumb($v['image'], $v['name'], 'h-11 w-11', false) !!}
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-white">
                                                    {!! $swatch($v['color_code']) !!}<span
                                                        class="truncate">{{ $v['meta'] ?: $v['sku'] }}</span></span>
                                                <span
                                                    class="block truncate font-mono text-xs text-slate-400">{{ $v['sku'] }}
                                                    @if ($v['barcode'])
                                                        · {{ $v['barcode'] }}
                                                    @endif
                                                </span>
                                            </span>
                                            <span
                                                class="shrink-0 text-right text-[11px] text-slate-400">{{ __('On hand') }}
                                                <span
                                                    class="block text-sm font-semibold tabular-nums text-slate-900 dark:text-white">{{ $num($v['system']) }}</span></span>
                                            @if ($v['added'])
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-white"><i
                                                        class="bi bi-check2"></i></span>
                                            @else
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                        class="bi bi-plus-lg"></i></span>
                                            @endif
                                        </button>
                                    @empty
                                        <p class="px-4 py-6 text-center text-xs text-slate-400">
                                            {{ __('No variants match.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        {{-- Step 3: counted quantities, grouped by product --}}
                        <div>
                            <p class="{{ $label }}"><span
                                    class="{{ $step }}">3</span>{{ __('Enter counted quantities') }}</p>

                            @if (empty($items))
                                <div
                                    class="flex flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-white/10">
                                    <span
                                        class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-white/10"><i
                                            class="bi bi-box-seam"></i></span>
                                    <p class="mt-2 text-xs text-slate-400">{{ __('No products added yet.') }}</p>
                                </div>
                            @else
                                @php $lineGroups = collect($items)->groupBy(fn($it) => $it['product_id'] ?? ''); @endphp
                                <div class="space-y-4">
                                    @foreach ($lineGroups as $pid => $rows)
                                        @php $firstRow = $rows->first(); @endphp
                                        <div wire:key="group-{{ $pid }}"
                                            class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                                            <div
                                                class="flex items-center gap-3 bg-slate-50 px-4 py-3 dark:bg-white/[0.04]">
                                                {!! $pthumb($firstRow['product_image'] ?? null, $firstRow['product_name'] ?? '', 'h-10 w-10') !!}
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $firstRow['product_name'] ?? '—' }}</p>
                                                    <p class="text-xs text-slate-400">
                                                        {{ trans_choice('{1} :count variant|[2,*] :count variants', $rows->count()) }}
                                                    </p>
                                                </div>
                                                <button type="button"
                                                    wire:click="removeProduct('{{ $pid }}')"
                                                    wire:confirm="{{ __('Remove all variants of this product?') }}"
                                                    class="{{ $soft }} hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10"><i
                                                        class="bi bi-trash3"></i></button>
                                            </div>

                                            <div class="divide-y divide-slate-100 dark:divide-white/5">
                                                @foreach ($rows as $item)
                                                    @php $id = $item['variant_id']; @endphp
                                                    <div wire:key="item-{{ $id }}" class="p-3"
                                                        x-data="{
                                                            get d() {
                                                                const r = $wire.items?.['{{ $id }}'];
                                                                if (!r || r.qty === '' || r.qty === null || !Number.isFinite(Number(r.qty))) return null;
                                                                return Number(r.qty) - Number(r.system);
                                                            },
                                                        }">
                                                        <div class="flex items-center gap-3">
                                                            {!! $thumb($item['image'], $item['name'] . ($item['meta'] ? ' - ' . $item['meta'] : ''), 'h-12 w-12') !!}
                                                            <div class="min-w-0 flex-1">
                                                                <p
                                                                    class="flex items-center gap-1.5 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                                    {!! $swatch($item['color_code']) !!}<span
                                                                        class="truncate">{{ $item['meta'] ?: $item['sku'] }}</span>
                                                                </p>
                                                                <p class="truncate font-mono text-xs text-slate-400">
                                                                    {{ $item['sku'] }}</p>
                                                            </div>
                                                            <span
                                                                class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold tabular-nums"
                                                                :class="d === null || d === 0 ?
                                                                    'bg-slate-100 text-slate-400 dark:bg-white/10' : (
                                                                        d > 0 ?
                                                                        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' :
                                                                        'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300'
                                                                        )"
                                                                x-text="d === null || d === 0 ? '±0' : (d > 0 ? '+' : '−') + Math.abs(d)"></span>
                                                            <button type="button"
                                                                wire:click="removeVariant('{{ $id }}')"
                                                                aria-label="{{ __('Remove') }}"
                                                                title="{{ __('Remove') }}"
                                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                                    class="bi bi-trash3"></i></button>
                                                        </div>

                                                        <div
                                                            class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-[6rem_1fr_1fr_1.5fr]">
                                                            <div>
                                                                <p class="{{ $label }}">{{ __('On hand') }}
                                                                </p>
                                                                <p
                                                                    class="rounded-xl bg-slate-100 px-3.5 py-2.5 text-sm font-semibold tabular-nums text-slate-500 dark:bg-white/5 dark:text-slate-400">
                                                                    {{ $num($item['system']) }}</p>
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="{{ $label }}">{{ __('Counted') }}</label>
                                                                <input type="number" min="0" step="1"
                                                                    inputmode="numeric" data-qty-input
                                                                    wire:model.blur="items.{{ $id }}.qty"
                                                                    @keydown.enter.prevent="next($el)"
                                                                    @focus="$el.select()"
                                                                    class="{{ $input }} font-semibold tabular-nums @error("items.$id.qty") !ring-rose-400 @enderror">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="{{ $label }}">{{ __('Unit cost') }}</label>
                                                                <input type="number" min="0" step="any"
                                                                    wire:model.blur="items.{{ $id }}.cost"
                                                                    class="{{ $input }} tabular-nums"
                                                                    placeholder="0.00">
                                                            </div>
                                                            <div class="col-span-2 sm:col-span-1">
                                                                <label
                                                                    class="{{ $label }}">{{ __('Note') }}</label>
                                                                <input type="text" maxlength="255"
                                                                    wire:model.blur="items.{{ $id }}.note"
                                                                    class="{{ $input }}"
                                                                    placeholder="{{ __('Optional') }}">
                                                            </div>
                                                        </div>

                                                        @foreach ($errors->get("items.$id.*") as $messages)
                                                            <p class="mt-2 text-xs text-rose-500">{{ $messages[0] }}
                                                            </p>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div
                    class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        <b class="font-semibold tabular-nums text-slate-900 dark:text-white" x-text="changed"></b>
                        {{ __('changed') }}
                        <span class="mx-1 text-slate-300 dark:text-slate-600">·</span> {{ __('Net') }}
                        <b class="font-semibold tabular-nums"
                            :class="net === 0 ? 'text-slate-900 dark:text-white' : (net > 0 ?
                                'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400')"
                            x-text="(net > 0 ? '+' : (net < 0 ? '−' : '')) + Math.abs(net)"></b>
                    </p>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeForm"
                            class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="{{ $primary }}">
                            <i wire:loading wire:target="save" class="bi bi-arrow-repeat animate-spin"></i>
                            {{ $editingId ? __('Save changes') : __('Save draft') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

    {{-- ===================================================================
         Detail modal
         =================================================================== --}}
    @if ($viewId && ($detail = $this->detail))
        @php
            $adj = $detail['adj'];
            $dStats = $detail['stats'];
            $dRows = $detail['rows'];
            $statTiles = [
                [__('Lines'), $num($dStats['total']), 'text-slate-900 dark:text-white'],
                [__('Added'), '+' . $num($dStats['plus']), $diffTone(1)],
                [__('Removed'), '−' . $num(abs($dStats['minus'])), $diffTone(-1)],
                [
                    __('Net change'),
                    $signed($dStats['net']),
                    $dStats['net'] === 0 ? 'text-slate-900 dark:text-white' : $diffTone($dStats['net']),
                ],
            ];
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-view-{{ $adj->id }}" @keydown.escape.window="if (!preview) $wire.closeView()">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi bi-clipboard-data"></i></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ $adj->adjustment_no }}</h2>
                            {!! $statusBadge($adj->status) !!}
                        </div>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $adj->location?->name_en ?? '—' }} · {{ $adj->created_at?->format('d M Y, H:i') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeView" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    <div class="flex flex-wrap items-center gap-2">
                        {!! $reasonBadge($adj->reason) !!}
                        @if ($adj->approved_at)
                            <span class="text-xs text-slate-400"><i class="bi bi-check2-circle"></i>
                                {{ __('Approved') }} {{ $adj->approved_at->format('d M Y, H:i') }}</span>
                        @endif
                        @if ($adj->stock_check_id)
                            <a href="{{ route('admin.stock-checks.show', $adj->stock_check_id) }}" wire:navigate
                                class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-300"><i
                                    class="bi bi-link-45deg"></i> {{ __('From a stock check') }}</a>
                        @endif
                    </div>

                    @if ($adj->note)
                        <p
                            class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">
                            <i class="bi bi-chat-left-text mr-1 text-slate-400"></i> {{ $adj->note }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($statTiles as [$text, $value, $tone])
                            <div
                                class="rounded-2xl bg-white p-3.5 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                                <p class="text-xl font-bold leading-none tabular-nums {{ $tone }}">
                                    {{ $value }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($dStats['value'] != 0)
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Estimated value change') }}
                            <b
                                class="font-semibold tabular-nums {{ $diffTone($dStats['value']) }}">{{ $dStats['value'] < 0 ? '−' : '+' }}{{ $money(abs($dStats['value'])) }}</b>
                        </p>
                    @endif

                    @if ($adj->status === 'draft')
                        <p
                            class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="bi bi-info-circle"></i>
                            {{ __('Quantities are a snapshot. The real before and after are recalculated on approval.') }}
                        </p>
                    @endif

                    <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}<span
                            class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span></h3>

                    <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                        <div class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse ($dRows as $r)
                                <div wire:key="vrow-{{ $loop->index }}" class="flex items-center gap-3 px-4 py-3">
                                    {!! $thumb($r['image'], $r['name'] . ($r['meta'] ? ' - ' . $r['meta'] : ''), 'h-11 w-11') !!}
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $r['name'] }}</p>
                                        <p class="flex items-center gap-1.5 truncate text-xs text-slate-400">
                                            {!! $swatch($r['color_code']) !!}
                                            @if ($r['meta'])
                                                <span>{{ $r['meta'] }}</span> ·
                                            @endif
                                            <span class="font-mono">{{ $r['sku'] }}</span>
                                        </p>
                                        @if ($r['note'])
                                            <p class="mt-0.5 truncate text-xs italic text-slate-400">
                                                {{ $r['note'] }}</p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-xs tabular-nums text-slate-400">{{ $num($r['qty_before']) }}
                                            <i class="bi bi-arrow-right text-[10px]"></i>
                                            <b
                                                class="font-semibold text-slate-900 dark:text-white">{{ $num($r['qty_after']) }}</b>
                                        </p>
                                        <p class="text-sm font-bold tabular-nums {{ $diffTone($r['diff']) }}">
                                            {{ $signed($r['diff']) }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="px-4 py-8 text-center text-xs text-slate-400">
                                    {{ __('This adjustment has no lines.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap gap-2">
                        @if ($adj->status === 'draft')
                            <button type="button" wire:click="openEdit(@js((string) $adj->id))"
                                class="{{ $soft }} px-3 py-2"><i class="bi bi-pencil"></i>
                                {{ __('Edit') }}</button>
                            <button type="button" wire:click="askConfirm('cancel', @js((string) $adj->id))"
                                class="{{ $soft }} px-3 py-2"><i class="bi bi-x-circle"></i>
                                {{ __('Cancel') }}</button>
                        @endif
                        @if (in_array($adj->status, ['draft', 'cancelled']))
                            <button type="button" wire:click="askConfirm('delete', @js((string) $adj->id))"
                                class="{{ $soft }} px-3 py-2 hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10"><i
                                    class="bi bi-trash3"></i> {{ __('Delete') }}</button>
                        @endif
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        @if ($adj->status === 'draft' && $this->canApprove)
                            <button type="button" wire:click="askConfirm('approve', @js((string) $adj->id))"
                                class="{{ $approveBtn }}">
                                <i class="bi bi-check2-circle"></i> {{ __('Approve & update stock') }}</button>
                        @elseif ($adj->status === 'draft')
                            <span class="text-xs text-slate-400"><i class="bi bi-lock"></i>
                                {{ __('Needs approval from a manager') }}</span>
                        @else
                            <button type="button" wire:click="closeView"
                                class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================
         Confirm modal
         =================================================================== --}}
    @if ($confirmAction && ($c = $this->confirmAdjustment))
        @php
            [$title, $text, $button, $icon, $iconTone, $btnClass] = match ($confirmAction) {
                'approve' => [
                    __('Approve this adjustment?'),
                    trans_choice(
                        ':n item will be changed at :loc. Stock levels are updated right away and this cannot be undone.|:n items will be changed at :loc. Stock levels are updated right away and this cannot be undone.',
                        $c->items_count,
                        ['n' => $c->items_count, 'loc' => $c->location?->name_en],
                    ),
                    __('Approve'),
                    'bi-check2-circle',
                    'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                    $approveBtn,
                ],
                'cancel' => [
                    __('Cancel this adjustment?'),
                    __('Stock will not be changed. This cannot be undone.'),
                    __('Cancel adjustment'),
                    'bi-x-circle',
                    'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                    $dangerBtn,
                ],
                default => [
                    __('Delete this adjustment?'),
                    __('It will be removed permanently together with its lines.'),
                    __('Delete'),
                    'bi-trash3',
                    'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
                    $dangerBtn,
                ],
            };
        @endphp
        <div class="fixed inset-0 z-[60] flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-confirm-{{ $c->id }}-{{ $confirmAction }}"
            @keydown.escape.window="$wire.closeConfirm()">
            <div role="alertdialog" aria-modal="true"
                class="relative w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl">
                <div class="flex gap-4 px-6 py-6">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-xl {{ $iconTone }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $title }}</h2>
                        <p class="text-xs text-slate-400"><span class="font-mono">{{ $c->adjustment_no }}</span> ·
                            {{ $c->location?->name_en }}</p>
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ $text }}</p>
                    </div>
                </div>
                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeConfirm"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Go back') }}</button>
                    <button type="button" wire:click="runConfirmed" wire:loading.attr="disabled"
                        wire:target="runConfirmed" class="{{ $btnClass }}">
                        <i wire:loading wire:target="runConfirmed" class="bi bi-arrow-repeat animate-spin"></i>
                        {{ $button }}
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
                <i class="bi bi-x-lg"></i></button>
        </figure>
    </div>

    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[80] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
