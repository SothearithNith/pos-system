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
        $location_id !== '' ||
        $cash_shift_id !== '' ||
        !$isDefaultDates;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition
                hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500
                disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none dark:disabled:bg-white/10';
    $soft = 'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200
             dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $iconBtn =
        'rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white';
    $chip = 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';

    $money = fn($v, $code = 'USD') => ((float) $v < 0 ? '−' : '') .
        ($code === 'USD' ? $symbol : '') .
        number_format(abs((float) $v), 2) .
        ($code === 'USD' ? '' : ' ' . $code);
    $dt = fn($v) => $v ? Carbon::parse($v) : null;
    $initials = fn($name) => mb_strtoupper(mb_substr($name ?: '?', 0, 2));

    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
    ];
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
        'unpaid' => [__('Unpaid'), $chip],
    ];

    $tiles = [
        [
            'status' => '',
            'label' => __('All sales'),
            'value' => $stats['total'],
            'icon' => 'bi-receipt',
            'tone' => 'indigo',
        ],
        [
            'status' => 'completed',
            'label' => __('Completed'),
            'value' => $stats['completed'],
            'icon' => 'bi-check2-circle',
            'tone' => 'emerald',
        ],
        [
            'status' => 'hold',
            'label' => __('On hold'),
            'value' => $stats['hold'],
            'icon' => 'bi-pause-circle',
            'tone' => 'amber',
        ],
        [
            'status' => 'void',
            'label' => __('Voided'),
            'value' => $stats['void'],
            'icon' => 'bi-x-octagon',
            'tone' => 'rose',
        ],
        [
            'status' => null,
            'label' => __('Revenue (completed)'),
            'value' => $money($stats['revenue']),
            'icon' => 'bi-cash-coin',
            'tone' => 'violet',
        ],
    ];
@endphp

