{{-- resources/views/livewire/admin/inventory/stock-check-list.blade.php --}}
@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $dateInput = $input . ' [color-scheme:light] dark:[color-scheme:dark]';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900';
    $ghost =
        'rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10';
    $chip = 'inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-bold tabular-nums ';
    $pageBtn =
        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition disabled:pointer-events-none disabled:opacity-40 ';
    $navBtn =
        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-100 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10';

    // icon tile per status
    $iconOf = [
        'draft' => ['bi-pencil-square', 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300'],
        'counting' => ['bi-clipboard-data', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300'],
        'completed' => [
            'bi-clipboard-check',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        'cancelled' => ['bi-clipboard-x', 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300'],
    ];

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

    $counts = $this->statusCounts;
    $checks = $this->checks;

    $tiles = [
        [
            __('All checks'),
            $counts->sum(),
            'bi-clipboard',
            'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        ],
        [
            __('Draft'),
            $counts['draft'] ?? 0,
            'bi-pencil-square',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            __('Counting now'),
            $counts['counting'] ?? 0,
            'bi-clipboard-data',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            __('Completed'),
            $counts['completed'] ?? 0,
            'bi-clipboard-check',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
    ];

    $tabs = [
        '' => [__('All'), $counts->sum()],
        'draft' => [__('Draft'), $counts['draft'] ?? 0],
        'counting' => [__('Counting'), $counts['counting'] ?? 0],
        'completed' => [__('Completed'), $counts['completed'] ?? 0],
        'cancelled' => [__('Cancelled'), $counts['cancelled'] ?? 0],
    ];

    // date filter
    $periods = [
        '' => [__('All time'), 'bi-infinity'],
        'day' => [__('Day'), 'bi-calendar-day'],
        'week' => [__('Week'), 'bi-calendar-week'],
        'month' => [__('Month'), 'bi-calendar-month'],
        'custom' => [__('Custom'), 'bi-calendar-range'],
    ];
    $currentLabel = ['day' => __('Today'), 'week' => __('This week'), 'month' => __('This month')][$period] ?? '';
    $isStepper = in_array($period, ['day', 'week', 'month'], true);

    $filtered = $search !== '' || $status !== '' || $locationId !== '' || $period !== '';
    $cur = $checks->currentPage();
    $last = $checks->lastPage();
    $targets =
        'search,status,locationId,period,anchor,dateFrom,dateTo,setPeriod,shift,goToCurrent,perPage,gotoPage,nextPage,previousPage,clearFilters';
@endphp

<div class="space-y-5" x-data="{ top() { this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' }) } }">
    @include('livewire.admin.inventory.partials.toast')

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Count what is on the shelf, compare it with the system and fix the differences.') }}</p>
        <button type="button" wire:click="openCreate" class="{{ $primary }}">
            <i class="bi bi-plus-lg"></i> {{ __('New stock check') }}
        </button>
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
                    <p class="truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ number_format($value) }}</p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- How it works --}}
    <div class="grid gap-2 sm:grid-cols-3">
        @foreach ([['1', 'bi-geo-alt', __('Create'), __('Choose the location you want to count.')], ['2', 'bi-123', __('Count'), __('Start counting and type the real quantity of each item.')], ['3', 'bi-check2-circle', __('Complete'), __('Review the differences and update stock in one click.')]] as [$n, $icon, $title, $text])
            <div
                class="flex items-start gap-3 rounded-2xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                <span
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $n }}</span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white"><i
                            class="bi {{ $icon }} text-slate-400"></i> {{ $title }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- List card --}}
    <div x-ref="list"
        class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Status tabs --}}
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-3 dark:border-white/10">
            @foreach ($tabs as $t => [$text, $total])
                <button type="button" wire:key="tab-{{ $t ?: 'all' }}"
                    wire:click="$set('status', @js((string) $t))"
                    class="flex shrink-0 items-center gap-2 border-b-2 px-3 pb-3 pt-1 text-sm font-semibold transition {{ $status === (string) $t ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                    {{ $text }}
                    <span
                        class="rounded-full bg-slate-100 px-2 text-[11px] dark:bg-white/10">{{ $total }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search check number or note…') }}">
            </div>
            <select wire:model.live="locationId" aria-label="{{ __('Location') }}"
                class="{{ $input }} lg:w-56">
                <option value="">{{ __('All locations') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
            @if ($filtered)
                <button type="button" wire:click="clearFilters" class="{{ $soft }}"><i class="bi bi-x-lg"></i>
                    {{ __('Clear') }}</button>
            @endif
        </div>

        {{-- Date filter --}}
        <div
            class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-4 py-3 dark:border-white/10 dark:bg-white/[0.02] xl:flex-row xl:items-center">
            {{-- period type --}}
            <div class="flex shrink-0 gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1 dark:bg-white/5" role="tablist"
                aria-label="{{ __('Date filter') }}">
                @foreach ($periods as $key => [$text, $icon])
                    <button type="button" role="tab" wire:key="period-{{ $key ?: 'all' }}"
                        wire:click="setPeriod(@js($key))"
                        aria-selected="{{ $period === $key ? 'true' : 'false' }}"
                        class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $period === $key ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-700 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        <i class="bi {{ $icon }}"></i> {{ $text }}
                    </button>
                @endforeach
            </div>

            @if ($isStepper)
                {{-- previous / label / next + jump to date --}}
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5">
                        <button type="button" wire:click="shift(-1)" class="{{ $navBtn }}"
                            aria-label="{{ __('Previous') }}"><i class="bi bi-chevron-left"></i></button>

                        <div
                            class="flex h-10 min-w-[11rem] items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-bold text-slate-900 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                            <i class="bi bi-calendar3 text-indigo-500"></i>
                            <span class="tabular-nums">{{ $this->periodLabel }}</span>
                        </div>

                        <button type="button" wire:click="shift(1)" class="{{ $navBtn }}"
                            aria-label="{{ __('Next') }}"><i class="bi bi-chevron-right"></i></button>
                    </div>

                    <input type="date" wire:model.live="anchor" aria-label="{{ __('Jump to date') }}"
                        class="{{ $dateInput }} !w-auto !py-2">

                    @unless ($this->isCurrentPeriod)
                        <button type="button" wire:click="goToCurrent" class="{{ $soft }} py-2.5">
                            <i class="bi bi-arrow-counterclockwise"></i> {{ $currentLabel }}
                        </button>
                    @endunless
                </div>
            @elseif ($period === 'custom')
                {{-- custom range --}}
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ __('From') }}
                        <input type="date" wire:model.live="dateFrom" max="{{ $dateTo ?: '' }}"
                            class="{{ $dateInput }} !w-auto !py-2">
                    </label>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ __('To') }}
                        <input type="date" wire:model.live="dateTo" min="{{ $dateFrom ?: '' }}"
                            class="{{ $dateInput }} !w-auto !py-2">
                    </label>
                </div>
            @else
                <p class="text-xs text-slate-400"><i class="bi bi-info-circle"></i>
                    {{ __('Showing checks from any date. Pick Day, Week, Month or Custom to narrow it down.') }}</p>
            @endif
        </div>

        @if ($checks->isNotEmpty())
            <div
                class="hidden items-center gap-4 border-y border-slate-100 bg-slate-50/60 px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:border-white/10 dark:bg-white/[0.02] lg:grid lg:grid-cols-[2.75rem_minmax(0,1.3fr)_minmax(0,1fr)_7rem_6rem_8rem_11rem]">
                <span></span>
                <span>{{ __('Check') }}</span>
                <span>{{ __('Location') }}</span>
                <span>{{ __('Status') }}</span>
                <span class="text-right">{{ __('Differences') }}</span>
                <span>{{ __('Date') }}</span>
                <span></span>
            </div>
        @endif

        <div wire:loading.delay.short wire:target="{{ $targets }}"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($checks->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi {{ $period !== '' ? 'bi-calendar-x' : 'bi-clipboard' }}"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No stock checks found') }}
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($period !== '' && $this->periodLabel !== '')
                        {{ __('Nothing found for :period.', ['period' => $this->periodLabel]) }}
                    @elseif ($filtered)
                        {{ __('Try changing your search or filters.') }}
                    @else
                        {{ __('Create your first stock check to get started.') }}
                    @endif
                </p>
                @if ($filtered)
                    <button type="button" wire:click="clearFilters" class="{{ $soft }} mt-4"><i
                            class="bi bi-x-lg"></i> {{ __('Clear filters') }}</button>
                @else
                    <button type="button" wire:click="openCreate" class="{{ $primary }} mt-5"><i
                            class="bi bi-plus-lg"></i>
                        {{ __('New stock check') }}</button>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100 transition dark:divide-white/5" wire:loading.class="opacity-60"
                wire:target="{{ $targets }}">
                @foreach ($checks as $check)
                    @php
                        [$icon, $tone] = $iconOf[$check->status] ?? $iconOf['draft'];
                        $url = route('admin.stock-checks.show', $check);
                        $date = $check->completed_at ?? ($check->started_at ?? $check->created_at);
                        $dateLabel = $check->completed_at
                            ? __('Completed')
                            : ($check->started_at
                                ? __('Started')
                                : __('Created'));
                    @endphp
                    <div wire:key="check-{{ $check->id }}"
                        class="grid grid-cols-[2.75rem_minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3.5 transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03] sm:px-5 lg:grid-cols-[2.75rem_minmax(0,1.3fr)_minmax(0,1fr)_7rem_6rem_8rem_11rem]">

                        <a href="{{ $url }}" wire:navigate
                            class="flex h-11 w-11 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                                class="bi {{ $icon }}"></i></a>

                        {{-- check no + note (+ mobile summary) --}}
                        <div class="min-w-0">
                            <a href="{{ $url }}" wire:navigate
                                class="font-mono text-sm font-bold text-slate-900 transition hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $check->check_no }}</a>
                            @if ($check->note)
                                <p class="truncate text-xs text-slate-400" title="{{ $check->note }}"><i
                                        class="bi bi-sticky"></i> {{ $check->note }}</p>
                            @endif
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 lg:hidden">
                                @include('livewire.admin.inventory.partials.status-badge', [
                                    'status' => $check->status,
                                ])
                                <span><i class="bi bi-geo-alt"></i> {{ $check->location?->name_en ?? '—' }}</span>
                                <span class="tabular-nums text-slate-400">{{ $date?->format('d M · H:i') }}</span>
                            </div>
                        </div>

                        <div class="hidden min-w-0 lg:block">
                            <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                {{ $check->location?->name_en ?? '—' }}</p>
                            <p class="truncate text-xs text-slate-400">
                                {{ collect([$check->location?->code, $check->location?->name_kh])->filter()->implode(' · ') }}
                            </p>
                        </div>

                        <div class="hidden lg:block">
                            @include('livewire.admin.inventory.partials.status-badge', [
                                'status' => $check->status,
                            ])
                        </div>

                        <div class="hidden text-right lg:block">
                            @if (in_array($check->status, ['counting', 'completed']))
                                <span
                                    class="{{ $chip }} {{ $check->items_count ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' }}"
                                    title="{{ __('Items with a difference') }}">{{ $check->items_count ?: '✓ 0' }}</span>
                            @else
                                <span class="text-slate-300 dark:text-slate-600">—</span>
                            @endif
                        </div>

                        <div class="hidden text-xs lg:block">
                            <p class="tabular-nums text-slate-600 dark:text-slate-300">
                                {{ $date?->format('d M Y · H:i') }}</p>
                            <p class="text-slate-400">{{ $dateLabel }} · {{ $date?->diffForHumans() }}</p>
                        </div>

                        {{-- actions --}}
                        <div class="flex items-center justify-end gap-1.5">
                            @switch($check->status)
                                @case('draft')
                                    <button type="button" wire:click="askConfirm('start', @js((string) $check->id))"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-indigo-500/30 transition hover:brightness-110"><i
                                            class="bi bi-play-fill"></i><span
                                            class="hidden sm:inline">{{ __('Start') }}</span></button>
                                @break

                                @case('counting')
                                    <a href="{{ $url }}" wire:navigate
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25"><i
                                            class="bi bi-pencil"></i><span
                                            class="hidden sm:inline">{{ __('Continue') }}</span></a>
                                @break

                                @default
                                    <a href="{{ $url }}" wire:navigate class="{{ $soft }}"><i
                                            class="bi bi-eye"></i><span
                                            class="hidden sm:inline">{{ __('View') }}</span></a>
                            @endswitch

                            @if (in_array($check->status, ['draft', 'counting', 'cancelled']))
                                <div x-data="{ open: false }" class="relative">
                                    <button type="button" @click="open = !open" @click.outside="open = false"
                                        aria-label="{{ __('More actions') }}"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-slate-200"><i
                                            class="bi bi-three-dots-vertical"></i></button>
                                    <div x-show="open" x-cloak x-transition.origin.top.right
                                        class="absolute right-0 z-20 mt-1 w-44 overflow-hidden rounded-xl bg-white p-1 text-left shadow-xl ring-1 ring-slate-200/70 dark:bg-slate-800 dark:ring-white/10">
                                        <a href="{{ $url }}" wire:navigate
                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><i
                                                class="bi bi-box-arrow-up-right text-slate-400"></i>
                                            {{ __('Open') }}</a>
                                        @if (in_array($check->status, ['draft', 'counting']))
                                            <button type="button" @click="open = false"
                                                wire:click="askConfirm('cancel', @js((string) $check->id))"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><i
                                                    class="bi bi-x-circle text-slate-400"></i>
                                                {{ __('Cancel check') }}</button>
                                        @endif
                                        @if (in_array($check->status, ['draft', 'cancelled']))
                                            <button type="button" @click="open = false"
                                                wire:click="askConfirm('delete', @js((string) $check->id))"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"><i
                                                    class="bi bi-trash3"></i> {{ __('Delete') }}</button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 lg:flex-row">
                <p class="text-xs text-slate-500">
                    {{ __('Showing :from–:to of :total checks', ['from' => $checks->firstItem(), 'to' => $checks->lastItem(), 'total' => $checks->total()]) }}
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

                            <button type="button" wire:click="nextPage" @click="top()" @disabled($cur >= $last)
                                aria-label="{{ __('Next page') }}"
                                class="{{ $pageBtn }} text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10"><i
                                    class="bi bi-chevron-right"></i></button>
                        </nav>
                    @endif

                    <select wire:model.live="perPage" aria-label="{{ __('Checks per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                        @foreach (\App\Livewire\Admin\Inventory\StockCheckList::PER_PAGE as $size)
                            <option value="{{ $size }}">{{ $size }} / {{ __('page') }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    {{-- Create modal --}}
    @if ($showCreate)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-create" @keydown.escape.window="$wire.closeCreate()">
            <div class="absolute inset-0" wire:click="closeCreate"></div>
            <form wire:submit="create" role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30"><i
                            class="bi bi-clipboard-plus"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ __('New stock check') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ __('The location cannot be changed after creating.') }}</p>
                    </div>
                    <button type="button" wire:click="closeCreate" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-6">
                    <div>
                        <label for="newLocationId"
                            class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ __('Location') }} <span class="text-rose-500">*</span></label>
                        <select id="newLocationId" wire:model="newLocationId"
                            class="{{ $input }} @error('newLocationId') ring-rose-400 dark:ring-rose-500/60 @enderror">
                            <option value="">{{ __('Select a location…') }}</option>
                            @foreach ($this->locations as $l)
                                <option value="{{ $l->id }}">
                                    {{ $l->name_en }}{{ $l->name_kh ? ' / ' . $l->name_kh : '' }}{{ $l->code ? ' (' . $l->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('newLocationId')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="newNote"
                            class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ __('Note') }} <span
                                class="font-normal text-slate-400">({{ __('optional') }})</span></label>
                        <textarea id="newNote" wire:model="newNote" rows="3" class="{{ $input }}"
                            placeholder="{{ __('e.g. Monthly count, front shelves only') }}"></textarea>
                        @error('newNote')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}
                            </p>
                        @enderror
                    </div>

                    <p
                        class="flex gap-2 rounded-xl bg-indigo-50/60 px-3 py-2 text-xs text-slate-600 dark:bg-indigo-500/5 dark:text-slate-300">
                        <i class="bi bi-info-circle text-indigo-500"></i>
                        {{ __('The check is saved as a draft. Press <Start> when your team is ready to count.') }}
                    </p>
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeCreate"
                        class="{{ $ghost }}">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="create"
                        class="{{ $primary }}">
                        <i wire:loading.remove wire:target="create" class="bi bi-check2"></i>
                        <i wire:loading wire:target="create" class="bi bi-arrow-repeat animate-spin"></i>
                        {{ __('Create') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Confirm modal --}}
    @if ($confirmAction && ($c = $this->confirmCheck))
        @php
            [$title, $text, $button, $icon, $danger] = match ($confirmAction) {
                'start' => [
                    __('Start counting?'),
                    __(
                        'Every item at :loc will be listed with its system quantity so your team can enter what they count.',
                        ['loc' => $c->location?->name_en],
                    ),
                    __('Start counting'),
                    'bi-play-fill',
                    false,
                ],
                'cancel' => [
                    __('Cancel this stock check?'),
                    __('Counts that were entered will not be applied to stock. This cannot be undone.'),
                    __('Yes, cancel it'),
                    'bi-x-circle',
                    true,
                ],
                default => [
                    __('Delete this stock check?'),
                    __('It will be removed permanently together with its lines.'),
                    __('Delete'),
                    'bi-trash3',
                    true,
                ],
            };
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-confirm-{{ $c->id }}" @keydown.escape.window="$wire.closeConfirm()">
            <div class="absolute inset-0" wire:click="closeConfirm"></div>
            <div role="alertdialog" aria-modal="true"
                class="relative w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">
                <div class="flex gap-4 px-6 py-6">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-xl {{ $danger ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $title }}</h2>
                        <p class="mt-0.5 font-mono text-xs font-semibold text-slate-500">{{ $c->check_no }} ·
                            <span class="font-sans">{{ $c->location?->name_en }}</span>
                        </p>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $text }}</p>
                    </div>
                </div>
                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeConfirm"
                        class="{{ $ghost }}">{{ __('Go back') }}</button>
                    <button type="button" wire:click="runConfirmed" wire:loading.attr="disabled"
                        class="{{ $danger ? 'inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-500 disabled:opacity-60' : $primary }}">
                        <i class="bi {{ $icon }}"></i> {{ $button }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
