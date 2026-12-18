@php
    use Illuminate\Support\Carbon;

    $isPlatform = !$this->scopedClientId;
    $canOperate = !$isPlatform;
    $cols = 8;
    $todayStr = now()->toDateString();
    $isDefaultDates = $from === $todayStr && $to === $todayStr;
    $hasFilters =
        $search !== '' ||
        $status !== '' ||
        $clientFilter !== '' ||
        $registerFilter !== '' ||
        $cashierFilter !== '' ||
        !$isDefaultDates;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';

    $money = fn($v) => ((float) $v < 0 ? '−' : '') . $currency . number_format(abs((float) $v), 2);
    $dt = fn($v) => $v ? Carbon::parse($v) : null;
    $initials = fn($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 2));

    $diffBadge = function ($shift) use ($money) {
        if ($shift->status !== 'closed' || $shift->difference === null) {
            return null;
        }
        $d = round((float) $shift->difference, 2);
        if ($d == 0) {
            return [__('Balanced'), 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'];
        }
        return $d > 0
            ? [__('Over') . ' +' . $money($d), 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300']
            : [__('Short') . ' ' . $money($d), 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300'];
    };

    $diffTone = $stats['difference'] == 0 ? 'emerald' : ($stats['difference'] > 0 ? 'amber' : 'rose');

    $tiles = [
        [
            'click' => "\$set('status', '')",
            'selected' => $status === '',
            'label' => __('All shifts'),
            'value' => $stats['total'],
            'icon' => 'bi-clock-history',
            'tone' => 'indigo',
        ],
        [
            'click' => "\$set('status', 'open')",
            'selected' => $status === 'open',
            'label' => __('Open now'),
            'value' => $stats['open'],
            'icon' => 'bi-unlock',
            'tone' => 'emerald',
        ],
        [
            'click' => "\$set('status', 'closed')",
            'selected' => $status === 'closed',
            'label' => __('Closed'),
            'value' => $stats['closed'],
            'icon' => 'bi-lock',
            'tone' => 'slate',
        ],
        [
            'click' => null,
            'selected' => false,
            'label' => __('Cash difference (closed)'),
            'value' => $money($stats['difference']),
            'icon' => 'bi-cash-coin',
            'tone' => $diffTone,
        ],
    ];
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $tileBase = 'flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900';

    $statusPill = fn($s) => $s === 'open'
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform
                ? __('Review the cash shifts of every client: sales, cash counted and differences.')
                : __('Open a shift to start selling, close it to count the cash drawer.') }}
        </p>

        @if ($canOperate && !$myOpenShift)
            <button type="button" wire:click="startOpen"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                       text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                <i class="bi bi-unlock"></i> {{ __('Open shift') }}
            </button>
        @endif
    </div>

    {{-- My open shift banner --}}
    @if ($myOpenShift)
        @php $since = $dt($myOpenShift->opened_at); @endphp
        <div
            class="flex flex-col gap-3 rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-200/70 dark:bg-emerald-500/10 dark:ring-emerald-500/20 sm:flex-row sm:items-center">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-lg text-white">
                <i class="bi bi-unlock"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">
                    {{ __('You have an open shift on :register', ['register' => $myOpenShift->register?->name_en ?? '—']) }}
                </p>
                <p class="text-xs text-emerald-700/80 dark:text-emerald-300/70">
                    {{ __('Opened :time', ['time' => $since?->diffForHumans()]) }} · {{ __('Opening cash') }}
                    {{ $money($myOpenShift->opening_cash) }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($myHoldCount > 0)
                    <a href="{{ route('admin.sales', ['status' => 'hold']) }}" wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-200 dark:bg-amber-500/20 dark:text-amber-200">
                        <i class="bi bi-pause-circle-fill"></i>
                        {{ __(':n on hold — delete or complete first', ['n' => $myHoldCount]) }}
                    </a>
                @endif
                <button type="button" wire:click="view({{ $myOpenShift->id }})"
                    class="rounded-xl bg-white/70 px-3.5 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-white dark:bg-white/10 dark:text-emerald-200 dark:hover:bg-white/20">
                    {{ __('Live summary') }}
                </button>
                <button type="button" wire:click="startClose({{ $myOpenShift->id }})" @disabled($myHoldCount > 0)
                    class="rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                    {{ __('Close shift') }}
                </button>
            </div>
        </div>
    @endif

    {{-- Summary tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            @php $ring = $tile['selected'] ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10'; @endphp
            @if ($tile['click'])
                <button type="button" wire:click="{{ $tile['click'] }}"
                    class="{{ $tileBase }} {{ $ring }} hover:shadow-md hover:shadow-slate-900/5">
                @else
                    <div class="{{ $tileBase }} {{ $ring }}">
            @endif
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}">
                <i class="bi {{ $tile['icon'] }}"></i>
            </span>
            <span class="min-w-0">
                <span
                    class="block truncate text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                <span
                    class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
            </span>
            @if ($tile['click'])
                </button>
            @else
    </div>
    @endif
    @endforeach
</div>

{{-- Table card --}}
<div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

    {{-- Toolbar --}}
    <div class="space-y-3 border-b border-slate-100 p-4 dark:border-white/10">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by register or cashier…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-48">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($this->clients as $c)
                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="registerFilter" aria-label="{{ __('Filter by register') }}"
                @disabled($isPlatform && $clientFilter === '') class="{{ $input }} lg:w-48">
                <option value="">{{ __('All registers') }}</option>
                @foreach ($this->filterRegisters as $r)
                    <option value="{{ $r->id }}">{{ $r->code }} · {{ $r->name_en }}</option>
                @endforeach
            </select>

            <select wire:model.live="cashierFilter" aria-label="{{ __('Filter by cashier') }}"
                @disabled($isPlatform && $clientFilter === '') class="{{ $input }} lg:w-48">
                <option value="">{{ __('All cashiers') }}</option>
                @foreach ($this->filterCashiers as $u)
                    <option value="{{ $u->id }}">{{ $u->name_en }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="from" aria-label="{{ __('From') }}"
                    class="{{ $input }} sm:w-40">
                <span class="text-xs text-slate-400">{{ __('to') }}</span>
                <input type="date" wire:model.live="to" aria-label="{{ __('To') }}"
                    class="{{ $input }} sm:w-40">
            </div>
            <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                <button type="button" wire:click="today"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isDefaultDates ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">{{ __('Today') }}</button>
                <button type="button" wire:click="allDates"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $from === '' && $to === '' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">{{ __('All dates') }}</button>
            </div>
            @if ($hasFilters)
                <button type="button" wire:click="resetFilters"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25 sm:ml-auto">
                    <i class="bi bi-x-lg"></i> {{ __('Clear filters') }}
                </button>
            @endif
        </div>
    </div>

    <div wire:loading.delay.short
        wire:target="search,status,clientFilter,registerFilter,cashierFilter,from,to,today,allDates,perPage,gotoPage,nextPage,previousPage"
        class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

    @if ($shifts->isEmpty())
        <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
            <span
                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                <i class="bi bi-clock-history"></i>
            </span>
            <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No shifts found') }}</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $hasFilters ? __('Try changing your search or filters.') : __('Shifts will appear here once a cashier opens one.') }}
            </p>
            @if ($hasFilters)
                <button type="button" wire:click="resetFilters"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                    <i class="bi bi-x-lg"></i> {{ __('Clear filters') }}
                </button>
            @elseif ($canOperate && !$myOpenShift)
                <button type="button" wire:click="startOpen"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                    <i class="bi bi-unlock"></i> {{ __('Open shift') }}
                </button>
            @endif
        </div>
    @else
        @php $n = $shifts->firstItem() - 1; @endphp

        {{-- Desktop table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                        <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                        <th class="px-3 py-3 font-semibold">{{ __('Register') }}</th>
                        <th class="px-3 py-3 font-semibold">{{ __('Cashier') }}</th>
                        <th class="px-3 py-3 font-semibold">{{ __('Time') }}</th>
                        <th class="px-3 py-3 text-right font-semibold">{{ __('Cash') }}</th>
                        <th class="px-3 py-3 font-semibold">{{ __('Difference') }}</th>
                        <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                        <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($shifts as $shift)
                        @php
                            $n++;
                            $opened = $dt($shift->opened_at);
                            $closedAt = $dt($shift->closed_at);
                            $badge = $diffBadge($shift);
                            $isOpen = $shift->status === 'open';
                        @endphp
                        <tr wire:key="shift-{{ $shift->id }}"
                            class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.06]">
                            <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                {{ $n }}</td>

                            <td class="px-3 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $isOpen ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}">
                                        <i class="bi bi-cash-stack"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $shift->register?->name_en ?? '—' }}
                                            @if ($shift->register)
                                                <span
                                                    class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 align-middle font-mono text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ $shift->register->code }}</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $isPlatform ? $shift->client?->name_en ?? '—' : $shift->register?->location?->name_en ?? '—' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-[11px] font-bold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $initials($shift->cashier?->name_en) }}</span>
                                    <span
                                        class="truncate font-medium text-slate-700 dark:text-slate-200">{{ $shift->cashier?->name_en ?? '—' }}</span>
                                </div>
                            </td>

                            <td class="px-3 py-3.5">
                                <p class="font-medium text-slate-700 dark:text-slate-200">
                                    {{ $opened?->format('d M Y, H:i') }}</p>
                                <p class="text-xs text-slate-400">
                                    @if ($isOpen)
                                        {{ __('Running for :time', ['time' => $opened?->diffForHumans(null, true)]) }}
                                    @else
                                        {{ __('Lasted :time', ['time' => $opened?->diffForHumans($closedAt, true)]) }}
                                    @endif
                                </p>
                            </td>

                            <td class="px-3 py-3.5 text-right tabular-nums">
                                <p class="text-slate-500 dark:text-slate-400"><span
                                        class="text-xs">{{ __('Open') }}</span> {{ $money($shift->opening_cash) }}
                                </p>
                                <p class="font-semibold text-slate-900 dark:text-white">
                                    @if ($isOpen)
                                        <span class="font-normal text-slate-400">—</span>
                                    @else
                                        <span class="text-xs font-normal text-slate-500">{{ __('Count') }}</span>
                                        {{ $money($shift->closing_cash) }}
                                    @endif
                                </p>
                            </td>

                            <td class="px-3 py-3.5">
                                @if ($badge)
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $badge[1] }}">{{ $badge[0] }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-3 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($shift->status) }}">
                                    <span
                                        class="h-1.5 w-1.5 rounded-full {{ $isOpen ? 'animate-pulse bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $isOpen ? __('Open') : __('Closed') }}
                                </span>
                            </td>

                            <td class="py-3.5 pl-3 pr-5">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="view({{ $shift->id }})"
                                        title="{{ __('View report') }}" aria-label="{{ __('View report') }}"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                        <i class="bi bi-receipt"></i>
                                    </button>
                                    @if ($isOpen && $canOperate && $canClose($shift))
                                        <button type="button" wire:click="startClose({{ $shift->id }})"
                                            title="{{ __('Close shift') }}" aria-label="{{ __('Close shift') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                            <i class="bi bi-lock"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
            @foreach ($shifts as $shift)
                @php
                    $opened = $dt($shift->opened_at);
                    $badge = $diffBadge($shift);
                    $isOpen = $shift->status === 'open';
                @endphp
                <div wire:key="shift-m-{{ $shift->id }}" class="space-y-3 p-4">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xl {{ $isOpen ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}">
                            <i class="bi bi-cash-stack"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                {{ $shift->register?->name_en ?? '—' }}
                                @if ($shift->register)
                                    <span
                                        class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 align-middle font-mono text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ $shift->register->code }}</span>
                                @endif
                            </p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $shift->cashier?->name_en ?? '—' }} · {{ $opened?->format('d M, H:i') }}
                            </p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($shift->status) }}">
                            <span
                                class="h-1.5 w-1.5 rounded-full {{ $isOpen ? 'animate-pulse bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $isOpen ? __('Open') : __('Closed') }}
                        </span>
                    </div>

                    <div
                        class="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs dark:bg-white/[0.04]">
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Opening') }} <b
                                class="tabular-nums text-slate-800 dark:text-slate-100">{{ $money($shift->opening_cash) }}</b></span>
                        @if ($badge)
                            <span
                                class="rounded-full px-2 py-0.5 font-semibold tabular-nums {{ $badge[1] }}">{{ $badge[0] }}</span>
                        @endif
                    </div>

                    <div class="flex gap-2">
                        <button type="button" wire:click="view({{ $shift->id }})"
                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Report') }}</button>
                        @if ($isOpen && $canOperate && $canClose($shift))
                            <button type="button" wire:click="startClose({{ $shift->id }})"
                                class="flex-1 rounded-xl bg-rose-50 py-2 text-sm font-semibold text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">{{ __('Close shift') }}</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Footer --}}
        <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
            <x-pill-pagination :paginator="$shifts" />
        </div>

    @endif