<div class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ $isPlatform ? __('Review the sales of every client.') : __('Sell, hold and review your invoices.') }}
            </p>
            <p class="mt-2 text-xs font-medium text-slate-400">
                {{ $isDefaultDates ? __('Today') : ($from || $to ? trim(($from ?: '…') . ' → ' . ($to ?: '…')) : __('All dates')) }}
            </p>
            <p class="text-4xl font-bold tabular-nums tracking-tight text-slate-900 dark:text-white">
                {{ $money($stats['revenue']) }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                {{ trans_choice(':n completed sale|:n completed sales', $stats['completed'], ['n' => $stats['completed']]) }}</p>
        </div>

        @if ($canOperate)
            <div class="flex flex-col items-stretch gap-2 sm:items-end">
                @if ($myShift)
                    <a href="{{ route('admin.sales.create') }}" wire:navigate class="{{ $primary }} !px-5 !py-3"><i
                            class="bi bi-plus-lg"></i> {{ __('New sale') }}</a>
                @else
                    <button type="button" disabled class="{{ $primary }} !px-5 !py-3"><i class="bi bi-plus-lg"></i>
                        {{ __('New sale') }}</button>
                @endif
                <p
                    class="inline-flex items-center gap-1.5 text-xs font-medium {{ $myShift ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ $myShift ? 'animate-pulse bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $myShift ? __('Shift open on :register', ['register' => $myShift->register?->name_en ?? '—']) : __('Open a cash shift to start selling.') }}
                </p>
            </div>
        @endif
    </div>

    {{-- Status tabs --}}
    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 py-0.5" role="tablist" aria-label="{{ __('Filter by status') }}">
        @foreach ($tiles as $tile)
            @continue($tile['status'] === null)
            @php $active = $status === $tile['status']; @endphp
            <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}"
                wire:click="$set('status', '{{ $tile['status'] }}')"
                class="flex shrink-0 items-center gap-2.5 rounded-xl px-4 py-2.5 text-sm font-medium transition {{ $active ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-slate-900' : 'bg-white text-slate-600 ring-1 ring-slate-200/80 hover:ring-slate-400 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10' }}">
                <i class="bi {{ $tile['icon'] }}"></i>
                {{ $tile['label'] }}
                <span
                    class="rounded-md px-1.5 py-0.5 text-xs font-bold tabular-nums {{ $active ? 'bg-white/20 dark:bg-slate-900/10' : $tones[$tile['tone']] }}">{{ $tile['value'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="space-y-3 p-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search by invoice, customer or phone…') }}"
                        class="{{ $input }} pl-10">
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
                <select wire:model.live="paymentFilter" aria-label="{{ __('Filter by payment') }}"
                    class="{{ $input }} lg:w-44">
                    <option value="">{{ __('All payments') }}</option>
                    @foreach ($payMeta as $key => $meta)
                        <option value="{{ $key }}">{{ $meta[0] }}</option>
                    @endforeach
                </select>
                <select wire:model.live="cashierFilter" aria-label="{{ __('Filter by cashier') }}"
                    @disabled($isPlatform && $clientFilter === '') class="{{ $input }} lg:w-44">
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
                <div class="inline-flex self-start rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                    @foreach ([['today', __('Today'), $isDefaultDates], ['allDates', __('All dates'), $from === '' && $to === '']] as [$action, $text, $active])
                        <button type="button" wire:click="{{ $action }}"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $active ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">{{ $text }}</button>
                    @endforeach
                </div>
                @if ($hasFilters)
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10 sm:ml-auto">
                        <i class="bi bi-x-lg"></i> {{ __('Clear filters') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,paymentFilter,clientFilter,cashierFilter,from,to,today,allDates,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($sales->isEmpty())
            <div class="flex flex-col items-center justify-center border-t border-slate-100 px-6 py-16 text-center dark:border-white/10">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-receipt"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No sales found') }}</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ $hasFilters ? __('Try a different search, or clear the filters.') : __('Sales you make today will show up here.') }}
                </p>
                @if ($hasFilters)
                    <button type="button" wire:click="resetFilters" class="{{ $soft }} mt-5">
                        <i class="bi bi-x-lg"></i> {{ __('Clear filters') }}
                    </button>
                @elseif ($canOperate && $myShift)
                    <a href="{{ route('admin.sales.create') }}" wire:navigate class="{{ $primary }} mt-5"><i
                            class="bi bi-plus-lg"></i> {{ __('Make the first sale') }}</a>
                @endif
            </div>
        @else
            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto border-t border-slate-100 dark:border-white/10 md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            <th class="py-3 pl-5 pr-3 font-medium">{{ __('Invoice') }}</th>
                            <th class="px-3 py-3 font-medium">{{ __('Items') }}</th>
                            <th class="px-3 py-3 font-medium">{{ __('Customer') }}</th>
                            <th class="px-3 py-3 font-medium">{{ __('Cashier') }}</th>
                            <th class="px-3 py-3 text-right font-medium">{{ __('Total') }}</th>
                            <th class="px-3 py-3 font-medium">{{ __('Payment') }}</th>
                            <th class="px-3 py-3 font-medium">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10">
                        @foreach ($sales as $sale)
                            @php
                                $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip, 'bg-slate-400'];
                                $pm = $sale->status === 'hold' ? null : $payMeta[$sale->payment_status] ?? $payMeta['unpaid'];
                                $who = $cashierNames[$sale->created_by] ?? null;
                            @endphp
                            <tr wire:key="sale-{{ $sale->id }}"
                                class="group transition hover:bg-slate-50 dark:hover:bg-white/[0.04]">
                                <td class="py-3.5 pl-5 pr-3">
                                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                        class="font-mono text-sm font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $sale->invoice_no }}</a>
                                    <p class="text-xs text-slate-400">{{ $dt($sale->sold_at)?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center">
                                        <div class="flex -space-x-2">
                                            @foreach ($sale->items->take(3) as $item)
                                                @if ($images[$item->variant_id] ?? null)
                                                    <img src="{{ $images[$item->variant_id] }}" alt=""
                                                        title="{{ $item->product_name_en }}"
                                                        class="h-9 w-9 rounded-lg object-cover ring-2 ring-white dark:ring-slate-900">
                                                @else
                                                    <span title="{{ $item->product_name_en }}"
                                                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-[10px] font-bold text-slate-400 ring-2 ring-white dark:bg-slate-800 dark:ring-slate-900">{{ $initials($item->product_name_en) }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                        @if ($sale->items->count() > 3)
                                            <span class="ml-2 text-xs font-semibold text-slate-400">+{{ $sale->items->count() - 3 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 font-medium text-slate-700 dark:text-slate-200">
                                    {{ $sale->customer?->name_en ?? __('Walk-in') }}</td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-500 dark:bg-white/10 dark:text-slate-300">{{ $initials($who) }}</span>
                                        <span class="truncate text-slate-600 dark:text-slate-300">{{ $who ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $money($sale->total, $sale->currency) }}
                                    @if ($sale->discount_amount > 0)
                                        <span class="block text-[11px] font-medium text-emerald-600 dark:text-emerald-400">−{{ $money($sale->discount_amount, $sale->currency) }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($pm)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $pm[1] }}">{{ $pm[0] }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $sm[1] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $sm[2] }}"></span>{{ $sm[0] }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        @if ($sale->status === 'hold' && $canOperate)
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                                                    class="bi bi-credit-card"></i> {{ __('Take payment') }}</a>
                                            <a href="{{ route('admin.sales.edit', $sale->id) }}" wire:navigate
                                                aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"
                                                class="{{ $iconBtn }}"><i class="bi bi-pencil"></i></a>
                                            <button type="button" wire:click="delete('{{ $sale->id }}')"
                                                wire:confirm="{{ __('Delete this held sale?') }}"
                                                aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"
                                                class="{{ $iconBtn }} hover:!text-rose-500"><i class="bi bi-trash"></i></button>
                                        @else
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                aria-label="{{ __('View') }}" title="{{ __('View') }}"
                                                class="{{ $iconBtn }}"><i class="bi bi-eye"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10 md:hidden">
                @foreach ($sales as $sale)
                    @php
                        $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip, 'bg-slate-400'];
                        $first = $sale->items->first();
                    @endphp
                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                        wire:key="sale-m-{{ $sale->id }}" class="flex items-center gap-3 p-4 active:bg-slate-50 dark:active:bg-white/5">
                        @if ($first && ($images[$first->variant_id] ?? null))
                            <img src="{{ $images[$first->variant_id] }}" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                        @else
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold text-slate-400 dark:bg-white/10">{{ $initials($first?->product_name_en) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate font-mono text-sm font-semibold text-slate-900 dark:text-white">{{ $sale->invoice_no }}</span>
                                <b class="shrink-0 tabular-nums text-slate-900 dark:text-white">{{ $money($sale->total, $sale->currency) }}</b>
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <span class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $sale->customer?->name_en ?? __('Walk-in') }} · {{ $dt($sale->sold_at)?->format('d M, H:i') }}</span>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $sm[1] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $sm[2] }}"></span>{{ $sm[0] }}
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $sales->firstItem(), 'to' => $sales->lastItem(), 'total' => $sales->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($sales->hasPages())
                        <div>{{ $sales->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}">{{ $pageSize }} / {{ __('page') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    @include('livewire.admin.sale.partials.toast')
</div>
