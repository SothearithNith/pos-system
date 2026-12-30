@php
    use Illuminate\Support\Carbon;

    $isPlatform = !$this->scopedClientId;
    $canOperate = !$isPlatform;
    $today = now()->toDateString();
    $hasFilters =
        $search !== '' ||
        $status !== '' ||
        $clientFilter !== '' ||
        $registerFilter !== '' ||
        $cashierFilter !== '' ||
        $from !== $today ||
        $to !== $today;

    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 hover:brightness-110 disabled:opacity-60';
    $soft =
        'rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $danger =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60';
    $overlay =
        'fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 backdrop-blur-sm sm:items-center sm:p-4';
    $modal =
        'relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl';
    $bar =
        'flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 text-slate-900 dark:border-white/10 dark:text-white';
    $foot =
        'flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end';
    $error = 'mt-1 text-xs text-rose-500';

    $money = fn($v) => ((float) $v < 0 ? '−' : '') . $currency . number_format(abs((float) $v), 2);
    $dt = fn($v) => $v ? Carbon::parse($v) : null;
    $initials = fn($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 2));
    $statusPill = fn($s) => $s === 'open'
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';

    $usdDiff = (float) $stats['difference'];
    $khrDiff = (float) $stats['difference_khr'];
    $diffTone =
        $usdDiff < 0 || $khrDiff < 0
            ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300'
            : ($usdDiff > 0 || $khrDiff > 0
                ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'
                : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400');
    $tiles = [
        [
            '',
            __('All shifts'),
            $stats['total'],
            'bi-clock-history',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300',
        ],
        [
            'open',
            __('Open now'),
            $stats['open'],
            'bi-unlock',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
        ],
        [
            'closed',
            __('Closed'),
            $stats['closed'],
            'bi-lock',
            'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        ],
        [null, __('Cash difference (closed)'), $money($usdDiff), 'bi-cash-coin', $diffTone],
    ];
@endphp

<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Review the cash shifts of every client: sales, cash counted and differences.') : __('Open a shift to start selling, close it to count the cash drawer.') }}
        </p>
        @if ($canOperate && !$myOpenShift)
            <button type="button" wire:click="startOpen" class="{{ $primary }}"><i class="bi bi-unlock"></i>
                {{ __('Open shift') }}</button>
        @endif
    </div>

    @if ($myOpenShift)
        <div
            class="flex flex-col gap-3 rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-200/70 dark:bg-emerald-500/10 sm:flex-row sm:items-center dark:ring-emerald-500/20">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-lg text-white"><i
                    class="bi bi-unlock"></i></span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">
                    {{ __('You have an open shift on :register', ['register' => $myOpenShift->register?->name_en ?? '—']) }}
                </p>
                <p class="text-xs text-emerald-700 dark:text-emerald-300">
                    {{ __('Opened :time', ['time' => $dt($myOpenShift->opened_at)?->diffForHumans()]) }} ·
                    {{ __('Opening cash') }} {{ $money($myOpenShift->opening_cash) }} ·
                    {{ number_format((float) $myOpenShift->opening_cash_khr) }}៛</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($myHoldCount > 0)
                    <a href="{{ route('admin.sales', ['status' => 'hold']) }}" wire:navigate
                        class="rounded-xl bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">{{ __(':n on hold — delete or complete first', ['n' => $myHoldCount]) }}</a>
                @endif
                <button type="button" wire:click="view({{ $myOpenShift->id }})"
                    class="{{ $soft }}">{{ __('Live summary') }}</button>
                <button type="button" wire:click="startClose({{ $myOpenShift->id }})" @disabled($myHoldCount > 0)
                    class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{{ __('Close shift') }}</button>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$key, $name, $value, $icon, $tone])
            <button type="button" wire:key="tile-{{ $loop->index }}"
                @if ($key !== null) wire:click="$set('status', '{{ $key }}')" @else disabled @endif
                class="{{ $card }} flex items-center gap-3 p-4 text-left {{ $status === $key ? '!ring-2 !ring-indigo-500' : '' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none text-slate-900 dark:text-white">{{ $value }}</span>
                    @if ($key === null)
                        <span
                            class="block text-sm font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($khrDiff) }}៛</span>
                    @endif
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $name }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="{{ $card }} overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative min-w-0 flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by register or cashier…') }}" class="{{ $input }} pl-10">
            </div>
            @if ($isPlatform)
                <div class="w-full lg:w-56"><x-searchable-select wire:model.live="clientFilter" :options="$this->clients"
                        :placeholder="__('All clients')" /></div>
            @endif
            <div class="w-full lg:w-56"><x-searchable-select wire:model.live="registerFilter" :options="$this->filterRegisters"
                    :placeholder="__('All registers')" :disabled="$isPlatform && $clientFilter === ''" /></div>
            <div class="w-full lg:w-56"><x-searchable-select wire:model.live="cashierFilter" :options="$this->filterCashiers"
                    :placeholder="__('All cashiers')" :disabled="$isPlatform && $clientFilter === ''" /></div>
            <div class="w-full lg:w-auto"><x-date-range from="from" to="to" /></div>
            @if ($hasFilters)
                <button type="button" wire:click="resetFilters" class="{{ $soft }}"><i class="bi bi-x-lg"></i>
                    {{ __('Clear filters') }}</button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,clientFilter,registerFilter,cashierFilter,from,to,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($shifts->isEmpty())
            <div class="px-6 py-16 text-center">
                <i class="bi bi-clock-history text-3xl text-slate-400 dark:text-slate-500"></i>
                <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No shifts found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $hasFilters ? __('Try changing your search or filters.') : __('Shifts will appear here once a cashier opens one.') }}
                </p>
            </div>
        @else
            @php
                $riel = fn($v) => ((float) $v < 0 ? '−' : '') . number_format(abs((float) $v)) . '៛';
                $tone = fn($d) => $d == 0
                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                    : ($d > 0
                        ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
                        : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300');
                // one badge per currency: USD over does not cancel riel short
                $diffs = function ($shift) use ($money, $riel) {
                    if ($shift->status !== 'closed') {
                        return [];
                    }
                    $list = [];
                    foreach (
                        [[$shift->difference, $money, 'USD'], [$shift->difference_khr, $riel, 'KHR']]
                        as [$value, $format, $code]
                    ) {
                        if ($value !== null) {
                            $d = round((float) $value, 2);
                            $text =
                                $d == 0
                                    ? $code . ' ' . __('Balanced')
                                    : ($d > 0 ? __('Over') . ' +' : __('Short') . ' ') . $format($d);
                            $list[] = [$d, $text];
                        }
                    }
                    return $list;
                };
            @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead
                        class="bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                        <tr>
                            <th class="py-3 pl-5 pr-2">#</th>
                            <th class="px-3 py-3">{{ __('Register') }}</th>
                            <th class="px-3 py-3">{{ __('Cashier') }}</th>
                            <th class="px-3 py-3">{{ __('Time') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Opening') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Counted') }}</th>
                            <th class="px-3 py-3">{{ __('Difference') }}</th>
                            <th class="px-3 py-3">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($shifts as $shift)
                            @php
                                $opened = $dt($shift->opened_at);
                                $isOpen = $shift->status === 'open';
                            @endphp
                            <tr wire:key="shift-{{ $shift->id }}"
                                class="hover:bg-indigo-50/40 dark:hover:bg-white/[0.06]">
                                <td class="py-3.5 pl-5 pr-2 text-xs text-slate-400 dark:text-slate-500">
                                    {{ $shifts->firstItem() + $loop->index }}</td>
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-slate-900 dark:text-white">
                                        {{ $shift->register?->name_en ?? '—' }}
                                        <span
                                            class="ml-1 font-mono text-[10px] text-slate-400 dark:text-slate-500">{{ $shift->register?->code }}</span>
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $isPlatform ? $shift->client?->name_en ?? '—' : $shift->register?->location?->name_en ?? '—' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-[11px] font-bold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $initials($shift->cashier?->name_en) }}</span>
                                        <span
                                            class="truncate text-slate-700 dark:text-slate-200">{{ $shift->cashier?->name_en ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <p class="text-slate-700 dark:text-slate-200">{{ $opened?->format('d M Y, H:i') }}
                                    </p>
                                    <p class="text-xs text-slate-400 dark:text-slate-500">
                                        {{ $isOpen ? __('Running for :time', ['time' => $opened?->diffForHumans(null, true)]) : __('Lasted :time', ['time' => $opened?->diffForHumans($dt($shift->closed_at), true)]) }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums">
                                    <p class="font-semibold text-slate-900 dark:text-white">
                                        {{ $money($shift->opening_cash) }}</p>
                                    <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ $riel($shift->opening_cash_khr) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums">
                                    @if ($isOpen)
                                        <span class="text-slate-400 dark:text-slate-500">—</span>
                                    @else
                                        <p class="font-semibold text-slate-900 dark:text-white">
                                            {{ $money($shift->closing_cash) }}</p>
                                        <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                            {{ $shift->closing_cash_khr === null ? '—' : $riel($shift->closing_cash_khr) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-col items-start gap-1">
                                        @forelse ($diffs($shift) as [$d, $text])
                                            <span
                                                class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $tone($d) }}">{{ $text }}</span>
                                        @empty
                                            <span class="text-slate-400 dark:text-slate-500">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($shift->status) }}">{{ $isOpen ? __('Open') : __('Closed') }}</span>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="view({{ $shift->id }})"
                                            title="{{ __('View report') }}"
                                            class="rounded-lg p-2 text-slate-400 hover:bg-indigo-50 hover:text-indigo-600 dark:text-slate-500 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                class="bi bi-receipt"></i></button>
                                        @if ($isOpen && $canOperate && $canClose($shift))
                                            <button type="button" wire:click="startClose({{ $shift->id }})"
                                                title="{{ __('Close shift') }}"
                                                class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-500 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                    class="bi bi-lock"></i></button>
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
                    @php $isOpen = $shift->status === 'open'; @endphp
                    <div wire:key="shift-m-{{ $shift->id }}" class="space-y-3 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                    {{ $shift->register?->name_en ?? '—' }}</p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $shift->cashier?->name_en ?? '—' }} ·
                                    {{ $dt($shift->opened_at)?->format('d M, H:i') }}</p>
                            </div>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($shift->status) }}">{{ $isOpen ? __('Open') : __('Closed') }}</span>
                        </div>
                        <div
                            class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs tabular-nums text-slate-500 dark:bg-white/[0.04] dark:text-slate-400">
                            <p>{{ __('Opening') }} <b
                                    class="text-slate-800 dark:text-slate-100">{{ $money($shift->opening_cash) }} ·
                                    {{ $riel($shift->opening_cash_khr) }}</b></p>
                            @unless ($isOpen)
                                <p>{{ __('Counted') }} <b
                                        class="text-slate-800 dark:text-slate-100">{{ $money($shift->closing_cash) }} ·
                                        {{ $shift->closing_cash_khr === null ? '—' : $riel($shift->closing_cash_khr) }}</b>
                                </p>
                            @endunless
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ($diffs($shift) as [$d, $text])
                                    <span
                                        class="rounded-full px-2 py-0.5 font-semibold {{ $tone($d) }}">{{ $text }}</span>
                                @endforeach
                            </div>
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
            <div class="border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination :paginator="$shifts" />
            </div>
        @endif
    </div>

    @if ($showOpen)
        <div class="{{ $overlay }}">
            <form wire:submit="submitOpen" role="dialog" aria-modal="true" class="{{ $modal }} max-w-lg">
                <div class="{{ $bar }}">
                    <h2 class="font-bold"><span
                            class="mr-2 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300"><i
                                class="bi bi-unlock"></i></span>{{ __('Open shift') }}</h2>
                    <button type="button" wire:click="closeOpenModal" aria-label="{{ __('Close') }}"><i
                            class="bi bi-x-lg"></i></button>
                </div>
                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <div>
                        <label class="{{ $label }}">{{ __('Cash register') }} *</label>
                        <x-searchable-select wire:model="openRegisterId" :options="$this->openableRegisters" :placeholder="__('Select a register')" />
                        @if ($this->openableRegisters->isEmpty())
                            <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                {{ __('No active cash register is available for you.') }}</p>
                        @endif
                        @error('openRegisterId')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Opening cash') }} {{ $currency }} *</label>
                        <input type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model="openingCash" placeholder="0.00" class="{{ $input }} tabular-nums"
                            autofocus>
                        @error('openingCash')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Opening cash (riel)') }} ៛</label>
                        <input type="number" step="100" min="0" inputmode="numeric"
                            wire:model="openingCashKhr" placeholder="0" class="{{ $input }} tabular-nums">
                        @error('openingCashKhr')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('POS PIN') }} *</label>
                        <input type="password" inputmode="numeric" autocomplete="off" wire:model="openPin"
                            placeholder="••••" class="{{ $input }} tracking-[0.4em]">
                        @unless ($hasPin)
                            <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                {{ __('You have no POS PIN yet. Ask an admin to set one.') }}</p>
                        @endunless
                        @error('openPin')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Note') }}</label>
                        <textarea rows="2" wire:model="openNote" class="{{ $input }}"></textarea>
                    </div>
                </div>
                <div class="{{ $foot }}">
                    <button type="button" wire:click="closeOpenModal"
                        class="{{ $soft }}">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="submitOpen"
                        @disabled(!$hasPin) class="{{ $primary }}">{{ __('Open shift') }}</button>
                </div>
            </form>
        </div>
    @endif

    @if ($closing)
        @php $entered = is_numeric($closingCash) ? round((float) $closingCash - $closing['expected'], 2) : null; @endphp
        <div class="{{ $overlay }}">
            <form wire:submit="submitClose" role="dialog" aria-modal="true" class="{{ $modal }} max-w-lg">
                <div class="{{ $bar }}">
                    <h2 class="font-bold"><span
                            class="mr-2 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                class="bi bi-lock"></i></span>{{ __('Close shift') }} ·
                        {{ $closing['shift']->register?->name_en }}</h2>
                    <button type="button" wire:click="cancelClose" aria-label="{{ __('Close') }}"><i
                            class="bi bi-x-lg"></i></button>
                </div>
                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <div>
                        <label class="{{ $label }}">{{ __('Counted cash') }} {{ $currency }} ·
                            {{ __('expected') }} {{ $money($closing['expected']) }}</label>
                        <input type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model.live.debounce.300ms="closingCash" placeholder="0.00"
                            class="{{ $input }} tabular-nums" autofocus>
                        @error('closingCash')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                        @if ($entered !== null)
                            <p
                                class="mt-2 text-xs font-semibold {{ $entered == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($entered > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-300') }}">
                                {{ $entered == 0 ? __('Balanced') : ($entered > 0 ? __('Over') . ' +' : __('Short') . ' ') . $money($entered) }}
                            </p>
                        @endif
                    </div>
                    @php $diff = is_numeric($closingCashKhr) ? (float) $closingCashKhr - $closing['expected_khr'] : null; @endphp
                    <div>
                        <label class="{{ $label }}">{{ __('Counted riel') }} ៛ · {{ __('expected') }}
                            {{ number_format($closing['expected_khr']) }}៛</label>
                        <input type="number" step="100" min="0" inputmode="numeric"
                            wire:model.live.debounce.300ms="closingCashKhr" placeholder="0"
                            class="{{ $input }} tabular-nums">
                        @error('closingCashKhr')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        @if ($diff !== null)
                            <p
                                class="mt-2 text-xs font-semibold {{ $diff == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($diff > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-300') }}">
                                {{ $diff == 0 ? __('Balanced') : ($diff > 0 ? __('Over') . ' +' : __('Short') . ' ') . number_format($diff) . '៛' }}
                            </p>
                        @endif
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Note') }}</label>
                        <textarea rows="2" wire:model="closeNote" class="{{ $input }}"
                            placeholder="{{ __('Explain any difference…') }}"></textarea>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400"><i class="bi bi-info-circle"></i>
                        {{ __('Once closed, a shift cannot be reopened.') }}</p>
                </div>
                <div class="{{ $foot }}">
                    <button type="button" wire:click="cancelClose"
                        class="{{ $soft }}">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="submitClose"
                        class="{{ $danger }}">{{ __('Close shift') }}</button>
                </div>
            </form>
        </div>
    @endif

    @if ($detail)
        @php
            $s = $detail['shift'];
            $sum = $detail['summary'];
            $isOpen = $s->status === 'open';
        @endphp
        <div class="{{ $overlay }}">
            <div role="dialog" aria-modal="true" class="{{ $modal }} max-w-2xl">
                <div class="{{ $bar }}">
                    <div>
                        <h2 class="font-bold"><span
                                class="mr-2 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300"><i
                                    class="bi bi-receipt"></i></span>{{ __('Shift report') }} #{{ $s->id }}
                            <span
                                class="ml-1 rounded-full px-2 py-0.5 text-[11px] {{ $statusPill($s->status) }}">{{ $isOpen ? __('Open') : __('Closed') }}</span>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ collect([$s->register?->name_en, $s->register?->code, $s->register?->location?->name_en, $s->cashier?->name_en])->filter()->join(' · ') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeView" aria-label="{{ __('Close') }}"><i
                            class="bi bi-x-lg"></i></button>
                </div>
                <div class="space-y-6 overflow-y-auto px-6 py-5">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ([__('Sales') => $sum['sales_count'], __('Sales total') => $money($sum['sales_total']), __('Voided') => $sum['void_count'], __('On hold') => $sum['hold_count']] as $k => $v)
                            <div class="rounded-2xl bg-slate-50 p-3.5 dark:bg-white/[0.03]">
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $k }}</p>
                                <p class="text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                    {{ $v }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($s->opening_cash_khr === null)
                        {{-- shift from before riel was tracked: USD only --}}
                        <div
                            class="space-y-1 rounded-2xl p-4 text-sm text-slate-700 ring-1 ring-slate-200/70 dark:text-slate-200 dark:ring-white/10">
                            <p>{{ __('Opening cash') }}: <b>{{ $money($s->opening_cash) }}</b></p>
                            <p>{{ __('Expected in drawer') }}:
                                <b>{{ $money($s->expected_cash ?? $sum['expected_cash']) }}</b>
                            </p>
                            @unless ($isOpen)
                                <p>{{ __('Counted cash') }}: <b>{{ $money($s->closing_cash) }}</b></p>
                                <p>{{ __('Difference') }}: <b>{{ $money($s->difference) }}</b></p>
                            @endunless
                        </div>
                    @else
                        @php
                            $d = \App\Support\ShiftCash::expected($s);
                            $riel = fn($v) => number_format((float) $v) . '៛';
                            $closed = $s->status === 'closed';
                            $rows = [
                                [__('Opening cash'), $s->opening_cash, $s->opening_cash_khr],
                                [__('Cash received'), $d['in_usd'], $d['in_khr']],
                                [__('Change given'), -$d['out_usd'], -$d['out_khr']],
                                [
                                    __('Expected in drawer'),
                                    $closed ? $s->expected_cash : $d['usd'],
                                    $closed ? $s->expected_cash_khr : $d['khr'],
                                ],
                            ];
                            if ($closed) {
                                $rows[] = [__('Counted cash'), $s->closing_cash, $s->closing_cash_khr];
                                $rows[] = [__('Difference'), $s->difference, $s->difference_khr];
                            }
                        @endphp
                        <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:ring-white/10">
                            <table class="w-full text-sm tabular-nums text-slate-700 dark:text-slate-200">
                                <thead
                                    class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">{{ __('Cash drawer') }}</th>
                                        <th class="px-4 py-2.5 text-right">USD</th>
                                        <th class="px-4 py-2.5 text-right">KHR</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                    @foreach ($rows as [$name, $usd, $khr])
                                        <tr>
                                            <td class="px-4 py-2.5">{{ $name }}</td>
                                            <td class="px-4 py-2.5 text-right font-semibold">{{ $money($usd) }}</td>
                                            <td
                                                class="px-4 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                                {{ $riel($khr) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div>
                        <h3 class="{{ $label }} uppercase">{{ __('By payment method') }}</h3>
                        <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:ring-white/10">
                            <table class="w-full text-sm tabular-nums">
                                <thead
                                    class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/5 dark:text-slate-400">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">{{ __('Method') }}</th>
                                        <th class="px-4 py-2.5 text-right">USD</th>
                                        <th class="px-4 py-2.5 text-right">KHR</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                    @forelse (\App\Support\ShiftCash::byMethod($s->id) as $pm)
                                        <tr>
                                            <td class="px-4 py-2.5 text-slate-800 dark:text-slate-100">
                                                {{ $pm->name_en }} <span
                                                    class="text-xs text-slate-400 dark:text-slate-500">×
                                                    {{ $pm->payments }}</span></td>
                                            <td
                                                class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white">
                                                {{ $money($pm->usd) }}</td>
                                            <td
                                                class="px-4 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                                {{ number_format((float) $pm->khr) }}៛</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3"
                                                class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">
                                                {{ __('No payments yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="grid gap-3 text-xs text-slate-500 sm:grid-cols-2 dark:text-slate-400">
                        <p>{{ __('Opened') }}: <b>{{ $dt($s->opened_at)?->format('d M Y, H:i') }}</b></p>
                        <p>{{ __('Closed') }}: <b>{{ $dt($s->closed_at)?->format('d M Y, H:i') ?? '—' }}</b></p>
                    </div>
                    @if ($s->note)
                        <p
                            class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600 dark:bg-white/[0.03] dark:text-slate-300">
                            {{ $s->note }}</p>
                    @endif
                </div>
                <div class="{{ $foot }}">
                    <button type="button" wire:click="closeView"
                        class="{{ $soft }}">{{ __('Close') }}</button>
                    @if ($isOpen && $canOperate && $canClose($s))
                        @if ($sum['hold_count'] > 0)
                            <a href="{{ route('admin.sales', ['status' => 'hold']) }}" wire:navigate
                                class="rounded-xl bg-amber-100 px-4 py-2.5 text-sm font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">{{ __(':n on hold — resolve first', ['n' => $sum['hold_count']]) }}</a>
                        @else
                            <button type="button" wire:click="startClose({{ $s->id }})"
                                class="{{ $danger }}"><i class="bi bi-lock"></i>
                                {{ __('Close shift') }}</button>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
