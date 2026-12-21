@php
    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $input =
        'w-full [color-scheme:light] dark:[color-scheme:dark] rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:hover:bg-white/15 dark:bg-white/10 dark:text-slate-200';
    $err = 'mt-1 text-xs text-rose-500';
    $strong = 'text-slate-900 dark:text-white';
    $badge = 'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ';

    $num = fn($v) => number_format((int) $v);
    $signed = fn($v) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v));
    $tone = fn($v) => $v > 0
        ? 'text-emerald-600 dark:text-emerald-300'
        : ($v < 0
            ? 'text-rose-600 dark:text-rose-300'
            : 'text-slate-400');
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
            ' shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 dark:text-indigo-300 dark:bg-indigo-500/15">' .
            e(mb_strtoupper(mb_substr($name, 0, 2))) .
            '</span>';

    $thumb = function (?string $url, string $name, string $size = 'h-11 w-11', bool $zoom = true) use ($pthumb) {
        if (!$url || !$zoom) {
            return $pthumb($url, $name, $size);
        }
        $data = \Illuminate\Support\Js::from(['src' => $url, 'name' => $name]);

        return '<button type="button" @click="preview = ' .
            $data .
            '" class="shrink-0 rounded-xl hover:ring-2 hover:ring-indigo-500">' .
            $pthumb($url, $name, $size) .
            '</button>';
    };

    $reasonOf = $this->reasons;
    $statusOf = [
        'draft' => [__('Draft'), 'bg-amber-50 text-amber-600 dark:text-amber-300 dark:bg-amber-500/15'],
        'approved' => [__('Approved'), 'bg-emerald-50 text-emerald-600 dark:text-emerald-300 dark:bg-emerald-500/15'],
        'cancelled' => [__('Cancelled'), 'bg-slate-100 text-slate-500 dark:text-slate-400 dark:bg-white/10'],
    ];
    $counts = $this->statusCounts;
    $adjustments = $this->adjustments;
    $tiles = [
        ['', __('All'), $counts->sum(), 'bi-clipboard-data'],
        ['draft', __('Waiting approval'), $counts['draft'] ?? 0, 'bi-hourglass-split'],
        ['approved', __('Approved'), $counts['approved'] ?? 0, 'bi-check2-circle'],
        ['cancelled', __('Cancelled'), $counts['cancelled'] ?? 0, 'bi-x-circle'],
    ];
    $periods = [
        'day' => __('Day'),
        'week' => __('Week'),
        'month' => __('Month'),
        'custom' => __('Custom'),
        'all' => __('All time'),
    ];
@endphp

