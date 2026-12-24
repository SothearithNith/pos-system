@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $dateInput = $input . ' [color-scheme:light] dark:[color-scheme:dark]';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 disabled:cursor-wait disabled:opacity-60 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 dark:focus-visible:ring-offset-slate-900';
    $ghost =
        'rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 disabled:cursor-wait disabled:opacity-60 dark:text-slate-300 dark:hover:bg-white/10';
    $chip = 'inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-bold tabular-nums ';
    $pageBtn =
        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition disabled:pointer-events-none disabled:opacity-40 ';
    $navBtn =
        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-100 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10';
    // CSS spinner: takes the colour of the text around it
    $spinner = 'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';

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
        [__('All checks'), $counts->sum(), 'bi-clipboard', 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'],
        [__('Draft'), $counts['draft'] ?? 0, 'bi-pencil-square', 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
        [__('Counting now'), $counts['counting'] ?? 0, 'bi-clipboard-data', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300'],
        [__('Completed'), $counts['completed'] ?? 0, 'bi-clipboard-check', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
    ];

    $tabs = [
        '' => [__('All'), $counts->sum()],
        'draft' => [__('Draft'), $counts['draft'] ?? 0],
        'counting' => [__('Counting'), $counts['counting'] ?? 0],
        'completed' => [__('Completed'), $counts['completed'] ?? 0],
        'cancelled' => [__('Cancelled'), $counts['cancelled'] ?? 0],
    ];

    $filtered = $search !== '' || $status !== '' || $locationId !== '';
    $cur = $checks->currentPage();
    $last = $checks->lastPage();
    $targets = 'search,status,locationId,dateFrom,dateTo,perPage,gotoPage,nextPage,previousPage,clearFilters';
@endphp

<div class="space-y-5" x-data="{ top() { this.$refs.list?.scrollIntoView({ behavior: 'smooth', block: 'start' }) } }">
    @include('livewire.admin.inventory.partials.toast')

    {{-- Processing overlay: blocks further clicks while saving --}}
    <div wire:loading.flex wire:target="create,runConfirmed" role="status" aria-live="polite"
        class="fixed inset-0 z-[80] cursor-wait items-center justify-center bg-slate-900/40 backdrop-blur-[2px]">
        <div
            class="flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-semibold text-slate-700 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10">
            <span class="h-6 w-6 animate-spin rounded-full border-[3px] border-indigo-600 border-t-transparent"></span>
            {{ __('Processing…') }}
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Count what is on the shelf, compare it with the system and fix the differences.') }}</p>
        <button type="button" wire:click="openCreate" wire:loading.attr="disabled" wire:target="openCreate"
            class="{{ $primary }}">
            <i class="bi bi-plus-lg" wire:loading.remove wire:target="openCreate"></i>
            <span wire:loading wire:target="openCreate" class="{{ $spinner }}"></span>
            {{ __('New stock check') }}
        </button>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$text, $value, $icon, $tone])
            <div
                class="flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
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
                    <span class="rounded-full bg-slate-100 px-2 text-[11px] dark:bg-white/10">{{ $total }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10 pr-10"
                    placeholder="{{ __('Search check number or note…') }}">
                <span wire:loading wire:target="search"
                    class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
            </div>
            <x-date-range from="dateFrom" to="dateTo" />
            <div class="sm:w-52">
                <x-searchable-select wire:model.live="locationId" :options="$this->locations" :placeholder="__('Location')" />
            </div>
            @if ($filtered)
                <button type="button" wire:click="clearFilters" wire:loading.attr="disabled"
                    wire:target="clearFilters" class="{{ $soft }}">
                    <i class="bi bi-x-lg" wire:loading.remove wire:target="clearFilters"></i>
                    <span wire:loading wire:target="clearFilters" class="{{ $spinner }}"></span>
                    {{ __('Clear') }}</button>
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
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No stock checks found') }}
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($filtered)
                        {{ __('Try changing your search or filters.') }}
                    @else
                        {{ __('Create your first stock check to get started.') }}
                    @endif
                </p>
                @if ($filtered)
                    <button type="button" wire:click="clearFilters" wire:loading.attr="disabled"
                        class="{{ $soft }} mt-4"><i class="bi bi-x-lg"></i> {{ __('Clear filters') }}</button>
                @else
                    <button type="button" wire:click="openCreate" wire:loading.attr="disabled"
                        class="{{ $primary }} mt-5"><i class="bi bi-plus-lg"></i>
                        {{ __('New stock check') }}</button>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100 transition dark:divide-white/5"
                wire:loading.class="pointer-events-none opacity-60" wire:target="{{ $targets }}">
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
                                        wire:loading.attr="disabled" wire:target="askConfirm,runConfirmed"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm shadow-indigo-500/30 transition hover:brightness-110 disabled:cursor-wait disabled:opacity-60">
                                        <i class="bi bi-play-fill" wire:loading.remove
                                            wire:target="askConfirm('start', @js((string) $check->id))"></i>
                                        <span wire:loading wire:target="askConfirm('start', @js((string) $check->id))"
                                            class="{{ $spinner }}"></span>
                                        <span class="hidden sm:inline">{{ __('Start') }}</span></button>
                                @break

                                @case('counting')
                                    <a href="{{ $url }}" wire:navigate x-data="{ going: false }" @click="going = true"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25">
                                        <i class="bi bi-pencil" x-show="!going"></i>
                                        <span x-show="going" x-cloak class="{{ $spinner }}"></span>
                                        <span class="hidden sm:inline">{{ __('Continue') }}</span></a>
                                @break

                                @default
                                    <a href="{{ $url }}" wire:navigate x-data="{ going: false }" @click="going = true"
                                        class="{{ $soft }}">
                                        <i class="bi bi-eye" x-show="!going"></i>
                                        <span x-show="going" x-cloak class="{{ $spinner }}"></span>
                                        <span class="hidden sm:inline">{{ __('View') }}</span></a>
                            @endswitch

                            @if (in_array($check->status, ['draft', 'counting', 'cancelled']))
                                <div x-data="{ open: false }" class="relative">
                                    <button type="button" @click="open = !open" @click.outside="open = false"
                                        wire:loading.attr="disabled" wire:target="askConfirm,runConfirmed"
                                        aria-label="{{ __('More actions') }}"
                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:cursor-wait dark:hover:bg-white/10 dark:hover:text-slate-200">
                                        <i class="bi bi-three-dots-vertical" wire:loading.remove
                                            wire:target="askConfirm('cancel', @js((string) $check->id)), askConfirm('delete', @js((string) $check->id))"></i>
                                        <span wire:loading
                                            wire:target="askConfirm('cancel', @js((string) $check->id)), askConfirm('delete', @js((string) $check->id))"
                                            class="{{ $spinner }}"></span>
                                    </button>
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
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$checks" />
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
                    <button type="button" wire:click="closeCreate" wire:loading.attr="disabled"
                        wire:target="closeCreate,create" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-wait dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg" wire:loading.remove wire:target="closeCreate"></i>
                        <span wire:loading wire:target="closeCreate" class="{{ $spinner }}"></span>
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-6">
                    <div>
                        <label for="newLocationId"
                            class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ __('Location') }} <span class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model="newLocationId" :options="$this->locations" :placeholder="__('Select a location…')" />
                        @error('newLocationId')
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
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
                            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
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
                    <button type="button" wire:click="closeCreate" wire:loading.attr="disabled"
                        wire:target="closeCreate,create" class="{{ $ghost }}">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="create"
                        class="{{ $primary }}">
                        <i wire:loading.remove wire:target="create" class="bi bi-check2"></i>
                        <span wire:loading wire:target="create" class="{{ $spinner }}"></span>
                        <span wire:loading.remove wire:target="create">{{ __('Create') }}</span>
                        <span wire:loading wire:target="create">{{ __('Processing…') }}</span>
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
                    <button type="button" wire:click="closeConfirm" wire:loading.attr="disabled"
                        wire:target="closeConfirm,runConfirmed" class="{{ $ghost }}">{{ __('Go back') }}</button>
                    <button type="button" wire:click="runConfirmed" wire:loading.attr="disabled"
                        wire:target="runConfirmed"
                        class="{{ $danger ? 'inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-500 disabled:cursor-wait disabled:opacity-60' : $primary }}">
                        <i class="bi {{ $icon }}" wire:loading.remove wire:target="runConfirmed"></i>
                        <span wire:loading wire:target="runConfirmed" class="{{ $spinner }}"></span>
                        <span wire:loading.remove wire:target="runConfirmed">{{ $button }}</span>
                        <span wire:loading wire:target="runConfirmed">{{ __('Processing…') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
