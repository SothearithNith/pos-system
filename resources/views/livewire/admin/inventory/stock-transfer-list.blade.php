@php
    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 [color-scheme:light] dark:[color-scheme:dark] focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $err = 'mt-1 text-xs text-rose-500';
    $strong = 'text-slate-900 dark:text-white';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold ';
    $num = fn($v) => number_format((int) $v);
    $swatch = fn(?string $c) => $c
        ? '<span class="h-2.5 w-2.5 shrink-0 rounded-full ring-1 ring-black/10" style="background-color:' .
            e($c) .
            '"></span>'
        : '';
    $pthumb = fn(?string $url, string $name, string $size = 'h-11 w-11') => $url
        ? '<img src="' .
            e($url) .
            '" alt="" loading="lazy" class="' .
            $size .
            ' shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">'
        : '<span class="flex ' .
            $size .
            ' shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">' .
            e(mb_strtoupper(mb_substr($name, 0, 2))) .
            '</span>';

    // status => [label, icon, tone]
    $statuses = [
        'pending' => [
            __('Pending'),
            'bi-hourglass-split',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        'in_transit' => [__('In transit'), 'bi-truck', 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300'],
        'received' => [
            __('Received'),
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        'cancelled' => [
            __('Cancelled'),
            'bi-x-circle',
            'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300',
        ],
    ];
    $fallback = ['?', 'bi-circle', $statuses['cancelled'][2]];
    $transfers = $this->transfers;
    $counts = $this->counts;

    // row actions: [action, icon, label, tone]
    $actionsOf = fn($t) => collect([
        ['edit', 'bi-pencil', __('Edit'), '', $t->status === 'pending'],
        ['ship', 'bi-truck', __('Ship'), '!text-indigo-600 dark:!text-indigo-300', $t->status === 'pending'],
        [
            'receive',
            'bi-box-arrow-in-down',
            __('Receive'),
            '!text-emerald-600 dark:!text-emerald-400',
            $t->status === 'in_transit',
        ],
        ['cancel', 'bi-x-circle', __('Cancel transfer'), '', in_array($t->status, ['pending', 'in_transit'])],
        [
            'delete',
            'bi-trash3',
            __('Delete'),
            '!text-rose-600 dark:!text-rose-400',
            in_array($t->status, ['pending', 'cancelled']),
        ],
    ])->filter(fn($a) => $a[4]);
    $todayStr = today()->toDateString();
    $filtered =
        $search !== '' ||
        $status !== '' ||
        $fromLocation !== '' ||
        $toLocation !== '' ||
        $dateFrom !== $todayStr ||
        $dateTo !== $todayStr;
    $call = fn($a, $id) => $a === 'edit' ? "openEdit('{$id}')" : "askConfirm('{$a}', '{$id}')";
@endphp

{{-- "sending" starts when a Ship / Receive / Cancel / Delete is confirmed; the server ends it --}}
<div class="space-y-4" x-data="{ sending: false, timer: null }"
    @stock-transfer-confirm.window="sending = true; clearTimeout(timer); timer = setTimeout(() => sending = false, 30000)"
    @transfer-done.window="sending = false; clearTimeout(timer)">

    {{-- Processing screen: only for actions that send a message --}}
    @teleport('body')
        <div>
            @foreach (['confirm', 'save'] as $source)
                <div @if ($source === 'confirm') x-show="sending" x-cloak style="display: none"
                    @else wire:loading.flex wire:target="save" @endif
                    role="status" aria-live="polite"
                    class="fixed inset-0 z-[10000] flex cursor-wait items-center justify-center bg-slate-900/40 backdrop-blur-[2px]">
                    <div
                        class="flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-semibold text-slate-700 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10">
                        <span
                            class="h-6 w-6 animate-spin rounded-full border-[3px] border-indigo-600 border-t-transparent"></span>
                        {{ __('Processing…') }}
                    </div>
                </div>
            @endforeach
        </div>
    @endteleport

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Move stock between locations. Shipping removes stock from the source; receiving adds it to the destination.') }}
        </p>
        <button type="button" wire:click="openCreate" class="{{ $primary }}"><i class="bi bi-plus-lg"></i>
            {{ __('New transfer') }}</button>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($statuses as $key => [$text, $icon, $tone])
            <button type="button" wire:key="tile-{{ $key }}" wire:click="setStatus('{{ $key }}')"
                class="{{ $card }} flex items-center gap-3 p-4 text-left transition hover:shadow-md {{ $status === $key ? '!ring-2 !ring-indigo-500' : '' }}">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span>
                    <span class="block text-xl font-bold {{ $strong }}">{{ $num($counts[$key] ?? 0) }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Filters + table + pagination in one card --}}
    <div class="{{ $card }}">
        <div class="space-y-3 border-b border-slate-100 p-4 dark:border-white/10">
            <div class="grid gap-3 lg:grid-cols-[1fr_13rem_13rem_15rem]">
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }}"
                    placeholder="{{ __('Search transfer no…') }}">
                <x-searchable-select wire:model.live="fromLocation" :options="$this->locations" :placeholder="__('From: all')" />
                <x-searchable-select wire:model.live="toLocation" :options="$this->locations" :placeholder="__('To: all')" />
                <x-date-range from="dateFrom" to="dateTo" />
            </div>
            @if ($filtered)
                <div class="flex justify-end">
                    <button type="button" wire:click="resetFilters"
                        class="text-xs font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400"><i
                            class="bi bi-arrow-counterclockwise"></i> {{ __('Reset filters') }}</button>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60"
            wire:target="search,fromLocation,toLocation,dateFrom,dateTo,setStatus,resetFilters,gotoPage,nextPage,previousPage">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-slate-100 text-[11px] uppercase tracking-wider text-slate-400 dark:border-white/10">
                        @foreach ([__('Transfer'), __('Route'), __('Items'), __('Status'), __('Created')] as $head)
                            <th class="px-4 py-3 font-semibold">{{ $head }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-right font-semibold">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($transfers as $t)
                        @php
                            [$sText, $sIcon, $sTone] = $statuses[$t->status] ?? $fallback;
                            $tid = (string) $t->id;
                        @endphp
                        <tr wire:key="transfer-{{ $tid }}"
                            class="text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5">
                            <td class="px-4 py-3">
                                <button type="button" wire:click="openDetail('{{ $tid }}')"
                                    class="font-mono font-bold hover:text-indigo-600 {{ $strong }}">{{ $t->transfer_no }}</button>
                                @if ($t->note)
                                    <p class="max-w-[14rem] truncate text-xs text-slate-400">{{ $t->note }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="flex items-center gap-2">
                                    <span
                                        class="font-medium {{ $strong }}">{{ $t->fromLocation?->name_en ?? '—' }}</span>
                                    <i class="bi bi-arrow-right text-xs text-slate-400"></i>
                                    <span
                                        class="font-medium {{ $strong }}">{{ $t->toLocation?->name_en ?? '—' }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold tabular-nums {{ $strong }}">
                                {{ $num($t->items_count) }}</td>
                            <td class="px-4 py-3"><span class="{{ $badge . $sTone }}"><i
                                        class="bi {{ $sIcon }}"></i>{{ $sText }}</span></td>
                            <td class="px-4 py-3 text-xs">{{ $t->created_at?->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="openDetail('{{ $tid }}')"
                                        title="{{ __('View') }}" class="{{ $soft }}"><i
                                            class="bi bi-eye"></i></button>
                                    @foreach ($actionsOf($t) as [$act, $ico, $label, $tone])
                                        <button type="button" wire:key="a-{{ $tid }}-{{ $act }}"
                                            wire:click="{{ $call($act, $tid) }}" title="{{ $label }}"
                                            class="{{ $soft }} {{ $tone }}"><i
                                                class="bi {{ $ico }}"></i></button>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 text-center text-slate-500 dark:text-slate-400">
                                <i class="bi bi-arrow-left-right text-3xl"></i>
                                <p class="mt-2">{{ __('No transfers found') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4 dark:border-white/10">
            <x-pill-pagination :paginator="$transfers" />
        </div>
    </div>

    @if ($showForm)
        @include('livewire.admin.inventory.partials.stock-transfer-form')
    @endif

    @if ($detailId && ($detail = $this->detail))
        @php
            $t = $detail['t'];
            [$sText, $sIcon, $sTone] = $statuses[$t->status] ?? $fallback;
            $tid = (string) $t->id;
        @endphp
        @teleport('body')
            <div wire:key="modal-detail-{{ $tid }}"
                class="fixed inset-0 z-[60] flex items-start justify-center bg-slate-900/60 p-3 backdrop-blur-sm"
                @keydown.escape.window="$wire.closeDetail()">
                <div role="dialog" aria-modal="true"
                    class="{{ $card }} flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden">
                    <div
                        class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25"><i
                                class="bi bi-arrow-left-right"></i></span>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-mono text-base font-bold tracking-tight {{ $strong }}">
                                {{ $t->transfer_no }}</h2>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $t->created_at?->format('d M Y, H:i') }}</p>
                        </div>
                        <span class="{{ $badge . $sTone }}"><i
                                class="bi {{ $sIcon }}"></i>{{ $sText }}</span>
                        <button type="button" wire:click="closeDetail" aria-label="{{ __('Close') }}"
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                                class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 text-sm">
                        <div class="grid items-center gap-3 sm:grid-cols-[1fr_auto_1fr]">
                            @foreach ([[__('From'), $t->fromLocation], [__('To'), $t->toLocation]] as $k => [$lbl, $loc])
                                @if ($k === 1)
                                    <i class="bi bi-arrow-right hidden text-slate-400 sm:block"></i>
                                @endif
                                <div
                                    class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70 dark:bg-white/5 dark:ring-white/10">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        {{ $lbl }}</p>
                                    <p class="mt-1 font-semibold {{ $strong }}">{{ $loc?->name_en ?? '—' }}</p>
                                    @if ($loc?->code)
                                        <p class="font-mono text-xs text-slate-400">{{ $loc->code }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if ($t->note)
                            <p class="text-slate-500 dark:text-slate-400"><i class="bi bi-chat-left-text"></i>
                                {{ $t->note }}</p>
                        @endif
                        @if ($t->received_at)
                            <p class="text-xs text-slate-400"><i class="bi bi-check2-circle"></i> {{ __('Received at') }}
                                {{ $t->received_at->format('d M Y, H:i') }}</p>
                        @endif

                        <div
                            class="divide-y divide-slate-100 rounded-2xl ring-1 ring-slate-200/80 dark:divide-white/10 dark:ring-white/10">
                            @foreach ($detail['rows'] as $r)
                                <div class="flex items-center gap-3 px-4 py-3">
                                    {!! $pthumb($r['image'], $r['name']) !!}
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold {{ $strong }}">{{ $r['name'] }}</p>
                                        <p class="flex items-center gap-1.5 truncate text-xs text-slate-400">
                                            {!! $swatch($r['color_code']) !!}{{ $r['meta'] }} · <span
                                                class="font-mono">{{ $r['sku'] }}</span></p>
                                    </div>
                                    <p class="text-base font-bold tabular-nums {{ $strong }}">{{ $num($r['qty']) }}
                                    </p>
                                </div>
                            @endforeach
                            <div
                                class="flex justify-between bg-slate-50 px-4 py-2.5 text-xs font-semibold dark:bg-white/5">
                                <span class="text-slate-500 dark:text-slate-400">{{ __('Total units') }}</span>
                                <span
                                    class="text-sm tabular-nums {{ $strong }}">{{ $num($detail['rows']->sum('qty')) }}</span>
                            </div>
                        </div>
                    </div>

                    @if ($actionsOf($t)->isNotEmpty())
                        <div
                            class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-3 dark:border-white/10">
                            @foreach ($actionsOf($t) as [$act, $ico, $label, $tone])
                                <button type="button" wire:key="da-{{ $act }}"
                                    wire:click="{{ $call($act, $tid) }}"
                                    class="{{ in_array($act, ['ship', 'receive']) ? $primary : $soft . ' !px-4 !py-2.5 ' . $tone }}"><i
                                        class="bi {{ $ico }}"></i> {{ $label }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endteleport
    @endif
</div>
