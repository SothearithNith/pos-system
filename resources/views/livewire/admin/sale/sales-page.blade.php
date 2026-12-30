@php
    use Illuminate\Support\Carbon;
    use App\Support\Money;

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

    $panel = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200/80 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:focus:bg-slate-800 dark:focus:ring-primary-400';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50';
    $iconBtn =
        'rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white';
    $chip = 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';

    $money = fn($v, $code = 'USD') => Money::format($v, $code, $symbol);
    $when = fn($v, $f) => $v ? Carbon::parse($v)->format($f) : '';

    $green = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300';
    $amber = 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
    $rose = 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300';
    $statusMeta = [
        'completed' => [__('Completed'), $green],
        'hold' => [__('On hold'), $amber],
        'void' => [__('Void'), $rose],
    ];
    $payMeta = [
        'paid' => [__('Paid'), $green],
        'partial' => [__('Partial'), $amber],
        'unpaid' => [__('Unpaid (Due)'), $rose],
    ];
    $payOptions = collect($payMeta)->map(fn($m, $k) => ['id' => $k, 'name_en' => $m[0]])->values()->all();
    $tabs = [
        '' => [__('All sales'), 'total'],
        'completed' => [__('Completed'), 'completed'],
        'hold' => [__('On hold'), 'hold'],
        'void' => [__('Voided'), 'void'],
    ];
    $period = $isDefaultDates ? __('Today') : ($from || $to ? ($from ?: '…') . ' → ' . ($to ?: '…') : __('All dates'));
    $cards = [
        [
            __('Revenue') . ' · ' . $period,
            $stats['revenue'],
            $stats['revenue_khr'],
            trans_choice(':n completed sale|:n completed sales', $stats['completed'], ['n' => $stats['completed']]),
            'bi-cash-coin',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15',
        ],
        [
            __('Unpaid / Partial Due'),
            $stats['due_total'],
            $stats['due_khr'],
            trans_choice(':n invoice with balance|:n invoices with balance', $stats['due_count'], [
                'n' => $stats['due_count'],
            ]),
            'bi-clock-history',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15',
        ],
    ];
@endphp

