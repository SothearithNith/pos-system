@php
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    $money = fn($v, $cur = 'USD') => $cur === 'KHR'
        ? number_format((float) $v, 0) . ' ៛'
        : '$' . number_format((float) $v, 2);
    $canWrite = (bool) $this->clientId;
    $base = $canWrite ? $this->baseCurrency() : 'USD';
    $isToday = $from === now()->toDateString() && $to === $from;
    $tone = [
        'draft' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'ordered' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'partial' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        'received' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'unpaid' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $badge = 'inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ';
    $option = fn($v) => collect([$v?->color?->name_en, $v?->size?->name_en, $v?->sku])
        ->filter()
        ->implode(' / ');
    $indigo = 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15';
    $amber = 'bg-amber-50 text-amber-600 dark:bg-amber-500/15';
    $green = 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15';
    $rose = 'bg-rose-50 text-rose-600 dark:bg-rose-500/15';
    $owed = [__('We still owe'), $money($due, $base), 'bi-wallet2', $rose, null];
    // [label, value, icon, color, status to filter by]
    $tiles = match ($page) {
        'receiving' => [
            [__('Waiting to receive'), $counts['ordered'] ?? 0, 'bi-truck', $amber, 'ordered'],
            [__('Partly received'), $counts['partial'] ?? 0, 'bi-hourglass-split', $indigo, 'partial'],
            [__('Received'), $counts['received'] ?? 0, 'bi-check2-circle', $green, 'received'],
        ],
        'dues' => [
            $owed,
            [__('Unpaid bills'), $counts->sum(), 'bi-receipt', $amber, ''],
            [__('Suppliers'), $supplierDues->count(), 'bi-people', $indigo, null],
        ],
        default => [
            [__('All purchases'), $counts->sum(), 'bi-bag', $indigo, ''],
            [__('Waiting to receive'), $counts['ordered'] ?? 0, 'bi-box-seam', $amber, 'ordered'],
            [__('Received'), $counts['received'] ?? 0, 'bi-check2-circle', $green, 'received'],
            $owed,
        ],
    };
    $percent = fn($part, $whole) => (float) $whole > 0
        ? min(100, (int) round(((float) $part / (float) $whole) * 100))
        : 0;
    $help = [
        'orders' => __('Order, receive stock and pay suppliers.'),
        'receiving' => __('Tap Receive when goods arrive.'),
        'dues' => __('Bills not fully paid. Tap a supplier to see only theirs.'),
    ][$page];
    $tabs = match ($page) {
        'orders' => ['', 'draft', 'ordered', 'partial', 'received', 'cancelled'],
        default => ['', 'ordered', 'partial', 'received'],
    };
    $err = 'mt-1 text-xs text-rose-500';
@endphp

<div class="space-y-5" x-data="{ preview: null }">
    <x-busy target="order,cancel,delete,receive,pay,__dispatch" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ $help }}</p>
        @if ($canWrite && $page === 'orders')
            <a href="{{ route('admin.purchase-orders.create') }}" wire:navigate x-data="{ going: false }"
                @click="going = true" class="pf-btn"><i class="bi bi-plus-lg" x-show="! going"></i><span x-show="going"
                    x-cloak class="{{ $spinner }}"></span> {{ __('New purchase') }}</a>
        @endif
    </div>

    @if (session('status') || session('error'))
        <div wire:key="flash" x-init="setTimeout(() => $dispatch('swal:toast', { type: @js(session('error') ? 'error' : 'success'), message: @js(session('status') ?? session('error')) }), 150)"></div>
    @endif

    <div
        class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-slate-200/70 ring-1 ring-slate-200/70 dark:bg-white/10 dark:ring-white/10 {{ count($tiles) === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
        @foreach ($tiles as $n => [$text, $value, $icon, $color, $filter])
            <button type="button" wire:key="tile-{{ $page }}-{{ $n }}"
                @if ($filter !== null) wire:click="$set('status', '{{ $filter }}')" @else disabled @endif
                class="flex items-center gap-3 bg-white px-5 py-4 text-left dark:bg-slate-900 {{ $filter !== null ? 'hover:bg-slate-50 dark:hover:bg-slate-800' : 'cursor-default' }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $color }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span class="block truncate text-xs text-slate-500">{{ $text }}</span>
                    <span
                        class="block truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $value }}</span>
                </span>
            </button>
        @endforeach
    </div>

    @if ($supplierDues->isNotEmpty())
        <div class="flex gap-3 overflow-x-auto p-0.5">
            @foreach ($supplierDues as $row)
                <button type="button" wire:key="sd-{{ $row->supplier_id }}"
                    wire:click="pickSupplier({{ (int) $row->supplier_id }})"
                    class="pf-card min-w-[12rem] shrink-0 !p-4 text-left {{ $supplierId === (int) $row->supplier_id ? '!ring-2 !ring-indigo-500' : '' }}">
                    <span
                        class="block truncate text-sm font-bold text-slate-900 dark:text-white">{{ $supplierNames[$row->supplier_id] ?? '—' }}</span>
                    <span
                        class="block text-lg font-bold tabular-nums text-rose-600">{{ $money($row->due, $base) }}</span>
                    <span class="block text-xs text-slate-500">{{ $row->bills }} {{ __('bills') }}</span>
                </button>
            @endforeach
        </div>
    @endif

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex gap-1 overflow-x-auto px-3 pt-3">
            @foreach ($tabs as $tab)
                <button type="button" wire:key="tab-{{ $tab ?: 'all' }}"
                    wire:click="$set('status', '{{ $tab }}')"
                    aria-pressed="{{ $status === $tab ? 'true' : 'false' }}"
                    class="shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold {{ $status === $tab ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                    {{ $tab ? __(ucfirst($tab)) : __('All') }} <span
                        class="ml-1 text-xs opacity-70">{{ $tab ? $counts[$tab] ?? 0 : $counts->sum() }}</span>
                </button>
            @endforeach
        </div>

        <div
            class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3 dark:border-white/10 lg:flex-nowrap">
            <div class="relative min-w-[12rem] flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search number, supplier or product…') }}" class="pf-input pl-10 pr-10">
                <span wire:loading wire:target="search"
                    class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
            </div>
            <div class="w-full sm:w-60"><x-date-range from="from" to="to" /></div>
            <div class="w-full sm:w-40">
                <x-searchable-select wire:model.live="paymentStatus" :options="[
                    ['id' => 'unpaid', 'name_en' => __('Unpaid')],
                    ['id' => 'partial', 'name_en' => __('Partial')],
                    ['id' => 'paid', 'name_en' => __('Paid')],
                ]" :placeholder="__('All payments')" />
            </div>
            <button type="button" wire:click="{{ $from || $to ? 'clearDates' : 'today' }}"
                class="pf-btn-soft shrink-0 ring-1 ring-slate-200 dark:ring-white/10">{{ $from || $to ? __('All dates') : __('Today') }}</button>
            @if (
                $search !== '' ||
                    $status !== '' ||
                    $paymentStatus !== '' ||
                    ($page === 'orders' ? !$isToday : $from || $to) ||
                    $supplierId)
                <button type="button" wire:click="clearFilters" aria-label="{{ __('Reset') }}"
                    title="{{ __('Reset') }}" class="pf-icon-btn"><i class="bi bi-arrow-counterclockwise"
                        wire:loading.remove wire:target="clearFilters"></i><span wire:loading wire:target="clearFilters"
                        class="{{ $spinner }}"></span></button>
            @endif
        </div>

        <div wire:loading.delay.short class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        <ul class="divide-y divide-slate-100 dark:divide-white/5" wire:loading.class="pointer-events-none opacity-60"
            wire:target="search,status,paymentStatus,from,to,clearDates,today,clearFilters,pickSupplier,gotoPage,nextPage,previousPage">
            @forelse ($purchases as $p)
                @php
                    $pay = $p->payment_status ?? 'unpaid';
                    $owes = (float) $p->total - (float) $p->paid_amount;
                    $canReceive = $canWrite && in_array($p->status, ['ordered', 'partial']);
                    $canPay = $canWrite && in_array($p->status, ['ordered', 'partial', 'received']) && $pay !== 'paid';
                    $first = $p->items->first();
                    $photo = $first ? $this->variantImage($first->variant) : null;
                    $main = match (true) {
                        $canWrite && $p->status === 'draft' => ['askOrder', 'bi-send', __('Order')],
                        $canPay && ($page === 'dues' || !$canReceive) => ['openPay', 'bi-cash-coin', __('Pay')],
                        $canReceive => ['openReceive', 'bi-box-arrow-in-down', __('Receive')],
                        default => ['view', 'bi-eye', __('View')],
                    };
                    [$action, $actionIcon, $actionText] = $main;
                    $menu =
                        'flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5';
                @endphp
                <li wire:key="po-{{ $p->id }}"
                    class="grid items-center gap-3 px-4 py-4 transition hover:bg-slate-50/70 dark:hover:bg-white/[0.03] md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_11rem]">
                    <button type="button" wire:click="view({{ $p->id }})"
                        class="flex min-w-0 items-center gap-3 text-left">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-slate-400 dark:bg-white/10">
                            @if ($photo)
                                <img src="{{ $photo }}" alt="" loading="lazy"
                                class="h-full w-full object-cover">@else<i class="bi bi-box-seam"></i>
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span
                                class="block truncate text-sm font-bold text-slate-900 dark:text-white">{{ $p->supplier?->name_en ?? '—' }}
                                @if ($p->invoice_file)
                                    <i class="bi bi-paperclip text-indigo-500"></i>
                                    @endif @if ($p->note)
                                        <i class="bi bi-sticky text-amber-500"></i>
                                    @endif
                            </span>
                            <span
                                class="block truncate text-xs text-slate-500">{{ $p->items->map(fn($i) => $i->variant?->product?->name_en)->unique()->implode(', ') }}</span>
                            <span class="block truncate text-xs text-slate-400">{{ $p->purchase_no }} ·
                                {{ $p->created_at?->format('d M Y') }}</span>
                            @unless ($canWrite)
                                <span class="block text-xs text-indigo-500">{{ $clientNames[$p->client_id] ?? '—' }}</span>
                            @endunless
                        </span>
                    </button>

                    <div>
                        <span class="{{ $badge . ($tone[$p->status] ?? '') }}">{{ __(ucfirst($p->status)) }}</span>
                        @if (in_array($p->status, ['ordered', 'partial', 'received']))
                            <div class="mt-2 h-1.5 w-32 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-indigo-500"
                                    style="width: {{ $percent($p->received_total, $p->ordered_qty) }}%"></div>
                            </div>
                        @endif
                        <p class="mt-1 text-xs tabular-nums text-slate-500">{{ __('Received') }}
                            {{ (int) $p->received_total }} / {{ (int) $p->ordered_qty }}</p>
                    </div>

                    <div>
                        <p class="text-base font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ $money($p->total, $p->currency) }}</p>
                        @if ($pay === 'paid')
                            <span class="{{ $badge . $tone['paid'] }}">{{ __('Paid') }}</span>
                        @elseif ($p->status !== 'cancelled')
                            <p class="text-xs font-semibold text-rose-600">{{ __('Due') }}
                                {{ $money($owes, $p->currency) }}</p>
                        @endif
                        @if ($p->usd_to_khr)
                            <p class="text-[11px] text-slate-400">$1 = {{ number_format($p->usd_to_khr) }} ៛</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-1">
                        <button type="button" wire:key="main-{{ $p->id }}-{{ $action }}"
                            wire:click="{{ $action }}({{ $p->id }})" wire:loading.attr="disabled"
                            wire:target="{{ $action }}({{ $p->id }})"
                            class="{{ $action === 'view' ? 'pf-btn-soft ring-1 ring-slate-200 dark:ring-white/10' : 'pf-btn' }} flex-1 !py-2 !text-xs">
                            <i class="bi {{ $actionIcon }}" wire:loading.remove
                                wire:target="{{ $action }}({{ $p->id }})"></i><span wire:loading
                                wire:target="{{ $action }}({{ $p->id }})"
                                class="{{ $spinner }}"></span> {{ $actionText }}
                        </button>

                        <div x-data="{ open: false }" class="relative">
                            <button type="button" @click="open = ! open" @click.outside="open = false"
                                :aria-expanded="open" aria-label="{{ __('More actions') }}" class="pf-icon-btn"><i
                                    class="bi bi-three-dots-vertical"></i></button>
                            <div x-show="open" x-cloak x-transition.origin.top.right @click="open = false"
                                class="absolute right-0 z-20 mt-1 w-48 rounded-xl bg-white p-1 shadow-xl ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                <button type="button" wire:click="view({{ $p->id }})"
                                    class="{{ $menu }}"><i class="bi bi-eye text-slate-400"></i>
                                    {{ __('View') }}</button>
                                @if ($canReceive && $action !== 'openReceive')
                                    <button type="button" wire:click="openReceive({{ $p->id }})"
                                        class="{{ $menu }}"><i
                                            class="bi bi-box-arrow-in-down text-slate-400"></i>
                                        {{ __('Receive') }}</button>
                                @endif
                                @if ($canPay && $action !== 'openPay')
                                    <button type="button" wire:click="openPay({{ $p->id }})"
                                        class="{{ $menu }}"><i class="bi bi-cash-coin text-slate-400"></i>
                                        {{ __('Pay') }}</button>
                                @endif
                                @if ($canWrite && $p->status === 'draft')
                                    <a href="{{ route('admin.purchase-orders.edit', $p->id) }}" wire:navigate
                                        class="{{ $menu }}"><i
                                            class="bi bi-pencil-square text-slate-400"></i> {{ __('Edit') }}</a>
                                @endif
                                @if ($canWrite && in_array($p->status, ['draft', 'ordered']) && (float) $p->paid_amount == 0)
                                    <button type="button" wire:click="askCancel({{ $p->id }})"
                                        class="{{ $menu }}"><i class="bi bi-x-circle text-slate-400"></i>
                                        {{ __('Cancel purchase') }}</button>
                                @endif
                                @if ($canWrite && in_array($p->status, ['draft', 'cancelled']))
                                    <button type="button" wire:click="askDelete({{ $p->id }})"
                                        class="{{ $menu }} !text-rose-600"><i class="bi bi-trash3"></i>
                                        {{ __('Delete') }}</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </li>
            @empty
                <li class="py-16 text-center text-sm text-slate-500"><i
                        class="bi bi-bag mb-2 block text-3xl text-slate-300"></i>{{ __('No purchases found') }}</li>
            @endforelse
        </ul>
        @if ($purchases->isNotEmpty())
            <div class="rounded-b-2xl border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination
                    :paginator="$purchases" /></div>
        @endif
    </div>

    @if ($modal && ($c = $this->current))
        @include("livewire.admin.purchase.partials.{$modal}-modal")
    @endif

    <div x-show="preview" x-cloak @click="preview = null" @keydown.escape.window="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4">
        <img :src="preview" alt=""
            class="max-h-[80vh] max-w-full rounded-2xl bg-white object-contain">
    </div>
</div>
