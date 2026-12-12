@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ';
    $iconBtn = 'rounded-lg p-2 text-slate-400 transition disabled:opacity-40 ';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $step =
        'mr-1.5 inline-flex h-4 w-4 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white';
    $qty = fn($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $initials = fn($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 2));

    // key => [label, icon, badge tone, dot, tile tone]
    $statuses = [
        'pending' => [
            __('Pending'),
            'bi-hourglass-split',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
            'bg-amber-500',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        'in_transit' => [
            __('In transit'),
            'bi-truck',
            'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
            'bg-sky-500',
            'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
        ],
        'received' => [
            __('Received'),
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
            'bg-emerald-500',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        'cancelled' => [
            __('Cancelled'),
            'bi-x-circle',
            'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
            'bg-slate-400',
            'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300',
        ],
    ];

    // confirm dialogs: action => [title, text, icon, button class, button label]
    $confirms = [
        'edit' => [__('Edit transfer'), '', 'bi-pencil', $primary, __('Edit')],
        'ship' => [
            __('Ship transfer'),
            __('Stock will leave the source location right away.'),
            'bi-truck',
            $primary,
            __('Ship'),
        ],
        'receive' => [
            __('Receive transfer'),
            __('Stock will be added to the destination location.'),
            'bi-box-arrow-in-down',
            $primary,
            __('Receive'),
        ],
        'cancel' => [
            __('Cancel transfer'),
            __('In-transit stock is returned to the source location.'),
            'bi-x-circle',
            $primary,
            __('Cancel transfer'),
        ],
        'delete' => [
            __('Delete transfer'),
            __('This transfer will be permanently deleted.'),
            'bi-trash3',
            'inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:brightness-110',
            __('Delete'),
        ],
    ];

    // ---- Pagination window: 1 … 4 5 6 … 20 ----
    $curPage = $transfers->currentPage();
    $lastPage = $transfers->lastPage();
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

    // row actions, shared by table, mobile cards and the detail modal
    $actions = fn($t) => collect([
        [
            'edit',
            'bi-pencil',
            'hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10',
            $t->status === 'pending',
        ],
        [
            'ship',
            'bi-truck',
            'hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10',
            $t->status === 'pending',
        ],
        [
            'receive',
            'bi-box-arrow-in-down',
            'hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-500/10',
            $t->status === 'in_transit',
        ],
        [
            'cancel',
            'bi-x-circle',
            'hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/10',
            in_array($t->status, ['pending', 'in_transit']),
        ],
        [
            'delete',
            'bi-trash3',
            'hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10',
            in_array($t->status, ['pending', 'cancelled']),
        ],
    ])->filter(fn($a) => $a[3]);

    // wire:click target for an action
    $call = fn($act, $id) => $act === 'edit' ? "openEdit('{$id}')" : "openConfirm('{$act}', '{$id}')";
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Move stock between locations. Shipping removes stock from the source; receiving adds it to the destination.') }}
        </p>
        <button type="button" wire:click="openCreate" class="{{ $primary }}">
            <i class="bi bi-plus-lg"></i> {{ __('New transfer') }}
        </button>
    </div>

    {{-- Tiles: each status doubles as a filter --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($statuses as $key => [$text, $icon, $badgeTone, $dot, $tone])
            <button type="button" wire:key="tile-{{ $key }}" wire:click="setStatus('{{ $key }}')"
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition hover:shadow-md dark:bg-slate-900 {{ $status === $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tabular-nums text-slate-900 dark:text-white">{{ $counts[$key] ?? 0 }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div data-card
        class="scroll-mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Filters --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search transfer no…') }}">
            </div>
            <select wire:model.live="fromLocation" aria-label="{{ __('From') }}"
                class="{{ $input }} lg:w-48">
                <option value="">{{ __('From: all') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
            <select wire:model.live="toLocation" aria-label="{{ __('To') }}" class="{{ $input }} lg:w-48">
                <option value="">{{ __('To: all') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" aria-label="{{ __('Status') }}" class="{{ $input }} lg:w-40">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $key => $s)
                    <option value="{{ $key }}">{{ $s[0] }}</option>
                @endforeach
            </select>
            @if ($search !== '' || $status !== '' || $fromLocation !== '' || $toLocation !== '')
                <button type="button" wire:click="resetFilters" class="{{ $soft }} py-2.5">
                    <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                </button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,fromLocation,toLocation,status,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($transfers->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-arrow-left-right"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No transfers found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Create a transfer to move stock between locations.') }}
                </p>
                <button type="button" wire:click="openCreate" class="{{ $primary }} mt-5">
                    <i class="bi bi-plus-lg"></i> {{ __('New transfer') }}
                </button>
            </div>
        @else
            {{-- ============ Desktop table ============ --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:border-white/10">
                            <th class="px-5 py-3 font-semibold">{{ __('Transfer') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Route') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Items') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Created') }}</th>
                            <th class="px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($transfers as $t)
                            @php [$text, $icon, $tone, $dot] = $statuses[$t->status] ?? [ucfirst($t->status), 'bi-circle', $statuses['cancelled'][2], 'bg-slate-400']; @endphp
                            <tr wire:key="transfer-{{ $t->id }}"
                                class="text-slate-700 transition hover:bg-slate-50/80 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                <td class="px-5 py-3">
                                    <button type="button" wire:click="openDetail('{{ $t->id }}')"
                                        class="font-mono text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-300">{{ $t->transfer_no }}</button>
                                    @if ($t->note)
                                        <p class="max-w-[220px] truncate text-xs text-slate-400">{{ $t->note }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-medium text-slate-900 dark:text-white">{{ $t->fromLocation?->name_en ?? '—' }}</span>
                                        <i class="bi bi-arrow-right text-xs text-slate-400"></i>
                                        <span
                                            class="font-medium text-slate-900 dark:text-white">{{ $t->toLocation?->name_en ?? '—' }}</span>
                                    </div>
                                </td>
                                <td
                                    class="px-3 py-3 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $t->items_count }}</td>
                                <td class="px-3 py-3">
                                    <span class="{{ $badge . $tone }}"><span
                                            class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                    {{ $t->created_at?->format('d M Y') }}
                                    <span class="block text-slate-400">{{ $t->created_at?->format('H:i') }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end">
                                        <button type="button" wire:click="openDetail('{{ $t->id }}')"
                                            title="{{ __('View') }}" aria-label="{{ __('View') }}"
                                            class="{{ $iconBtn }} hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10"><i
                                                class="bi bi-eye"></i></button>
                                        @foreach ($actions($t) as [$act, $ico, $hover])
                                            <button type="button"
                                                wire:key="a-{{ $t->id }}-{{ $act }}"
                                                wire:click="{{ $call($act, $t->id) }}"
                                                title="{{ $confirms[$act][4] }}" aria-label="{{ $confirms[$act][4] }}"
                                                class="{{ $iconBtn . $hover }}"><i
                                                    class="bi {{ $ico }}"></i></button>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ============ Mobile list ============ --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($transfers as $t)
                    @php [$text, $icon, $tone, $dot] = $statuses[$t->status] ?? [ucfirst($t->status), 'bi-circle', $statuses['cancelled'][2], 'bg-slate-400']; @endphp
                    <div wire:key="transfer-m-{{ $t->id }}"
                        class="space-y-2 px-4 py-3.5 text-slate-700 dark:text-slate-200">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" wire:click="openDetail('{{ $t->id }}')"
                                class="font-mono text-sm font-semibold text-indigo-600 dark:text-indigo-300">{{ $t->transfer_no }}</button>
                            <span class="{{ $badge . $tone }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <span
                                class="min-w-0 truncate font-medium text-slate-900 dark:text-white">{{ $t->fromLocation?->name_en ?? '—' }}</span>
                            <i class="bi bi-arrow-right text-xs text-slate-400"></i>
                            <span
                                class="min-w-0 truncate font-medium text-slate-900 dark:text-white">{{ $t->toLocation?->name_en ?? '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <p class="text-xs text-slate-400">{{ $t->items_count }} {{ __('items') }} ·
                                {{ $t->created_at?->format('d M Y, H:i') }}</p>
                            <div class="flex">
                                @foreach ($actions($t) as [$act, $ico, $hover])
                                    <button type="button" wire:click="{{ $call($act, $t->id) }}"
                                        aria-label="{{ $confirms[$act][4] }}" class="{{ $iconBtn . $hover }}"><i
                                            class="bi {{ $ico }}"></i></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ============ Footer ============ --}}
            <div
                class="flex flex-col gap-4 border-t border-slate-100 px-5 py-4 dark:border-white/10 lg:flex-row lg:items-center lg:justify-between">
                <p class="text-center text-xs text-slate-500 dark:text-slate-400 lg:text-left">
                    {{ __('Showing') }}
                    <b
                        class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ $transfers->firstItem() }}–{{ $transfers->lastItem() }}</b>
                    {{ __('of') }}
                    <b
                        class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($transfers->total()) }}</b>
                </p>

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
                                @disabled($transfers->onFirstPage()) aria-label="{{ __('Previous') }}"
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
                                @disabled(!$transfers->hasMorePages()) aria-label="{{ __('Next') }}"
                                class="{{ $pageBtn }} text-slate-500 hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-chevron-right text-xs"></i>
                            </button>
                        </nav>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- ============ Detail / confirm modals ============ --}}
    @if (in_array($modal, ['detail', 'confirm']) && ($cur = $this->current))
        @php
            [$text, $icon, $tone, $dot] = $statuses[$cur->status] ?? [
                ucfirst($cur->status),
                'bi-circle',
                $statuses['cancelled'][2],
                'bg-slate-400',
            ];
            $isConfirm = $modal === 'confirm';
            $cf = $isConfirm ? $confirms[$confirmAction] : null;
        @endphp

        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-{{ $modal }}" @keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl {{ $isConfirm ? 'max-w-md' : 'max-w-2xl' }}">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $isConfirm ? $cf[2] : 'bi-arrow-left-right' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $isConfirm ? $cf[0] : $cur->transfer_no }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $isConfirm ? $cur->transfer_no . ' · ' . $cur->fromLocation?->name_en . ' → ' . $cur->toLocation?->name_en : __('Transfer details') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    @if ($isConfirm)
                        <p>{{ $cf[1] }}</p>
                    @else
                        <div class="flex items-center justify-between">
                            <span class="{{ $badge . $tone }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                            <span class="text-xs text-slate-400">{{ $cur->created_at?->format('d M Y, H:i') }}</span>
                        </div>

                        <div class="grid items-center gap-3 sm:grid-cols-[1fr_auto_1fr]">
                            @foreach ([[__('From'), $cur->fromLocation], null, [__('To'), $cur->toLocation]] as $box)
                                @if ($box === null)
                                    <i class="bi bi-arrow-right hidden text-center text-slate-400 sm:block"></i>
                                @else
                                    <div
                                        class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70 dark:bg-white/[0.04] dark:ring-white/10">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                            {{ $box[0] }}</p>
                                        <p class="mt-1 font-semibold text-slate-900 dark:text-white">
                                            {{ $box[1]?->name_en ?? '—' }}</p>
                                        <p class="text-xs text-slate-400">{{ $box[1]?->name_kh }} @if ($box[1]?->code)
                                                · <span class="font-mono">{{ $box[1]->code }}</span>
                                            @endif
                                        </p>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        @if ($cur->note || $cur->received_at)
                            <div class="grid gap-3 text-xs sm:grid-cols-2">
                                @if ($cur->note)
                                    <p><span
                                            class="block font-semibold text-slate-400">{{ __('Note') }}</span>{{ $cur->note }}
                                    </p>
                                @endif
                                @if ($cur->received_at)
                                    <p><span
                                            class="block font-semibold text-slate-400">{{ __('Received at') }}</span>{{ $cur->received_at->format('d M Y, H:i') }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        <section class="space-y-2">
                            <h3 class="{{ $section }}">
                                <i class="bi bi-box-seam"></i> {{ __('Items') }}
                                <span
                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] dark:bg-white/10">{{ $cur->items->count() }}</span>
                                <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>
                            <div
                                class="divide-y divide-slate-100 overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:divide-white/5 dark:ring-white/10">
                                @foreach ($cur->items as $item)
                                    @php $pName = $item->variant?->product?->name_en ?? ($item->variant?->name_en ?? '?'); @endphp
                                    <div wire:key="ti-{{ $item->id }}"
                                        class="flex items-center gap-3 px-4 py-2.5">
                                        <span
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($pName) }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-medium text-slate-900 dark:text-white">
                                                {{ $item->variant?->name_en ?: $pName }}</p>
                                            <p class="truncate font-mono text-xs text-slate-400">
                                                {{ $item->variant?->sku ?? '—' }}</p>
                                        </div>
                                        <p class="text-base font-bold tabular-nums text-slate-900 dark:text-white">
                                            {{ $qty($item->quantity) }}</p>
                                    </div>
                                @endforeach
                                <div
                                    class="flex items-center justify-between bg-slate-50 px-4 py-2.5 text-xs font-semibold dark:bg-white/[0.04]">
                                    <span class="text-slate-500">{{ __('Total units') }}</span>
                                    <span
                                        class="text-sm tabular-nums text-slate-900 dark:text-white">{{ $qty($cur->items->sum('quantity')) }}</span>
                                </div>
                            </div>
                        </section>
                    @endif
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                    @if ($isConfirm)
                        <button type="button" wire:click="runConfirmed" wire:loading.attr="disabled"
                            class="{{ $cf[3] }}">{{ $cf[4] }}</button>
                    @else
                        @foreach ($actions($cur)->reject(fn($a) => $a[0] === 'delete') as [$act])
                            <button type="button" wire:key="da-{{ $act }}"
                                wire:click="{{ $call($act, $cur->id) }}"
                                class="{{ in_array($act, ['ship', 'receive']) ? $primary : $soft . ' px-4 py-2.5' }}">{{ $confirms[$act][4] }}</button>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ============ Create / edit modal ============ --}}
    @if ($modal === 'form')
        @php
            $ap = $this->activeProduct;
            $avail = $this->available;
            $lineGroups = collect($items)->map(fn($it, $k) => $it + ['_i' => $k])->groupBy('product_id');
            $totalUnits = collect($items)->sum(fn($i) => (int) $i['quantity']);
            $noFrom = $from_location_id === '';
        @endphp

        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-form">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi bi-arrow-left-right"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit transfer') : __('New transfer') }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Choose the locations, then add the products to move.') }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">

                    {{-- Locations --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}">{{ __('From (source)') }} <span
                                    class="text-rose-500">*</span></label>
                            <select wire:model.live="from_location_id" class="{{ $input }}">
                                <option value="">{{ __('Select location') }}</option>
                                @foreach ($this->locations as $l)
                                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                                @endforeach
                            </select>
                            @error('from_location_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">{{ __('To (destination)') }} <span
                                    class="text-rose-500">*</span></label>
                            <select wire:model="to_location_id" class="{{ $input }}">
                                <option value="">{{ __('Select location') }}</option>
                                @foreach ($this->locations as $l)
                                    <option value="{{ $l->id }}" @disabled((string) $l->id === $from_location_id)>
                                        {{ $l->name_en }}</option>
                                @endforeach
                            </select>
                            @error('to_location_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="{{ $label }}">{{ __('Note') }}</label>
                        <textarea wire:model="note" rows="2" class="{{ $input }}"
                            placeholder="{{ __('Optional note for this transfer…') }}"></textarea>
                        @error('note')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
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

                        @if ($noFrom)
                            <p
                                class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="bi bi-info-circle"></i> {{ __('Select the source location first.') }}
                            </p>
                        @endif

                        {{-- Step 1: product --}}
                        <div wire:key="product-picker" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape="open = false">
                            <label class="{{ $label }}"><span
                                    class="{{ $step }}">1</span>{{ __('Choose a product') }}</label>

                            @if ($ap)
                                <div
                                    class="flex items-center gap-3 rounded-2xl bg-indigo-50/60 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                                    <span
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($ap->name_en) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $ap->name_en }}</p>
                                        <p class="text-xs text-slate-400">{{ $ap->name_kh ?: '—' }} ·
                                            {{ $this->variantResults->count() }} {{ __('variants') }}</p>
                                    </div>
                                    <button type="button" wire:click="clearProduct" class="{{ $soft }}"><i
                                            class="bi bi-arrow-left-right"></i> {{ __('Change') }}</button>
                                </div>
                            @else
                                <button type="button"
                                    @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                    :aria-expanded="open"
                                    class="{{ $input }} flex items-center justify-between text-left"
                                    @disabled($noFrom)>
                                    <span class="flex items-center gap-2 text-slate-400"><i class="bi bi-search"></i>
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
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($pr->name_en) }}</span>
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

                        {{-- Step 2: variants of the chosen product (only those with stock can be added) --}}
                        @if ($ap)
                            <div
                                class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                <div
                                    class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-white/10">
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><span
                                            class="{{ $step }}">2</span>{{ __('Choose variants') }}</span>
                                    <button type="button" wire:click="addAllVariants"
                                        class="{{ $soft }}"><i class="bi bi-check2-all"></i>
                                        {{ __('Add all in stock') }}</button>
                                </div>
                                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                                    @forelse ($this->variantResults as $v)
                                        @php
                                            $vid = (string) $v->getKey();
                                            $added = collect($items)->firstWhere('variant_id', $vid);
                                            $av = $avail[$vid] ?? 0;
                                        @endphp
                                        <button type="button" wire:key="v-{{ $vid }}"
                                            wire:click="addItem('{{ $vid }}')" @disabled($av < 1)
                                            class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition {{ $av < 1 ? 'cursor-not-allowed opacity-50' : 'hover:bg-indigo-50/60 dark:hover:bg-white/5' }}">
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($v->name_en ?: $ap->name_en) }}</span>
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $v->name_en ?: '—' }}</span>
                                                <span
                                                    class="block truncate font-mono text-xs text-slate-400">{{ $v->sku ?? '—' }}</span>
                                            </span>
                                            <span
                                                class="{{ $badge }} {{ $av > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' }}"
                                                title="{{ __('Available at source') }}">{{ $av > 0 ? $qty($av) . ' ' . __('available') : __('Out of stock') }}</span>
                                            @if ($added)
                                                <span
                                                    class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i
                                                        class="bi bi-check2"></i> × {{ $added['quantity'] }}</span>
                                            @elseif ($av > 0)
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                        class="bi bi-plus-lg"></i></span>
                                            @else
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-300 dark:bg-white/10"><i
                                                        class="bi bi-slash-circle"></i></span>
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

                            @if (!$items)
                                <div
                                    class="flex flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-white/10">
                                    <span
                                        class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-white/10"><i
                                            class="bi bi-box-seam"></i></span>
                                    <p class="mt-2 text-xs text-slate-400">{{ __('No products added yet.') }}</p>
                                </div>
                            @endif

                            <div class="space-y-4">
                                @foreach ($lineGroups as $pid => $rows)
                                    @php $firstRow = $rows->first(); @endphp
                                    <div wire:key="group-{{ $pid }}"
                                        class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                                        <div
                                            class="flex items-center gap-3 bg-slate-50 px-4 py-3 dark:bg-white/[0.04]">
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($firstRow['product_name']) }}</span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $firstRow['product_name'] }}</p>
                                                <p class="text-xs text-slate-400">{{ $rows->count() }}
                                                    {{ __('variants') }}</p>
                                            </div>
                                            <p class="text-right text-xs tabular-nums text-slate-400">
                                                {{ __('Units') }}
                                                <span
                                                    class="block text-sm font-bold text-slate-900 dark:text-white">{{ $rows->sum(fn($r) => (int) $r['quantity']) }}</span>
                                            </p>
                                        </div>

                                        <div class="divide-y divide-slate-100 dark:divide-white/5">
                                            @foreach ($rows as $item)
                                                @php
                                                    $i = $item['_i'];
                                                    $av = $avail[$item['variant_id']] ?? 0;
                                                    $over = (int) $item['quantity'] > $av;
                                                @endphp
                                                <div wire:key="item-{{ $item['variant_id'] }}" class="p-3">
                                                    <div class="flex items-center gap-3">
                                                        <div class="min-w-0 flex-1">
                                                            <p
                                                                class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                                {{ $item['variant_name'] }}</p>
                                                            <p class="truncate font-mono text-xs text-slate-400">
                                                                {{ $item['sku'] ?? '—' }}</p>
                                                        </div>

                                                        <div class="w-28 shrink-0">
                                                            <input type="number" min="1"
                                                                max="{{ max($av, 1) }}" step="1"
                                                                wire:model.blur="items.{{ $i }}.quantity"
                                                                aria-label="{{ __('Qty') }}"
                                                                class="{{ $input }} text-right tabular-nums {{ $over ? '!ring-rose-400' : '' }}">
                                                        </div>

                                                        <button type="button"
                                                            wire:click="removeItem({{ $i }})"
                                                            aria-label="{{ __('Remove') }}"
                                                            title="{{ __('Remove') }}"
                                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                                class="bi bi-trash3"></i></button>
                                                    </div>

                                                    @if (!$noFrom)
                                                        <p
                                                            class="mt-1.5 text-xs {{ $over ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                                                            <i
                                                                class="bi {{ $over ? 'bi-exclamation-octagon' : 'bi-box' }}"></i>
                                                            {{ __('Available at source') }}: <b
                                                                class="tabular-nums">{{ $qty($av) }}</b>
                                                            @if ($over)
                                                                ·
                                                                {{ $av < 1 ? __('no stock at the source, remove this item') : __('reduce the quantity to :qty or less', ['qty' => $av]) }}
                                                            @endif
                                                        </p>
                                                    @endif

                                                    @foreach ($errors->get("items.$i.*") as $messages)
                                                        <p class="mt-1 text-xs text-rose-500">{{ $messages[0] }}</p>
                                                    @endforeach
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if ($items)
                                <div
                                    class="mt-3 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-2.5 text-xs font-semibold dark:bg-white/[0.04]">
                                    <span class="text-slate-500">{{ __('Total units') }}</span>
                                    <span
                                        class="text-sm tabular-nums text-slate-900 dark:text-white">{{ number_format($totalUnits) }}</span>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                        class="{{ $primary }}">
                        <i class="bi bi-check2-circle"></i>
                        {{ $editingId ? __('Save changes') : __('Create transfer') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
