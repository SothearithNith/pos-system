@php
    use Illuminate\Support\Carbon;

    $isPlatform = !$this->scopedClientId;
    $canOperate = !$isPlatform;
    $todayStr = now()->toDateString();
    $isDefaultDates = $from === $todayStr && $to === $todayStr;
    $hasFilters =
        $search !== '' ||
        $status !== '' ||
        $paymentFilter !== '' ||
        $clientFilter !== '' ||
        $cashierFilter !== '' ||
        !$isDefaultDates;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50';
    $iconBtn =
        'rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white';
    $chip = 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';

    $money = fn($v, $code = 'USD') => ((float) $v < 0 ? '−' : '') .
        ($code === 'USD' ? $symbol : '') .
        number_format(abs((float) $v), 2) .
        ($code === 'USD' ? '' : ' ' . $code);
    $dt = fn($v) => $v ? Carbon::parse($v) : null;
    $initials = fn($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 2));

    $statusMeta = [
        'completed' => [
            __('Completed'),
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
            'bg-emerald-500',
        ],
        'hold' => [
            __('On hold'),
            'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
            'bg-amber-500',
        ],
        'void' => [__('Void'), 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300', 'bg-rose-500'],
    ];
    $payMeta = [
        'paid' => [__('Paid'), 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'],
        'partial' => [__('Partial'), 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
        'unpaid' => [__('Unpaid (Due)'), 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300'],
    ];
    $payOptions = collect($payMeta)->map(fn($m, $k) => ['id' => $k, 'name_en' => $m[0]])->values()->all();

    $tabs = [
        ['status' => '', 'label' => __('All sales'), 'value' => $stats['total']],
        ['status' => 'completed', 'label' => __('Completed'), 'value' => $stats['completed']],
        ['status' => 'hold', 'label' => __('On hold'), 'value' => $stats['hold']],
        ['status' => 'void', 'label' => __('Voided'), 'value' => $stats['void']],
    ];
@endphp

<div class="space-y-5">

    {{-- Summary Banner --}}
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]">
        <div class="grid gap-4 sm:grid-cols-2">
            <div
                class="flex items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-2xl text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    <i class="bi bi-cash-coin"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ __('Revenue') }} ·
                        {{ $isDefaultDates ? __('Today') : ($from || $to ? trim(($from ?: '…') . ' → ' . ($to ?: '…')) : __('All dates')) }}
                    </p>
                    <p class="text-2xl font-bold tabular-nums tracking-tight text-slate-900 dark:text-white">
                        {{ $money($stats['revenue']) }}</p>
                    <p class="text-xs text-slate-400">
                        {{ trans_choice(':n completed sale|:n completed sales', $stats['completed'], ['n' => $stats['completed']]) }}
                    </p>
                </div>
            </div>

            <div
                class="flex items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-2xl text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                    <i class="bi bi-clock-history"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Unpaid / Partial Due') }}
                    </p>
                    <p class="text-2xl font-bold tabular-nums tracking-tight text-amber-600 dark:text-amber-400">
                        {{ $money($stats['due_total']) }}</p>
                    <p class="text-xs text-slate-400">
                        {{ trans_choice(':n invoice with balance|:n invoices with balance', $stats['due_count'], ['n' => $stats['due_count']]) }}
                    </p>
                </div>
            </div>
        </div>

        @if ($canOperate)
            <div
                class="flex flex-col items-stretch justify-center gap-2 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:items-end">
                @if ($myShift)
                    <a href="{{ route('admin.sales.create') }}" wire:navigate class="{{ $primary }} !px-5 !py-3">
                        <i class="bi bi-plus-lg"></i> {{ __('New sale') }}
                    </a>
                @else
                    <button type="button" disabled class="{{ $primary }} !px-5 !py-3">
                        <i class="bi bi-plus-lg"></i> {{ __('New sale') }}
                    </button>
                @endif
                <p
                    class="inline-flex items-center justify-center gap-1.5 text-xs font-medium {{ $myShift ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ $myShift ? 'animate-pulse bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $myShift ? __('Shift open on :register', ['register' => $myShift->register?->name_en ?? '—']) : __('Open a cash shift to start selling.') }}
                </p>
            </div>
        @endif
    </div>

    {{-- Main Card --}}
    <div
        class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Status Tabs --}}
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 dark:border-white/10">
            @foreach ($tabs as $tab)
                @php $active = $status ===$tab['status']; @endphp
                <button type="button" wire:key="tab-{{ $loop->index }}"
                    wire:click="$set('status', '{{ $tab['status'] }}')"
                    class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-3.5 text-sm font-semibold transition {{ $active ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    {{ $tab['label'] }}
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $active ? 'bg-indigo-50 dark:bg-indigo-500/15' : $chip }}">{{ $tab['value'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="space-y-3 p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search" id=""
                        placeholder="{{ __('Search by invoice, customer or phone…') }}"
                        class="{{ $input }} pl-10">
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-2">
                        <input type="date" wire:model.live="from" class="{{ $input }} sm:w-40">
                        <i class="bi bi-arrow-right text-xs text-slate-400"></i>
                        <input type="date" wire:model.live="to" class="{{ $input }} sm:w-40">
                    </div>
                    <div class="inline-flex shrink-0 self-start rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                        <button type="button" wire:click="today"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isDefaultDates ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-500' }}">{{ __('Today') }}</button>
                        <button type="button" wire:click="allDates"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $from === '' && $to === '' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white' : 'text-slate-500' }}">{{ __('All dates') }}</button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                @if ($isPlatform)
                    <div class="sm:w-48">
                        <x-searchable-select wire:model.live="clientFilter" :options="$this->clients" subLabelKey="name_kh"
                            :placeholder="__('All clients')" />
                    </div>
                @endif
                <div class="sm:w-44">
                    <x-searchable-select wire:model.live="paymentFilter" :options="$payOptions" :placeholder="__('All payments')" />
                </div>
                <div class="sm:w-44">
                    <x-searchable-select wire:model.live="cashierFilter" :options="$this->filterCashiers" :placeholder="__('All cashiers')"
                        :disabled="$isPlatform &&$clientFilter === ''" />
                </div>
                @if ($hasFilters)
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10 sm:ml-auto">
                        <i class="bi bi-x-lg"></i> {{ __('Clear filters') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($sales->isEmpty())
            <div
                class="flex flex-col items-center justify-center border-t border-slate-100 px-6 py-16 text-center dark:border-white/10">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-receipt"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No sales found') }}</p>
            </div>
        @else
            <div class="hidden overflow-x-auto border-t border-slate-100 dark:border-white/10 md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/80 dark:bg-white/[0.03]">
                        <tr
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 pl-5 pr-3">{{ __('Invoice') }}</th>
                            <th class="px-3 py-3.5">{{ __('Customer / Cashier') }}</th>
                            <th class="px-3 py-3.5">{{ __('Items') }}</th>
                            <th class="px-3 py-3.5 text-right">{{ __('Total') }}</th>
                            <th class="px-3 py-3.5">{{ __('Payment') }}</th>
                            <th class="px-3 py-3.5">{{ __('Status') }}</th>
                            <th class="py-3.5 pl-3 pr-5 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($sales as $sale)
                            @php
                                $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip, 'bg-slate-400'];
                                $pm =
                                    $sale->status === 'hold'
                                        ? null
                                        : $payMeta[$sale->payment_status] ?? $payMeta['unpaid'];
                                $who = $cashierNames[$sale->created_by] ?? null;
                                $due = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);
                            @endphp
                            <tr wire:key="sale-{{ $sale->id }}"
                                class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                                <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                        class="font-mono text-sm font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $sale->invoice_no }}</a>
                                    <p class="text-xs text-slate-400">{{ $dt($sale->sold_at)?->format('d M Y, H:i') }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">
                                        {{ $sale->customer?->name_en ?? __('Walk-in') }}</p>
                                    <p class="text-xs text-slate-400"><i class="bi bi-person"></i> {{ $who ?? '—' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="flex -space-x-2">
                                            @foreach ($sale->items->take(3) as $item)
                                                @if ($images[$item->variant_id] ?? null)
                                                    <img src="{{ $images[$item->variant_id] }}" alt=""
                                                        loading="lazy"
                                                        class="h-9 w-9 rounded-full object-cover ring-2 ring-white dark:ring-slate-900">
                                                @else
                                                    <span
                                                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-400 ring-2 ring-white dark:bg-slate-800 dark:ring-slate-900">{{ $initials($item->product_name_en) }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                        @if ($sale->items->count() > 3)
                                            <span
                                                class="text-xs font-semibold text-slate-400">+{{ $sale->items->count() - 3 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums">
                                    <p class="font-bold text-slate-900 dark:text-white">
                                        {{ $money($sale->total, $sale->currency) }}</p>
                                    @if ($sale->status === 'completed' && $due > 0)
                                        <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                            {{ __('Due:') }} {{ $money($due, $sale->currency) }}</p>
                                    @elseif ($sale->discount_amount > 0)
                                        <p class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
                                            −{{ $money($sale->discount_amount, $sale->currency) }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($pm)
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $pm[1] }}">{{ $pm[0] }}</span>
                                    @else
                                        <span class="text-slate-300 dark:text-slate-600">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $sm[1] }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $sm[2] }}"></span>{{ $sm[0] }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        @if ($sale->status === 'hold' && $canOperate)
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                                <i class="bi bi-credit-card"></i> {{ __('Pay') }}
                                            </a>
                                            <a href="{{ route('admin.sales.edit', $sale->id) }}" wire:navigate
                                                class="{{ $iconBtn }}"><i class="bi bi-pencil"></i></a>
                                            <button type="button" wire:click="confirmDelete('{{ $sale->id }}')"
                                                class="{{ $iconBtn }} hover:!text-rose-500"><i
                                                    class="bi bi-trash"></i></button>
                                        @elseif ($sale->status === 'completed' && $due > 0 && $canOperate)
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">
                                                <i class="bi bi-cash"></i> {{ __('Pay due') }}
                                            </a>
                                        @else
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="{{ $iconBtn }}"><i class="bi bi-eye"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div
                class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10 md:hidden">
                @foreach ($sales as $sale)
                    @php
                        $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip, 'bg-slate-400'];
                        $due = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);
                    @endphp
                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                        wire:key="sale-m-{{ $sale->id }}"
                        class="flex items-center justify-between gap-3 p-4 active:bg-slate-50 dark:active:bg-white/5">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-mono text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $sale->invoice_no }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $sale->customer?->name_en ?? __('Walk-in') }} ·
                                {{ $dt($sale->sold_at)?->format('d M, H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $money($sale->total, $sale->currency) }}</p>
                            @if ($sale->status === 'completed' && $due > 0)
                                <p class="text-[11px] font-semibold text-amber-600">{{ __('Due:') }}
                                    {{ $money($due, $sale->currency) }}</p>
                            @else
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $sm[1] }}">{{ $sm[0] }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Pill Pagination Footer --}}
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$sales" />
            </div>
        @endif
    </div>
</div>