<div class="space-y-5">
    @include('livewire.admin.sale.partials.nav')
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]">
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($cards as [$title, $usd, $khr, $sub, $icon, $tone])
                <div class="{{ $panel }} flex items-center gap-4 p-5">
                    <span
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl text-2xl {{ $tone }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $title }}</p>
                        <p class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($usd) }}</p>
                        @if ($khr > 0)
                            <p class="text-sm font-semibold tabular-nums text-emerald-600">≈ {{ $money($khr, 'KHR') }}
                            </p>
                        @endif
                        <p class="text-xs text-slate-400">{{ $sub }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($canOperate)
            <div class="{{ $panel }} flex flex-col justify-center gap-2 p-5 sm:items-end">
                @if ($myShift)
                    <a href="{{ route('admin.sales.create') }}" wire:navigate class="{{ $primary }}"><i
                            class="bi bi-plus-lg"></i> {{ __('New sale') }}</a>
                @else
                    <button type="button" disabled class="{{ $primary }}"><i class="bi bi-plus-lg"></i>
                        {{ __('New sale') }}</button>
                @endif
                <p class="text-xs font-medium {{ $myShift ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $myShift ? __('Shift open on :register', ['register' => db_translation($myShift->register, 'name') ?? '—']) : __('Open a cash shift to start selling.') }}
                </p>
            </div>
        @endif
    </div>

    <div class="{{ $panel }} overflow-hidden">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 dark:border-white/10">
            @foreach ($tabs as $key => [$label, $stat])
                <button type="button" wire:key="tab-{{ $stat }}"
                    wire:click="$set('status', '{{ $key }}')"
                    class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-3.5 text-sm font-semibold {{ $status === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500' }}">
                    {{ $label }} <span
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $chip }}">{{ $stats[$stat] }}</span>
                </button>
            @endforeach
        </div>

        <div class="flex flex-col gap-3 p-4 xl:flex-row xl:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by invoice, customer or phone…') }}" class="{{ $input }} pl-10">
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="w-full lg:w-auto lg:shrink-0"><x-date-range from="from" to="to" /></div>
                @if ($isPlatform)
                    <div class="sm:w-48"><x-searchable-select wire:model.live="clientFilter" :options="$this->clients"
                            subLabelKey="name_kh" :placeholder="__('All clients')" /></div>
                @endif
                <div class="sm:w-44"><x-searchable-select wire:model.live="paymentFilter" :options="$payOptions"
                        :placeholder="__('All payments')" /></div>
                <div class="sm:w-44"><x-searchable-select wire:model.live="cashierFilter" :options="$this->filterCashiers"
                        :placeholder="__('All cashiers')" :disabled="$isPlatform && $clientFilter === ''" /></div>
                @if ($hasFilters)
                    <button type="button" wire:click="resetFilters"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50"><i
                            class="bi bi-x-lg"></i> {{ __('Clear filters') }}</button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($sales->isEmpty())
            <div class="border-t border-slate-100 px-6 py-16 text-center dark:border-white/10">
                <i class="bi bi-receipt text-3xl text-slate-400"></i>
                <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No sales found') }}</p>
            </div>
        @else
            <div class="hidden overflow-x-auto border-t border-slate-100 dark:border-white/10 md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/80 dark:bg-white/[0.03]">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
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
                                $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip];
                                $pm =
                                    $sale->status === 'hold'
                                        ? null
                                        : $payMeta[$sale->payment_status] ?? $payMeta['unpaid'];
                                $due = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);
                                $dueRiel = $sale->currency === 'USD' ? Money::riel($due, $sale->exchange_rate) : null;
                            @endphp
                            <tr wire:key="sale-{{ $sale->id }}"
                                class="hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                                <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                        class="font-mono font-semibold text-slate-900 hover:text-indigo-600 dark:text-white">{{ $sale->invoice_no }}</a>
                                    <p class="text-xs text-slate-400">{{ $when($sale->sold_at, 'd M Y, H:i') }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">
                                        {{ db_translation($sale->customer, 'name') ?? __('Walk-in') }}</p>
                                    <p class="text-xs text-slate-400"><i class="bi bi-person"></i>
                                        {{ $cashierNames[$sale->created_by] ?? '—' }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center -space-x-2">
                                        @foreach ($sale->items->take(3) as $item)
                                            @if ($images[$item->variant_id] ?? null)
                                                <img src="{{ $images[$item->variant_id] }}" alt=""
                                                    loading="lazy"
                                                    class="h-9 w-9 rounded-full object-cover ring-2 ring-white dark:ring-slate-900">
                                            @else
                                                <span
                                                    class="flex h-9 w-9 items-center justify-center rounded-full text-[10px] font-bold ring-2 ring-white dark:ring-slate-900 {{ $chip }}">{{ mb_strtoupper(mb_substr(db_translation($item, 'product_name') ?: '?', 0, 2)) }}</span>
                                            @endif
                                        @endforeach
                                        @if ($sale->items->count() > 3)
                                            <span
                                                class="pl-4 text-xs font-semibold text-slate-400">+{{ $sale->items->count() - 3 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums">
                                    <x-dual-money :usd="$sale->total" :rate="$sale->exchange_rate" :currency="$sale->currency"
                                        class="text-slate-900 dark:text-white" />
                                    @if ($sale->status === 'completed' && $due > 0)
                                        <p class="text-[11px] font-semibold text-amber-600">{{ __('Due:') }}
                                            {{ $money($due, $sale->currency) }} {{ $dueRiel ? '· ' . $dueRiel : '' }}
                                        </p>
                                    @elseif ($sale->discount_amount > 0)
                                        <p class="text-[11px] font-medium text-emerald-600">
                                            −{{ $money($sale->discount_amount, $sale->currency) }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($pm)
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $pm[1] }}">{{ $pm[0] }}</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5"><span
                                        class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $sm[1] }}">{{ $sm[0] }}</span>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        @if ($sale->status === 'hold' && $canOperate)
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white"><i
                                                    class="bi bi-credit-card"></i> {{ __('Pay') }}</a>
                                            <a href="{{ route('admin.sales.edit', $sale->id) }}" wire:navigate
                                                class="{{ $iconBtn }}"><i class="bi bi-pencil"></i></a>
                                            <button type="button" wire:click="confirmDelete('{{ $sale->id }}')"
                                                class="{{ $iconBtn }} hover:!text-rose-500"><i
                                                    class="bi bi-trash"></i></button>
                                        @elseif ($sale->status === 'completed' && $due > 0 && $canOperate)
                                            <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                                                class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white"><i
                                                    class="bi bi-cash"></i> {{ __('Pay due') }}</a>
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

            <div
                class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10 md:hidden">
                @foreach ($sales as $sale)
                    @php
                        $sm = $statusMeta[$sale->status] ?? [$sale->status, $chip];
                        $due = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);
                    @endphp
                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                        wire:key="sale-m-{{ $sale->id }}" class="flex items-center justify-between gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-mono text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $sale->invoice_no }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ db_translation($sale->customer, 'name') ?? __('Walk-in') }} ·
                                {{ $when($sale->sold_at, 'd M, H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <x-dual-money :usd="$sale->total" :rate="$sale->exchange_rate" :currency="$sale->currency"
                                class="text-slate-900 dark:text-white" />
                            @if ($sale->status === 'completed' && $due > 0)
                                <p class="text-[11px] font-semibold text-amber-600">{{ __('Due:') }}
                                    {{ $money($due, $sale->currency) }}</p>
                            @else
                                <p><span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $sm[1] }}">{{ $sm[0] }}</span>
                                </p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination :paginator="$sales" />
            </div>
        @endif
    </div>
</div>