</div>

{{-- Open shift modal --}}
@if ($showOpen)
    <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

        <form wire:submit="submitOpen" role="dialog" aria-modal="true"
            class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Open shift') }}</h2>
                <button type="button" wire:click="closeOpenModal" aria-label="{{ __('Close') }}"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="space-y-5 overflow-y-auto px-6 py-5">
                <div>
                    <label for="openRegisterId" class="{{ $label }}">{{ __('Cash register') }} <span
                            class="text-rose-500">*</span></label>
                    <select id="openRegisterId" wire:model="openRegisterId" class="{{ $input }}">
                        <option value="">{{ __('Select a register') }}</option>
                        @foreach ($this->openableRegisters as $r)
                            <option value="{{ $r->id }}" @disabled($r->busy)>
                                {{ $r->code }} ·
                                {{ $r->name_en }}{{ $r->location ? ' — ' . $r->location->name_en : '' }}{{ $r->busy ? ' (' . __('in use') . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if ($this->openableRegisters->isEmpty())
                        <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                            {{ __('No active cash register is available for you.') }}</p>
                    @endif
                    @error('openRegisterId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="openingCash" class="{{ $label }}">{{ __('Opening cash') }} <span
                            class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">{{ $currency }}</span>
                        <input id="openingCash" type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model="openingCash" placeholder="0.00"
                            class="{{ $input }} pl-8 tabular-nums" autofocus>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ __('Count the cash in the drawer before you start selling.') }}</p>
                    @error('openingCash')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="openPin" class="{{ $label }}">{{ __('POS PIN') }} <span
                            class="text-rose-500">*</span></label>
                    <div class="relative">
                        <i
                            class="bi bi-shield-lock pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input id="openPin" type="password" inputmode="numeric" autocomplete="off"
                            wire:model="openPin" placeholder="••••"
                            class="{{ $input }} pl-10 tracking-[0.4em]">
                    </div>
                    @unless ($hasPin)
                        <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                            {{ __('You have no POS PIN yet. Ask an admin to set one.') }}</p>
                    @endunless
                    @error('openPin')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="openNote" class="{{ $label }}">{{ __('Note') }}</label>
                    <textarea id="openNote" rows="2" wire:model="openNote" class="{{ $input }}"></textarea>
                    @error('openNote')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                <button type="button" wire:click="closeOpenModal"
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="submitOpen"
                    @disabled(!$hasPin)
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60">
                    <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="submitOpen"></i>
                    {{ __('Open shift') }}
                </button>
            </div>
        </form>
    </div>
@endif

{{-- Close shift modal --}}
@if ($closing)
    @php
        $exp = $closing['expected'];
        $entered = is_numeric($closingCash) && $closingCash !== '' ? round((float) $closingCash - $exp, 2) : null;
    @endphp
    <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

        <form wire:submit="submitClose" role="dialog" aria-modal="true"
            class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Close shift') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $closing['shift']->register?->name_en }} · {{ $closing['shift']->register?->code }}
                    </p>
                </div>
                <button type="button" wire:click="cancelClose" aria-label="{{ __('Close') }}"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="space-y-5 overflow-y-auto px-6 py-5">
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div
                        class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Opening cash') }}</dt>
                        <dd class="mt-0.5 font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ $money($closing['shift']->opening_cash) }}</dd>
                    </div>
                    <div
                        class="rounded-2xl bg-indigo-50 p-3.5 ring-1 ring-indigo-200/60 dark:bg-indigo-500/10 dark:ring-indigo-500/20">
                        <dt class="text-xs text-indigo-600 dark:text-indigo-300">{{ __('Expected in drawer') }}</dt>
                        <dd class="mt-0.5 font-bold tabular-nums text-indigo-700 dark:text-indigo-200">
                            {{ $money($exp) }}</dd>
                    </div>
                </dl>

                <div>
                    <label for="closingCash" class="{{ $label }}">{{ __('Counted cash') }} <span
                            class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">{{ $currency }}</span>
                        <input id="closingCash" type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model.live.debounce.300ms="closingCash" placeholder="0.00"
                            class="{{ $input }} pl-8 tabular-nums" autofocus>
                    </div>
                    @error('closingCash')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror

                    @if ($entered !== null)
                        <p
                            class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums
                                {{ $entered == 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : ($entered > 0 ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300') }}">
                            {{ $entered == 0 ? __('Balanced') : ($entered > 0 ? __('Over') . ' +' . $money($entered) : __('Short') . ' ' . $money($entered)) }}
                        </p>
                    @endif
                </div>

                <div>
                    <label for="closeNote" class="{{ $label }}">{{ __('Note') }}</label>
                    <textarea id="closeNote" rows="2" wire:model="closeNote" class="{{ $input }}"
                        placeholder="{{ __('Explain any difference…') }}"></textarea>
                    @error('closeNote')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <p class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <i class="bi bi-info-circle mt-0.5"></i>
                    {{ __('Once closed, a shift cannot be reopened.') }}
                </p>
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                <button type="button" wire:click="cancelClose"
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="submitClose"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-700 disabled:opacity-60">
                    <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="submitClose"></i>
                    {{ __('Close shift') }}
                </button>
            </div>
        </form>
    </div>
@endif

{{-- Shift report modal --}}
@if ($detail)
    @php
        $s = $detail['shift'];
        $sum = $detail['summary'];
        $isOpen = $s->status === 'open';
        $opened = $dt($s->opened_at);
        $closedAt = $dt($s->closed_at);
        $badge = $diffBadge($s);
        $expectedCash = $isOpen ? $sum['expected_cash'] : $s->expected_cash ?? $sum['expected_cash'];
    @endphp
    <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

        <div role="dialog" aria-modal="true"
            class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

            <div
                class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4 dark:border-white/10">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Shift report') }}
                            #{{ $s->id }}</h2>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusPill($s->status) }}">
                            <span
                                class="h-1.5 w-1.5 rounded-full {{ $isOpen ? 'animate-pulse bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $isOpen ? __('Open') : __('Closed') }}
                        </span>
                    </div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                        {{ $s->register?->name_en }} · {{ $s->register?->code }}
                        @if ($s->register?->location)
                            · {{ $s->register->location->name_en }}
                        @endif
                        · {{ $s->cashier?->name_en }}
                    </p>
                </div>
                <button type="button" wire:click="closeView" aria-label="{{ __('Close') }}"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="space-y-6 overflow-y-auto px-6 py-5">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([[__('Sales'), $sum['sales_count'], 'text-slate-900 dark:text-white'], [__('Sales total'), $money($sum['sales_total']), 'text-slate-900 dark:text-white'], [__('Voided'), $sum['void_count'], $sum['void_count'] ? 'text-rose-600 dark:text-rose-300' : 'text-slate-900 dark:text-white'], [__('On hold'), $sum['hold_count'], $sum['hold_count'] ? 'text-amber-600 dark:text-amber-300' : 'text-slate-900 dark:text-white']] as [$k, $v, $cls])
                        <div
                            class="rounded-2xl bg-slate-50 p-3.5 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $k }}</p>
                            <p class="mt-0.5 truncate text-lg font-bold tabular-nums {{ $cls }}">
                                {{ $v }}</p>
                        </div>
                    @endforeach
                </div>

                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ __('Cash drawer') }}</h3>
                    <dl
                        class="divide-y divide-slate-100 rounded-2xl text-sm ring-1 ring-slate-200/70 dark:divide-white/5 dark:ring-white/10">
                        <div class="flex justify-between px-4 py-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Opening cash') }}</dt>
                            <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                {{ $money($s->opening_cash) }}</dd>
                        </div>
                        <div class="flex justify-between px-4 py-2.5">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Cash received (net of change)') }}
                            </dt>
                            <dd class="font-medium tabular-nums text-slate-900 dark:text-white">+
                                {{ $money($sum['cash_in']) }}</dd>
                        </div>
                        <div class="flex justify-between bg-indigo-50/50 px-4 py-2.5 dark:bg-indigo-500/5">
                            <dt class="font-semibold text-slate-700 dark:text-slate-200">
                                {{ __('Expected in drawer') }}</dt>
                            <dd class="font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $money($expectedCash) }}</dd>
                        </div>
                        @unless ($isOpen)
                            <div class="flex justify-between px-4 py-2.5">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Counted cash') }}</dt>
                                <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                    {{ $money($s->closing_cash) }}</dd>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Difference') }}</dt>
                                <dd>
                                    @if ($badge)
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $badge[1] }}">{{ $badge[0] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endunless
                    </dl>
                </div>

                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ __('By payment method') }}</h3>
                    @if ($sum['by_payment_method']->isEmpty())
                        <p
                            class="rounded-2xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            {{ __('No payments yet.') }}</p>
                    @else
                        <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:ring-white/10">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr
                                        class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                        <th class="px-4 py-2.5 font-semibold">{{ __('Method') }}</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">{{ __('Payments') }}</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">{{ __('Amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                    @foreach ($sum['by_payment_method'] as $pm)
                                        <tr>
                                            <td class="px-4 py-2.5">
                                                <span
                                                    class="font-medium text-slate-800 dark:text-slate-100">{{ $pm->name_en }}</span>
                                                <span
                                                    class="ml-1 font-mono text-xs text-slate-400">{{ $pm->code }}</span>
                                            </td>
                                            <td
                                                class="px-4 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                                {{ $pm->payments }}</td>
                                            <td
                                                class="px-4 py-2.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                                {{ $money($pm->amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="grid gap-3 text-xs text-slate-500 dark:text-slate-400 sm:grid-cols-2">
                    <p><i class="bi bi-unlock"></i> {{ __('Opened') }}: <b
                            class="text-slate-700 dark:text-slate-200">{{ $opened?->format('d M Y, H:i') }}</b></p>
                    <p><i class="bi bi-lock"></i> {{ __('Closed') }}: <b
                            class="text-slate-700 dark:text-slate-200">{{ $closedAt?->format('d M Y, H:i') ?? '—' }}</b>
                    </p>
                </div>
                @if ($s->note)
                    <div
                        class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:text-slate-300 dark:ring-white/10">
                        <p class="mb-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Note') }}
                        </p>
                        {{ $s->note }}
                    </div>
                @endif
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                <button type="button" wire:click="closeView"
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                @if ($isOpen && $canOperate && $canClose($s))
                    @if ($sum['hold_count'] > 0)
                        <a href="{{ route('admin.sales', ['status' => 'hold']) }}" wire:navigate
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-100 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-200 dark:bg-amber-500/20 dark:text-amber-200">
                            <i class="bi bi-pause-circle-fill"></i>
                            {{ __(':n on hold — resolve first', ['n' => $sum['hold_count']]) }}
                        </a>
                    @else
                        <button type="button" wire:click="startClose({{ $s->id }})"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-rose-500/30 transition hover:bg-rose-700">
                            <i class="bi bi-lock"></i> {{ __('Close shift') }}
                        </button>
                    @endif
                @endif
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