<div class="space-y-4" x-data="{ preview: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Correct stock for damaged, expired, lost or found items. Stock only changes after approval.') }}</p>
        <button type="button" wire:click="openCreate" class="{{ $primary }}"><i class="bi bi-plus-lg"></i>
            {{ __('New adjustment') }}</button>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$key, $text, $value, $icon])
            <button type="button" wire:key="tile-{{ $loop->index }}" wire:click="$set('status', '{{ $key }}')"
                class="{{ $card }} flex items-center gap-3 p-4 text-left {{ $status === $key ? '!ring-2 !ring-indigo-500' : '' }}">
                <i class="bi {{ $icon }} text-xl text-indigo-500"></i>
                <span>
                    <span class="block text-xl font-bold {{ $strong }}">{{ $num($value) }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="{{ $card }} space-y-3 p-4">
        <div class="grid gap-3 lg:grid-cols-[1fr_13rem_11rem]">
            <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }}" id=""
                placeholder="{{ __('Search number or note…') }}">
            <x-searchable-select wire:model.live="locationId" :options="$this->locations" :placeholder="__('Location')" />
            <select wire:model.live="reason" class="{{ $input }}" id="">
                <option value="">{{ __('All reasons') }}</option>
                @foreach ($reasonOf as $key => [$text])
                    <option value="{{ $key }}">{{ $text }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($periods as $key => $text)
                <button type="button" wire:key="period-{{ $key }}"
                    wire:click="setPeriod('{{ $key }}')"
                    class="{{ $soft }} {{ $period === $key ? '!bg-indigo-600 !text-white' : '' }}">{{ $text }}</button>
            @endforeach
            @if (in_array($period, ['day', 'week', 'month']))
                <button type="button" wire:click="shift(-1)" class="{{ $soft }}"><i
                        class="bi bi-chevron-left"></i></button>
                <span class="text-sm font-semibold {{ $strong }}">{{ $this->periodLabel }}</span>
                <button type="button" wire:click="shift(1)" class="{{ $soft }}"><i
                        class="bi bi-chevron-right"></i></button>
            @elseif ($period === 'custom')
                <input type="date" wire:model.live="dateFrom" aria-label="{{ __('From') }}"
                    class="{{ $input }} !w-auto">
                <input type="date" wire:model.live="dateTo" aria-label="{{ __('To') }}"
                    class="{{ $input }} !w-auto">
            @endif
            <button type="button" wire:click="clearFilters"
                class="ml-auto text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-rose-600">{{ __('Reset filters') }}</button>
        </div>
    </div>

    {{-- Table + pagination in one card --}}
    <div class="{{ $card }}">
        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-slate-100 text-[11px] uppercase tracking-wider text-slate-400 dark:border-white/10">
                        @foreach ([__('Adjustment'), __('Location'), __('Reason'), __('Status'), __('Items'), __('Date')] as $head)
                            <th class="px-4 py-3 font-semibold">{{ $head }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-right font-semibold">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($adjustments as $adj)
                        @php
                            $date = $adj->approved_at ?? $adj->created_at;
                            [$sText, $sTone] = $statusOf[$adj->status] ?? [
                                ucfirst($adj->status),
                                'bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-400',
                            ];
                            [$rText, $rIcon, $rTone] = $reasonOf[$adj->reason] ?? [
                                ucfirst((string) $adj->reason),
                                'bi-dot',
                                'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300',
                            ];
                            $aid = (string) $adj->id;
                        @endphp
                        <tr wire:key="adj-{{ $aid }}"
                            class="text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5">
                            <td class="px-4 py-3">
                                <button type="button" wire:click="openView('{{ $aid }}')"
                                    class="font-mono font-bold hover:text-indigo-600 {{ $strong }}">{{ $adj->adjustment_no }}</button>
                                @if ($adj->note)
                                    <p class="max-w-[14rem] truncate text-xs text-slate-400">{{ $adj->note }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $adj->location?->name_en ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="{{ $badge }}{{ $rTone }}"><i
                                        class="bi {{ $rIcon }}"></i>{{ $rText }}</span></td>
                            <td class="px-4 py-3"><span
                                    class="{{ $badge }}{{ $sTone }}">{{ $sText }}</span></td>
                            <td class="px-4 py-3 font-semibold tabular-nums {{ $strong }}">
                                {{ $num($adj->items_count) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $date?->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="openView('{{ $aid }}')"
                                        title="{{ __('View') }}" class="{{ $soft }}"><i
                                            class="bi bi-eye"></i></button>
                                    @if ($adj->status === 'draft')
                                        @if ($this->canApprove)
                                            <button type="button"
                                                wire:click="askConfirm('approve', '{{ $aid }}')"
                                                title="{{ __('Approve') }}"
                                                class="{{ $soft }} !text-emerald-600 dark:!text-emerald-400"><i
                                                    class="bi bi-check2-circle"></i></button>
                                        @endif
                                        <button type="button" wire:click="openEdit('{{ $aid }}')"
                                            title="{{ __('Edit') }}" class="{{ $soft }}"><i
                                                class="bi bi-pencil"></i></button>
                                        <button type="button" wire:click="askConfirm('cancel', '{{ $aid }}')"
                                            title="{{ __('Cancel adjustment') }}" class="{{ $soft }}"><i
                                                class="bi bi-x-circle"></i></button>
                                    @endif
                                    @if (in_array($adj->status, ['draft', 'cancelled']))
                                        <button type="button"
                                            wire:click="askConfirm('delete', '{{ $aid }}')"
                                            title="{{ __('Delete') }}"
                                            class="{{ $soft }} !text-rose-600 dark:!text-rose-400"><i
                                                class="bi bi-trash3"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 text-center text-slate-500 dark:text-slate-400">
                                <i class="bi bi-clipboard-data text-3xl"></i>
                                <p class="mt-2">{{ __('No stock adjustments') }}</p>
                                @if ($period !== 'all')
                                    <button type="button" wire:click="setPeriod('all')"
                                        class="{{ $soft }} mt-3">{{ __('Show all dates') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4 dark:border-white/10">
            <x-pill-pagination :paginator="$adjustments" />
        </div>
    </div>

    @if ($showForm)
        @include('livewire.admin.inventory.partials.stock-adjustment-form')
    @endif

    @if ($viewId && ($detail = $this->detail))
        @php
            $adj = $detail['adj'];
            $dRows = $detail['rows'];
            $value = $dRows->sum('value');
        @endphp
        @teleport('body')
            <div wire:key="modal-view-{{ $adj->id }}"
                class="fixed inset-0 z-[60] flex items-start justify-center bg-slate-900/60 p-3 backdrop-blur-sm"
                @keydown.escape.window="if (!preview) $wire.closeView()">
                <div role="dialog" aria-modal="true"
                    class="{{ $card }} flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden">
                    <div
                        class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                            <i class="bi bi-clipboard-data"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ $adj->adjustment_no }}</h2>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $adj->location?->name_en }}
                                · {{ $statusOf[$adj->status][0] ?? $adj->status }} ·
                                {{ $adj->created_at?->format('d M Y, H:i') }}</p>
                        </div>
                        <button type="button" wire:click="closeView" aria-label="{{ __('Close') }}"
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto p-5 text-sm">
                        <p class="text-slate-500 dark:text-slate-400">
                            {{ __('Added') }} <b
                                class="text-emerald-600 dark:text-emerald-300">{{ $signed($dRows->where('diff', '>', 0)->sum('diff')) }}</b>
                            ·
                            {{ __('Removed') }} <b
                                class="text-rose-600 dark:text-rose-300">{{ $signed($dRows->where('diff', '<', 0)->sum('diff')) }}</b>
                            ·
                            {{ __('Value change') }} <b class="{{ $tone($value) }}">{{ number_format($value, 2) }}</b>
                        </p>
                        @if ($adj->note)
                            <p class="mt-2 text-slate-500 dark:text-slate-400"><i class="bi bi-chat-left-text"></i>
                                {{ $adj->note }}</p>
                        @endif
                        @if ($adj->stock_check_id)
                            <a href="{{ route('admin.stock-checks.show', $adj->stock_check_id) }}" wire:navigate
                                class="mt-2 inline-block text-xs font-semibold text-indigo-600 dark:text-indigo-300">{{ __('From a stock check') }}</a>
                        @endif

                        <div class="mt-3 divide-y divide-slate-100 dark:divide-white/10">
                            @foreach ($dRows as $r)
                                <div class="flex items-center gap-3 py-3">
                                    {!! $thumb($r['image'], $r['name']) !!}
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold {{ $strong }}">{{ $r['name'] }}</p>
                                        <p class="flex items-center gap-1.5 truncate text-xs text-slate-400">
                                            {!! $swatch($r['color_code']) !!}{{ $r['meta'] }} · {{ $r['sku'] }}</p>
                                        @if ($r['note'])
                                            <p class="text-xs italic text-slate-400">{{ $r['note'] }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xs text-slate-400">{{ $num($r['qty_before']) }} → <b
                                                class="{{ $strong }}">{{ $num($r['qty_after']) }}</b></p>
                                        <p class="font-bold {{ $tone($r['diff']) }}">{{ $signed($r['diff']) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($adj->status === 'draft')
                        <div
                            class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-3 dark:border-white/10">
                            <button type="button" wire:click="openEdit('{{ $adj->id }}')"
                                class="{{ $soft }}">{{ __('Edit') }}</button>
                            <button type="button" wire:click="askConfirm('cancel', '{{ $adj->id }}')"
                                class="{{ $soft }}">{{ __('Cancel adjustment') }}</button>
                            @if ($this->canApprove)
                                <button type="button" wire:click="askConfirm('approve', '{{ $adj->id }}')"
                                    class="{{ $primary }} !bg-emerald-600">{{ __('Approve & update stock') }}</button>
                            @else
                                <span class="self-center text-xs text-slate-400"><i class="bi bi-lock"></i>
                                    {{ __('Needs approval from a manager') }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endteleport
    @endif

    @teleport('body')
        <div x-show="preview" x-cloak x-transition.opacity @click="preview = null"
            @keydown.escape.window="preview = null"
            class="fixed inset-0 z-[70] flex flex-col items-center justify-start gap-3 bg-slate-900/85 p-4">
            <img :src="preview?.src" :alt="preview?.name" class="max-h-[80vh] max-w-full rounded-2xl bg-white">
            <p class="text-sm font-semibold text-white" x-text="preview?.name"></p>
        </div>
    @endteleport
</div>
