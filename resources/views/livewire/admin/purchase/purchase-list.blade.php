@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 active:scale-[.99] disabled:cursor-wait disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 disabled:cursor-wait disabled:opacity-60 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    // CSS spinner: takes the colour of the text around it
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    // row buttons stay locked while any of these is running
    $busyTargets = 'view,openReceive,openPay,order,cancel,delete';

    $tones = [
        'draft' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'ordered' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'partial' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        'received' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'unpaid' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $dots = [
        'draft' => 'bg-slate-400',
        'ordered' => 'bg-indigo-500',
        'partial' => 'bg-amber-500',
        'received' => 'bg-emerald-500',
        'paid' => 'bg-emerald-500',
        'unpaid' => 'bg-rose-500',
        'cancelled' => 'bg-rose-500',
    ];
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize ';
    $money = fn($v) => '$' . number_format((float) $v, 2);
    $canWrite = (bool) $this->clientId;
    $todayStr = now()->toDateString();
    $isToday = $from === $todayStr && $to === $todayStr;
    $hasFilters = $search !== '' || $status !== '' || $paymentStatus !== '' || !$isToday;

    $paymentOptions = [
        ['id' => 'unpaid', 'name_en' => __('Unpaid')],
        ['id' => 'partial', 'name_en' => __('Partial')],
        ['id' => 'paid', 'name_en' => __('Paid')],
    ];

    $thumb = function ($variant, string $size = 'h-12 w-12', bool $zoom = false) {
        $url = $this->variantImage($variant);
        $name = $this->variantLabel($variant);

        if (!$url) {
            $initials = e(mb_strtoupper(mb_substr($variant?->product?->name_en ?? ($variant?->name_en ?? '?'), 0, 2)));
            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                $initials .
                '</span>';
        }

        $img = '<img src="' . e($url) . '" alt="" loading="lazy" class="h-full w-full object-cover">';
        $box = $size . ' shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10';

        if (!$zoom) {
            return '<span class="block ' . $box . '">' . $img . '</span>';
        }

        $payload = \Illuminate\Support\Js::from(['src' => $url, 'name' => $name]);
        return '<button type="button" title="' .
            e(__('Preview image')) .
            '" aria-label="' .
            e(__('Preview image')) .
            '" @click.stop="preview = ' .
            $payload .
            '" class="group relative block ' .
            $box .
            ' transition hover:ring-2 hover:ring-indigo-500">' .
            $img .
            '<span class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i class="bi bi-arrows-fullscreen text-xs"></i></span></button>';
    };

    $names = fn($v) => [
        $v?->product?->name_en ?? ($v?->name_en ?? '—'),
        trim(
            ($v?->product && $v?->name_en ? $v->name_en : '') .
                ($v?->sku ?? ($v?->code ?? $v?->barcode) ? ' · ' . ($v->sku ?? ($v->code ?? $v->barcode)) : ''),
            ' ·',
        ),
    ];

    $tiles = [
        [
            __('All purchases'),
            $counts->sum(),
            'bi-bag',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            __('Waiting to receive'),
            ($counts['ordered'] ?? 0) + ($counts['partial'] ?? 0),
            'bi-box-seam',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            __('Received'),
            $counts['received'] ?? 0,
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        [
            __('Amount due (base)'),
            $money($due),
            'bi-wallet2',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        ],
    ];

    $actions = function ($p) use ($canWrite) {
        $list = [['view', 'bi-eye', __('View'), null, 'hover:text-indigo-600']];
        if (!$canWrite) {
            return $list;
        }
        if ($p->status === 'draft') {
            $list[] = ['edit', 'bi-pencil-square', __('Edit'), null, 'hover:text-indigo-600'];
            $list[] = ['order', 'bi-send', __('Order'), __('Mark this purchase as ordered?'), 'hover:text-indigo-600'];
        }
        if (in_array($p->status, ['ordered', 'partial'])) {
            $list[] = ['openReceive', 'bi-box-arrow-in-down', __('Receive'), null, 'hover:text-emerald-600'];
        }
        if (in_array($p->status, ['ordered', 'partial', 'received']) && $p->payment_status !== 'paid') {
            $list[] = ['openPay', 'bi-cash-coin', __('Pay'), null, 'hover:text-emerald-600'];
        }
        if (in_array($p->status, ['draft', 'ordered']) && (float) $p->paid_amount == 0) {
            $list[] = ['cancel', 'bi-x-circle', __('Cancel'), __('Cancel this purchase?'), 'hover:text-amber-600'];
        }
        if (in_array($p->status, ['draft', 'cancelled'])) {
            $list[] = ['delete', 'bi-trash3', __('Delete'), __('Delete this purchase?'), 'hover:text-rose-600'];
        }
        return $list;
    };

    $percent = fn($part, $whole) => (float) $whole > 0 ? min(100, round(((float) $part / (float) $whole) * 100)) : 0;

    $stack = function ($p, string $size = 'h-9 w-9') use ($thumb) {
        $html = '<div class="flex items-center -space-x-2">';
        foreach ($p->items->take(3) as $item) {
            $html .=
                '<span class="rounded-xl ring-2 ring-white dark:ring-slate-900">' .
                $thumb($item->variant, $size) .
                '</span>';
        }
        $more = $p->items_count - 3;
        if ($more > 0) {
            $html .=
                '<span class="flex ' .
                $size .
                ' items-center justify-center rounded-xl bg-slate-100 text-[11px] font-bold text-slate-600 ring-2 ring-white dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-900">+' .
                $more .
                '</span>';
        }
        return $html . '</div>';
    };
@endphp

<div class="space-y-6" x-data="{
    toast: null,
    t: null,
    box: null,
    preview: null,
    confirmAction(method, id, title, button) {
        this.box = { method, id, title, button };
    },
    runConfirmed() {
        this.$wire.call(this.box.method, this.box.id);
        this.box = null;
    },
}"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)" @if (session('status') || session('error'))
    x-init="toast = { message: @js(session('status') ?? session('error')), type: '{{ session('error') ? 'error' : 'success' }}' };
    t = setTimeout(() => toast = null, 4000)"
    @endif>

    {{-- Processing overlay: blocks further clicks until the server answers --}}
    <div wire:loading.flex wire:target="order,cancel,delete,receive,pay" role="status" aria-live="polite"
        class="fixed inset-0 z-[80] cursor-wait items-center justify-center bg-slate-900/40 backdrop-blur-[2px]">
        <div
            class="flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-semibold text-slate-700 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10">
            <span class="h-6 w-6 animate-spin rounded-full border-[3px] border-indigo-600 border-t-transparent"></span>
            {{ __('Processing…') }}
        </div>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Order, receive stock, attach supplier invoices, and track payments.') }}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <div
                class="inline-flex rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <button type="button" wire:click="today" wire:loading.attr="disabled" wire:target="today,clearDates"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition disabled:cursor-wait {{ $isToday ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    <span wire:loading wire:target="today" class="{{ $spinner }}"></span>
                    {{ __('Today') }}
                </button>
                <button type="button" wire:click="clearDates" wire:loading.attr="disabled"
                    wire:target="today,clearDates"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition disabled:cursor-wait {{ !$from && !$to ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    <span wire:loading wire:target="clearDates" class="{{ $spinner }}"></span>
                    {{ __('All dates') }}
                </button>
            </div>

            @if ($canWrite)
                <a href="{{ route('admin.purchase-orders.create') }}" wire:navigate x-data="{ going: false }"
                    @click="going = true" class="{{ $primary }}">
                    <i class="bi bi-plus-lg" x-show="!going"></i>
                    <span x-show="going" x-cloak class="{{ $spinner }}"></span>
                    {{ __('New purchase') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Summary KPI Tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$text, $value, $icon, $tone])
            <div
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}">
                    <i class="bi {{ $icon }}"></i>
                </span>
                <div class="min-w-0">
                    <p
                        class="truncate text-2xl font-bold leading-none tabular-nums tracking-tight text-slate-900 dark:text-white">
                        {{ $value }}</p>
                    <p class="mt-1 truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $text }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Main Card --}}
    <div
        class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-2 dark:border-white/10">
            @foreach (['', 'draft', 'ordered', 'partial', 'received', 'cancelled'] as $s)
                @php $active = $status === $s; @endphp
                <button type="button" wire:key="tab-{{ $s ?: 'all' }}"
                    wire:click="$set('status', '{{ $s }}')"
                    class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition
                           {{ $active ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    {{ $s ? __(ucfirst($s)) : __('All') }}
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $active ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                        {{ $s ? $counts[$s] ?? 0 : $counts->sum() }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Filters --}}
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10 pr-10"
                    placeholder="{{ __('Search purchase no, invoice no or supplier…') }}">
                <span wire:loading wire:target="search"
                    class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="w-full sm:w-64">
                    <x-date-range from="from" to="to" />
                </div>
                <div class="w-full sm:w-44">
                    <x-searchable-select wire:model.live="paymentStatus" :options="$paymentOptions" :placeholder="__('All payments')" />
                </div>

                @if ($hasFilters)
                    <button type="button"
                        wire:click="$set('search', ''); $set('status', ''); $set('paymentStatus', ''); today()"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3 py-2.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100 disabled:cursor-wait disabled:opacity-60 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,paymentStatus,from,to,today,clearDates,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        {{-- The list fades while filters or pages are loading --}}
        <div wire:loading.class="pointer-events-none opacity-50"
            wire:target="search,status,paymentStatus,from,to,today,clearDates,perPage,gotoPage,nextPage,previousPage"
            class="transition-opacity">
            @if ($purchases->isEmpty())
                <div class="flex flex-col items-center px-6 py-20 text-center">
                    <span
                        class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                        <i class="bi bi-bag"></i>
                    </span>
                    <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">
                        {{ __('No purchases found') }}</p>
                    <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Try changing your search, date range, or filters.') }}</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden overflow-x-auto border-t border-slate-100 dark:border-white/10 md:block">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.02] dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Purchase') }}</th>
                                <th class="px-3 py-3.5">{{ __('Supplier') }}</th>
                                <th class="px-3 py-3.5">{{ __('Items') }}</th>
                                <th class="px-3 py-3.5">{{ __('Receiving') }}</th>
                                <th class="px-3 py-3.5 text-right">{{ __('Total') }}</th>
                                <th class="px-3 py-3.5">{{ __('Payment') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($purchases as $p)
                                <tr wire:key="purchase-{{ $p->id }}"
                                    class="text-slate-700 transition hover:bg-slate-50/80 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" wire:click="view({{ $p->id }})"
                                                wire:loading.attr="disabled" wire:target="{{ $busyTargets }}"
                                                class="font-mono font-semibold text-slate-900 hover:text-indigo-600 disabled:cursor-wait dark:text-white dark:hover:text-indigo-300">
                                                {{ $p->purchase_no }}
                                            </button>
                                            @if ($p->invoice_file)
                                                <span title="{{ __('Has invoice attachment') }}"
                                                    class="text-indigo-500"><i class="bi bi-paperclip"></i></span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-400">{{ $p->created_at?->format('d M Y') }}</p>
                                        @unless ($canWrite)
                                            <p class="mt-0.5 text-xs font-medium text-indigo-500"><i
                                                    class="bi bi-building"></i>
                                                {{ $clientNames[$p->client_id] ?? '—' }}</p>
                                        @endunless
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-semibold text-slate-900 dark:text-white">
                                            {{ $p->supplier?->name_en ?? '—' }}</p>
                                        <p class="text-xs text-slate-400"><i class="bi bi-geo-alt"></i>
                                            {{ $p->location?->name_en ?? '—' }}</p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        {!! $stack($p) !!}
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $p->items_count }}
                                            {{ __('items') }}</p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="{{ $badge . ($tones[$p->status] ?? '') }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $dots[$p->status] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->status)) }}
                                        </span>
                                        <div
                                            class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                            <div class="h-full rounded-full bg-indigo-500"
                                                style="width: {{ $percent($p->received_total, $p->ordered_qty) }}%">
                                            </div>
                                        </div>
                                        <p class="mt-1 text-[11px] tabular-nums text-slate-400">
                                            {{ (int) $p->received_total }} / {{ (int) $p->ordered_qty }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-right tabular-nums">
                                        <p class="font-bold text-slate-900 dark:text-white">
                                            {{ $money($p->total) }} <span
                                                class="text-xs font-medium text-slate-400">{{ $p->currency }}</span>
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="{{ $badge . ($tones[$p->payment_status ?? 'unpaid'] ?? '') }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $dots[$p->payment_status ?? 'unpaid'] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->payment_status ?? 'unpaid')) }}
                                        </span>
                                        <div
                                            class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                            <div class="h-full rounded-full bg-emerald-500"
                                                style="width: {{ $percent($p->paid_amount, $p->total) }}%"></div>
                                        </div>
                                        <p class="mt-1 text-[11px] tabular-nums text-slate-400">{{ __('Due') }}
                                            {{ $money($p->total - $p->paid_amount) }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex justify-end gap-0.5">
                                            @foreach ($actions($p) as [$method, $icon, $text, $confirm, $hover])
                                                @if ($method === 'edit')
                                                    <a href="{{ route('admin.purchase-orders.edit', $p->id) }}"
                                                        wire:navigate
                                                        wire:key="a-{{ $p->id }}-{{ $method }}"
                                                        title="{{ $text }}" x-data="{ going: false }"
                                                        @click="going = true"
                                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 dark:hover:bg-white/10 {{ $hover }}">
                                                        <i class="bi {{ $icon }}" x-show="!going"></i>
                                                        <span x-show="going" x-cloak
                                                            class="{{ $spinner }}"></span>
                                                    </a>
                                                    @continue
                                                @endif
                                                <button type="button"
                                                    wire:key="a-{{ $p->id }}-{{ $method }}"
                                                    @if ($confirm) x-on:click="confirmAction(@js($method), {{ $p->id }}, @js($confirm), @js($text))"
                                                    @else wire:click="{{ $method }}({{ $p->id }})" @endif
                                                    wire:loading.attr="disabled" wire:target="{{ $busyTargets }}"
                                                    title="{{ $text }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 disabled:cursor-wait disabled:opacity-50 dark:hover:bg-white/10 {{ $hover }}">
                                                    <i class="bi {{ $icon }}" wire:loading.remove
                                                        wire:target="{{ $method }}({{ $p->id }})"></i>
                                                    <span wire:loading
                                                        wire:target="{{ $method }}({{ $p->id }})"
                                                        class="{{ $spinner }}"></span>
                                                </button>
                                            @endforeach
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
                    @foreach ($purchases as $p)
                        <div wire:key="purchase-m-{{ $p->id }}" class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                        {{ $p->supplier?->name_en ?? '—' }}</p>
                                    <p class="text-xs text-slate-400">
                                        <span class="font-mono">{{ $p->purchase_no }}</span> ·
                                        {{ $p->created_at?->format('d M Y') }}
                                        @if ($p->invoice_file)
                                            <i class="bi bi-paperclip text-indigo-500"></i>
                                        @endif
                                    </p>
                                </div>
                                <p class="shrink-0 font-bold tabular-nums text-slate-900 dark:text-white">
                                    {{ $money($p->total) }} {{ $p->currency }}</p>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                {!! $stack($p, 'h-9 w-9') !!}
                                <span class="text-xs text-slate-400">{{ (int) $p->received_total }} /
                                    {{ (int) $p->ordered_qty }} {{ __('received') }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="{{ $badge . ($tones[$p->status] ?? '') }}"><span
                                        class="h-1.5 w-1.5 rounded-full {{ $dots[$p->status] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->status)) }}</span>
                                <span class="{{ $badge . ($tones[$p->payment_status ?? 'unpaid'] ?? '') }}"><span
                                        class="h-1.5 w-1.5 rounded-full {{ $dots[$p->payment_status ?? 'unpaid'] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->payment_status ?? 'unpaid')) }}</span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @foreach ($actions($p) as [$method, $icon, $text, $confirm, $hover])
                                    @if ($method === 'edit')
                                        <a href="{{ route('admin.purchase-orders.edit', $p->id) }}" wire:navigate
                                            wire:key="m-{{ $p->id }}-{{ $method }}"
                                            x-data="{ going: false }" @click="going = true"
                                            class="{{ $soft }} flex-1">
                                            <i class="bi {{ $icon }}" x-show="!going"></i>
                                            <span x-show="going" x-cloak class="{{ $spinner }}"></span>
                                            {{ $text }}
                                        </a>
                                        @continue
                                    @endif
                                    <button type="button" wire:key="m-{{ $p->id }}-{{ $method }}"
                                        @if ($confirm) x-on:click="confirmAction(@js($method), {{ $p->id }}, @js($confirm), @js($text))"
                                        @else wire:click="{{ $method }}({{ $p->id }})" @endif
                                        wire:loading.attr="disabled" wire:target="{{ $busyTargets }}"
                                        class="{{ $soft }} flex-1">
                                        <i class="bi {{ $icon }}" wire:loading.remove
                                            wire:target="{{ $method }}({{ $p->id }})"></i>
                                        <span wire:loading wire:target="{{ $method }}({{ $p->id }})"
                                            class="{{ $spinner }}"></span>
                                        {{ $text }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pill Pagination Footer --}}
                <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                    <x-pill-pagination :paginator="$purchases" />
                </div>
            @endif
        </div>
    </div>

    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 pt-6 backdrop-blur-sm sm:pt-10"
            wire:key="modal-{{ $modal }}">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[88vh] w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl {{ $modal === 'pay' ? 'max-w-lg' : 'max-w-4xl' }}">

                {{-- Modal Header --}}
                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                        <i
                            class="bi {{ ['view' => 'bi-receipt', 'receive' => 'bi-box-arrow-in-down', 'pay' => 'bi-cash-coin'][$modal] }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-base font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ ['view' => __('Purchase'), 'receive' => __('Receive stock'), 'pay' => __('Pay supplier')][$modal] }}
                            · <span class="font-mono">{{ $this->current->purchase_no }}</span>
                        </h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            @if ($modal === 'receive')
                                {{ __('Enter the quantity that arrived for each product.') }}
                            @elseif ($modal === 'pay')
                                {{ __('Record a payment to the supplier.') }}
                            @else
                                {{ $this->current->supplier?->name_en }} · {{ $this->current->location?->name_en }}
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" wire:loading.attr="disabled"
                        wire:target="closeModal,receive,pay" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 disabled:cursor-wait dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg" wire:loading.remove wire:target="closeModal"></i>
                        <span wire:loading wire:target="closeModal" class="{{ $spinner }}"></span>
                    </button>
                </div>

                <div
                    class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    @if ($modal === 'view')
                        @php $c = $this->current; @endphp

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="{{ $badge . ($tones[$c->status] ?? '') }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dots[$c->status] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($c->status)) }}</span>
                            <span class="{{ $badge . ($tones[$c->payment_status ?? 'unpaid'] ?? '') }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dots[$c->payment_status ?? 'unpaid'] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($c->payment_status ?? 'unpaid')) }}</span>
                            @if ($c->supplier_invoice_no)
                                <span class="text-xs text-slate-400"><i class="bi bi-receipt"></i>
                                    {{ $c->supplier_invoice_no }}</span>
                            @endif
                            <span
                                class="ml-auto text-xs text-slate-400">{{ $c->created_at?->format('d M Y') }}</span>
                        </div>

                        {{-- Attached Invoice File --}}
                        @if ($invUrl = $this->invoiceUrl($c))
                            @php $isPdf = str_ends_with(strtolower($c->invoice_file), '.pdf'); @endphp
                            <div
                                class="flex items-center justify-between gap-3 rounded-2xl bg-indigo-50/70 px-4 py-3 ring-1 ring-indigo-200/70 dark:bg-indigo-500/10 dark:ring-indigo-500/20">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-lg {{ $isPdf ? 'text-rose-500' : 'text-indigo-600' }} shadow-sm dark:bg-slate-800">
                                        <i
                                            class="bi {{ $isPdf ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-image-fill' }}"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-slate-900 dark:text-white">
                                            {{ __('Supplier Invoice Attachment') }}</p>
                                        <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ basename($c->invoice_file) }}</p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    @unless ($isPdf)
                                        <button type="button"
                                            @click="preview = { src: @js($invUrl), name: @js($c->purchase_no) }"
                                            class="{{ $soft }}">
                                            <i class="bi bi-eye"></i> {{ __('Preview') }}
                                        </button>
                                    @endunless
                                    <a href="{{ $invUrl }}" target="_blank"
                                        class="{{ $soft }} !bg-indigo-600 !text-white hover:!bg-indigo-500">
                                        <i class="bi bi-download"></i> {{ __('Open') }}
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Items --}}
                        <section class="space-y-2.5">
                            <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i>
                                {{ __('Products') }}<span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>
                            <div class="space-y-2">
                                @foreach ($c->items as $item)
                                    @php
                                        [$vTitle, $vSub] = $names($item->variant);
                                        $pct = $percent($item->received_qty, $item->quantity);
                                    @endphp
                                    <div wire:key="view-{{ $item->id }}"
                                        class="flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                                        {!! $thumb($item->variant, 'h-12 w-12', true) !!}
                                        <div class="min-w-0 flex-1 basis-40">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $vTitle }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ $vSub ?: '—' }}</p>
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <div
                                                    class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                                                    <div class="h-full rounded-full bg-emerald-500"
                                                        style="width: {{ $pct }}%"></div>
                                                </div>
                                                <span
                                                    class="text-[11px] tabular-nums text-slate-400">{{ $item->received_qty }}
                                                    / {{ $item->quantity }} {{ __('received') }}</span>
                                            </div>
                                        </div>
                                        <div class="ml-auto text-right tabular-nums">
                                            <p class="font-bold text-slate-900 dark:text-white">
                                                {{ $money($item->line_total) }}</p>
                                            <p class="text-xs text-slate-400">{{ $item->quantity }} ×
                                                {{ $money($item->unit_cost) }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        {{-- Payments, Rich-Text Note & Totals --}}
                        <section class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-3">
                                @if ($c->payments->isNotEmpty())
                                    <h3 class="{{ $section }}"><i class="bi bi-cash-coin"></i>
                                        {{ __('Payments') }}<span
                                            class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span></h3>
                                    @foreach ($c->payments as $pay)
                                        <p
                                            class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/[0.03]">
                                            <span class="min-w-0 truncate text-xs">
                                                {{ \Illuminate\Support\Carbon::parse($pay->paid_at)->format('d M Y') }}
                                                · {{ $pay->paymentMethod?->name_en }} {{ $pay->reference_no }}
                                            </span>
                                            <span
                                                class="shrink-0 font-semibold tabular-nums">{{ $money($pay->amount) }}
                                                {{ $pay->currency }}</span>
                                        </p>
                                    @endforeach
                                @endif
                                @if ($c->note)
                                    <div
                                        class="rounded-xl bg-amber-50/70 px-3.5 py-2.5 text-xs text-slate-700 dark:bg-amber-500/10 dark:text-slate-300 [&_ul]:list-disc [&_ul]:pl-5">
                                        <p
                                            class="mb-1 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                                            <i class="bi bi-sticky mr-1"></i>{{ __('Note') }}
                                        </p>
                                        {!! $c->note !!}
                                    </div>
                                @endif
                            </div>

                            <div
                                class="space-y-1.5 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10 sm:col-start-2">
                                @foreach ([__('Subtotal') => $c->subtotal, __('Discount') => $c->discount_amount, __('Tax') => $c->tax_amount] as $text => $value)
                                    <p class="flex justify-between text-slate-500 dark:text-slate-400">
                                        <span>{{ $text }}</span><span
                                            class="tabular-nums">{{ $money($value) }}</span>
                                    </p>
                                @endforeach
                                <p
                                    class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900 dark:border-white/10 dark:text-white">
                                    <span>{{ __('Total') }}</span><span
                                        class="tabular-nums">{{ $money($c->total) }} {{ $c->currency }}</span>
                                </p>
                                <p class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                    <span>{{ __('Paid') }}</span><span
                                        class="tabular-nums">{{ $money($c->paid_amount) }}</span>
                                </p>
                                <p class="flex justify-between font-semibold text-rose-600 dark:text-rose-400">
                                    <span>{{ __('Due') }}</span><span
                                        class="tabular-nums">{{ $money($c->total - $c->paid_amount) }}</span>
                                </p>
                            </div>
                        </section>
                    @elseif ($modal === 'receive')
                        @php $receiveItems = $this->filteredReceiveItems(); @endphp

                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative min-w-0 flex-1">
                                    <i
                                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                                    <input type="search" wire:model.live.debounce.200ms="receiveItemSearch"
                                        placeholder="{{ __('Search variant, SKU, or item that arrived…') }}"
                                        class="{{ $input }} pl-9 pr-10">
                                    <span wire:loading wire:target="receiveItemSearch"
                                        class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
                                </div>
                                @if ($receiveItemSearch !== '')
                                    <button type="button" wire:click="$set('receiveItemSearch', '')"
                                        wire:loading.attr="disabled" class="{{ $soft }} px-3 py-2.5"
                                        title="{{ __('Clear search') }}">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <span>
                                    @if (trim($receiveItemSearch) !== '')
                                        {{ __('Partial receive: only matching variants shown will be received.') }}
                                    @else
                                        {{ __('Enter arrived qty for the variants received now; leave others at 0.') }}
                                    @endif
                                </span>
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="fillRemainingForMatching"
                                        wire:loading.attr="disabled"
                                        wire:target="fillRemainingForMatching,clearReceiveQuantities,receive"
                                        class="rounded-lg bg-indigo-100 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 transition-colors duration-200 hover:bg-indigo-200 disabled:cursor-wait disabled:opacity-60 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/30">
                                        <span wire:loading wire:target="fillRemainingForMatching"
                                            class="{{ $spinner }}"></span>
                                        {{ __('Fill remaining') }}
                                    </button>

                                    <button type="button" wire:click="clearReceiveQuantities"
                                        wire:loading.attr="disabled"
                                        wire:target="fillRemainingForMatching,clearReceiveQuantities,receive"
                                        class="rounded-lg bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-700 transition-colors duration-200 hover:bg-rose-200 disabled:cursor-wait disabled:opacity-60 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/30">
                                        <span wire:loading wire:target="clearReceiveQuantities"
                                            class="{{ $spinner }}"></span>
                                        {{ __('Reset to 0') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @forelse ($receiveItems as $item)
                                @php
                                    [$vTitle, $vSub] = $names($item->variant);
                                    $left = $item->quantity - $item->received_qty;
                                @endphp
                                <div wire:key="r-{{ $item->id }}"
                                    class="flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10 {{ $left <= 0 ? 'opacity-60' : '' }}">
                                    {!! $thumb($item->variant, 'h-12 w-12', true) !!}
                                    <div class="min-w-0 flex-1 basis-40">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $vTitle }}</p>
                                        <p class="truncate text-xs text-slate-400">{{ $vSub ?: '—' }}</p>
                                        <p class="mt-1 text-[11px] tabular-nums text-slate-400">
                                            {{ __('Ordered') }} {{ $item->quantity }} · {{ __('Received') }}
                                            {{ $item->received_qty }}
                                            @if ($left > 0)
                                                · <span
                                                    class="font-semibold text-amber-600 dark:text-amber-300">{{ $left }}
                                                    {{ __('left') }}</span>
                                            @else
                                                · <span class="font-semibold text-emerald-600 dark:text-emerald-400"><i
                                                        class="bi bi-check2"></i> {{ __('Complete') }}</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="w-28">
                                        <input type="number" min="0" max="{{ $left }}"
                                            wire:model="receiveQty.{{ $item->id }}"
                                            class="{{ $input }} text-center font-semibold tabular-nums"
                                            @disabled($left <= 0)>
                                        @error("receiveQty.{$item->id}")
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @empty
                                <div
                                    class="rounded-2xl bg-slate-50 px-4 py-8 text-center text-xs text-slate-400 dark:bg-white/[0.03]">
                                    {{ __('No matching items in this purchase.') }}
                                </div>
                            @endforelse
                        </div>
                    @else
                        <div
                            class="flex items-center justify-between rounded-2xl bg-rose-50 px-4 py-3 dark:bg-rose-500/10">
                            <span
                                class="text-sm font-medium text-rose-600 dark:text-rose-300">{{ __('Amount due') }}</span>
                            <b class="text-lg tabular-nums text-rose-600 dark:text-rose-300">
                                {{ $money($this->current->total - $this->current->paid_amount) }}
                                {{ $this->current->currency }}
                            </b>
                        </div>

                        <div>
                            <label class="{{ $label }}">{{ __('Payment method') }} <span
                                    class="text-rose-500">*</span></label>
                            <x-searchable-select wire:model="payment.payment_method_id" :options="$this->paymentMethods"
                                :placeholder="__('Select method')" />
                            @error('payment.payment_method_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach (['amount' => [__('Amount'), 'number'], 'currency' => [__('Currency'), 'text'], 'exchange_rate' => [__('Exchange rate (only for another currency)'), 'number'], 'reference_no' => [__('Reference no.'), 'text'], 'paid_at' => [__('Payment date'), 'date']] as $field => [$text, $type])
                                <div class="{{ $field === 'exchange_rate' ? 'sm:col-span-2' : '' }}">
                                    <label class="{{ $label }}">{{ $text }}</label>
                                    <input type="{{ $type }}" step="any"
                                        wire:model="payment.{{ $field }}"
                                        class="{{ $input }} dark:[color-scheme:dark]">
                                    @error("payment.$field")
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal" wire:loading.attr="disabled"
                        wire:target="closeModal,receive,pay"
                        class="{{ $soft }} px-4 py-2">{{ __('Close') }}</button>
                    @if ($modal !== 'view')
                        @php $action = ['receive' => 'receive', 'pay' => 'pay'][$modal]; @endphp
                        <button type="button" wire:key="submit-{{ $action }}"
                            wire:click="{{ $action }}" wire:loading.attr="disabled"
                            wire:target="{{ $action }}" class="{{ $primary }}">
                            <i class="bi bi-check2-circle" wire:loading.remove
                                wire:target="{{ $action }}"></i>
                            <span wire:loading wire:target="{{ $action }}"
                                class="{{ $spinner }}"></span>
                            <span wire:loading.remove wire:target="{{ $action }}">
                                {{ ['receive' => __('Receive'), 'pay' => __('Add payment')][$modal] }}</span>
                            <span wire:loading wire:target="{{ $action }}">{{ __('Processing…') }}</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Confirmation Dialog --}}
    <div x-show="box" x-cloak x-transition.opacity @keydown.escape.window="box = null"
        class="fixed inset-0 z-[55] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div role="alertdialog" aria-modal="true"
            class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full text-xl"
                :class="box?.method === 'order' ?
                    'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' :
                    'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300'">
                <i class="bi" :class="box?.method === 'order' ? 'bi-send' : 'bi-exclamation-triangle'"></i>
            </span>
            <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white" x-text="box?.title"></h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                x-text="box && {
                    order: @js(__('An ordered purchase can no longer be edited.')),
                    cancel: @js(__('A cancelled purchase cannot be received or paid.')),
                    delete: @js(__('This cannot be undone.')),
                }[box.method]">
            </p>
            <div class="mt-5 flex gap-2">
                <button type="button" @click="box = null"
                    class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Close') }}</button>
                <button type="button" @click="runConfirmed()" x-text="box?.button"
                    class="flex-1 rounded-xl py-2.5 text-sm font-semibold text-white"
                    :class="box?.method === 'order' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-rose-600 hover:bg-rose-700'"></button>
            </div>
        </div>
    </div>

    {{-- Full Image Preview (Lightbox) --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl ring-1 ring-white/20">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </figure>
    </div>

</div>
