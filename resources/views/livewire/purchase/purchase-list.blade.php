@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $tones = [
        'draft' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'ordered' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'partial' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        'received' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'unpaid' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        'cancelled' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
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
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold capitalize ';
    $money = fn($v) => number_format((float) $v, 2);
    $canWrite = (bool) $this->clientId;

    // Variant thumbnail (image, or initials when there is none). $zoom = click to open the lightbox.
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
            ' transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">' .
            $img .
            '<span class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i class="bi bi-arrows-fullscreen text-xs"></i></span></button>';
    };

    // Two-line name for a variant: product on top, variant + SKU below.
    $names = fn($v) => [
        $v?->product?->name_en ?? ($v?->name_en ?? '—'),
        trim(
            ($v?->product && $v?->name_en ? $v->name_en : '') .
                ($v?->sku ?? ($v?->code ?? $v?->barcode) ? ' · ' . ($v->sku ?? ($v->code ?? $v->barcode)) : ''),
            ' ·',
        ),
    ];
@endphp

<div class="space-y-5" x-data="{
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
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Order, receive and pay your purchases.') }}</p>
        @if ($canWrite)
            <button type="button" wire:click="create" class="{{ $primary }}">
                <i class="bi bi-plus-lg"></i> {{ __('New purchase') }}
            </button>
        @endif
    </div>

    @php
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

        // one action list shared by the table and the mobile cards: [method, icon, text, confirm, hover colour]
        $actions = function ($p) use ($canWrite) {
            $list = [['view', 'bi-eye', __('View'), null, 'hover:text-indigo-600']];
            if (!$canWrite) {
                return $list;
            }
            if ($p->status === 'draft') {
                $list[] = ['edit', 'bi-pencil-square', __('Edit'), null, 'hover:text-indigo-600'];
                $list[] = [
                    'order',
                    'bi-send',
                    __('Order'),
                    __('Mark this purchase as ordered?'),
                    'hover:text-indigo-600',
                ];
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
        $percent = fn($part, $whole) => (float) $whole > 0
            ? min(100, round(((float) $part / (float) $whole) * 100))
            : 0;

        // overlapping thumbnails of the first items of a purchase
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

    {{-- Summary tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as [$text, $value, $icon, $tone])
            <div
                class="flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <div class="min-w-0">
                    <p class="truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $value }}</p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- List card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-3 dark:border-white/10">
            @foreach (['', 'draft', 'ordered', 'partial', 'received', 'cancelled'] as $s)
                <button type="button" wire:key="tab-{{ $s ?: 'all' }}"
                    wire:click="$set('status', '{{ $s }}')"
                    class="flex shrink-0 items-center gap-2 border-b-2 px-3 pb-3 pt-1 text-sm font-semibold transition {{ $status === $s ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                    {{ $s ? __(ucfirst($s)) : __('All') }}
                    <span
                        class="rounded-full bg-slate-100 px-2 text-[11px] dark:bg-white/10">{{ $s ? $counts[$s] ?? 0 : $counts->sum() }}</span>
                </button>
            @endforeach
        </div>

        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search purchase no, invoice no or supplier…') }}">
            </div>
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="from" max="{{ $to }}"
                    aria-label="{{ __('From date') }}" title="{{ __('From date') }}"
                    class="{{ $input }} dark:[color-scheme:dark] lg:w-40">
                <span class="text-slate-400">–</span>
                <input type="date" wire:model.live="to" min="{{ $from }}" aria-label="{{ __('To date') }}"
                    title="{{ __('To date') }}" class="{{ $input }} dark:[color-scheme:dark] lg:w-40">
                @if ($from !== now()->toDateString() || $to !== now()->toDateString())
                    <button type="button" wire:click="today" class="{{ $soft }}">{{ __('Today') }}</button>
                @endif
                @if ($from || $to)
                    <button type="button" wire:click="clearDates" title="{{ __('Show all dates') }}"
                        aria-label="{{ __('Show all dates') }}" class="{{ $soft }}"><i
                            class="bi bi-x-lg"></i></button>
                @endif
            </div>
            <select wire:model.live="paymentStatus" aria-label="{{ __('Payment') }}"
                class="{{ $input }} lg:w-44">
                <option value="">{{ __('All payments') }}</option>
                @foreach (['unpaid', 'partial', 'paid'] as $s)
                    <option value="{{ $s }}">{{ __(ucfirst($s)) }}</option>
                @endforeach
            </select>
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,paymentStatus,from,to,today,clearDates,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($purchases->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-bag"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No purchases found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead
                        class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('Purchase') }}</th>
                            <th class="px-3 py-3">{{ __('Supplier') }}</th>
                            <th class="px-3 py-3">{{ __('Items') }}</th>
                            <th class="px-3 py-3">{{ __('Receiving') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-3 py-3">{{ __('Payment') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($purchases as $p)
                            <tr wire:key="purchase-{{ $p->id }}"
                                class="text-slate-700 transition hover:bg-indigo-50/40 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                <td class="px-5 py-4">
                                    <button type="button" wire:click="view({{ $p->id }})"
                                        class="font-mono font-semibold text-slate-900 hover:text-indigo-600 dark:text-white">{{ $p->purchase_no }}</button>
                                    <p class="text-xs text-slate-400">{{ $p->created_at?->format('d M Y') }}</p>
                                    @unless ($canWrite)
                                        <p class="mt-0.5 text-xs font-medium text-indigo-500"><i class="bi bi-building"></i>
                                            {{ $clientNames[$p->client_id] ?? '—' }}</p>
                                    @endunless
                                </td>
                                <td class="px-3 py-4">
                                    <p class="font-semibold">{{ $p->supplier?->name_en ?? '—' }}</p>
                                    <p class="text-xs text-slate-400"><i class="bi bi-geo-alt"></i>
                                        {{ $p->location?->name_en ?? '—' }}</p>
                                </td>
                                <td class="px-3 py-4">
                                    {!! $stack($p) !!}
                                    <p class="mt-1.5 text-[11px] text-slate-400">{{ $p->items_count }}
                                        {{ __('items') }}</p>
                                </td>
                                <td class="px-3 py-4">
                                    <span class="{{ $badge . ($tones[$p->status] ?? '') }}"><span
                                            class="h-1.5 w-1.5 rounded-full {{ $dots[$p->status] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->status)) }}</span>
                                    <div
                                        class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                        <div class="h-full rounded-full bg-indigo-500"
                                            style="width: {{ $percent($p->received_total, $p->ordered_qty) }}%"></div>
                                    </div>
                                    <p class="mt-1 text-[11px] tabular-nums text-slate-400">
                                        {{ (int) $p->received_total }} / {{ (int) $p->ordered_qty }}</p>
                                </td>
                                <td class="px-3 py-4 text-right tabular-nums">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $money($p->total) }} <span
                                            class="text-xs font-medium text-slate-400">{{ $p->currency }}</span></p>
                                </td>
                                <td class="px-3 py-4">
                                    <span class="{{ $badge . ($tones[$p->payment_status ?? 'unpaid'] ?? '') }}"><span
                                            class="h-1.5 w-1.5 rounded-full {{ $dots[$p->payment_status ?? 'unpaid'] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->payment_status ?? 'unpaid')) }}</span>
                                    <div
                                        class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                                        <div class="h-full rounded-full bg-emerald-500"
                                            style="width: {{ $percent($p->paid_amount, $p->total) }}%"></div>
                                    </div>
                                    <p class="mt-1 text-[11px] tabular-nums text-slate-400">{{ __('Due') }}
                                        {{ $money($p->total - $p->paid_amount) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-0.5">
                                        @foreach ($actions($p) as [$method, $icon, $text, $confirm, $hover])
                                            <button type="button"
                                                wire:key="a-{{ $p->id }}-{{ $method }}"
                                                @if ($confirm) x-on:click="confirmAction(@js($method), {{ $p->id }}, @js($confirm), @js($text))"
                                                @else wire:click="{{ $method }}({{ $p->id }})" @endif
                                                title="{{ $text }}" aria-label="{{ $text }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 dark:hover:bg-white/10 {{ $hover }}"><i
                                                    class="bi {{ $icon }}"></i></button>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($purchases as $p)
                    <div wire:key="purchase-m-{{ $p->id }}"
                        class="space-y-3 p-4 text-slate-700 dark:text-slate-200">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                    {{ $p->supplier?->name_en ?? '—' }}</p>
                                <p class="text-xs text-slate-400">{{ $p->purchase_no }} ·
                                    {{ $p->created_at?->format('d M Y') }}@unless ($canWrite)
                                    · {{ $clientNames[$p->client_id] ?? '—' }}
                                @endunless
                            </p>
                        </div>
                        <p class="shrink-0 font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ $money($p->total) }} {{ $p->currency }}</p>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        {!! $stack($p, 'h-10 w-10') !!}
                        <span class="text-xs text-slate-400">{{ $p->items_count }} {{ __('items') }} ·
                            {{ (int) $p->received_total }} / {{ (int) $p->ordered_qty }}
                            {{ __('received') }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="{{ $badge . ($tones[$p->status] ?? '') }}"><span
                                class="h-1.5 w-1.5 rounded-full {{ $dots[$p->status] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->status)) }}</span>
                        <span class="{{ $badge . ($tones[$p->payment_status ?? 'unpaid'] ?? '') }}"><span
                                class="h-1.5 w-1.5 rounded-full {{ $dots[$p->payment_status ?? 'unpaid'] ?? 'bg-slate-400' }}"></span>{{ __(ucfirst($p->payment_status ?? 'unpaid')) }}</span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach ($actions($p) as [$method, $icon, $text, $confirm, $hover])
                            <button type="button" wire:key="m-{{ $p->id }}-{{ $method }}"
                                @if ($confirm) x-on:click="confirmAction(@js($method), {{ $p->id }}, @js($confirm), @js($text))"
                                    @else wire:click="{{ $method }}({{ $p->id }})" @endif
                                class="{{ $soft }} flex-1"><i class="bi {{ $icon }}"></i>
                                {{ $text }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Footer --}}
        <div
            class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
            <p class="text-xs text-slate-500">
                {{ __('Showing :from–:to of :total', ['from' => $purchases->firstItem(), 'to' => $purchases->lastItem(), 'total' => $purchases->total()]) }}
            </p>
            <div class="flex items-center gap-3">
                @if ($purchases->hasPages())
                    <div>{{ $purchases->links() }}</div>
                @endif
                <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                    class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                    @foreach ([10, 25, 50] as $size)
                        <option value="{{ $size }}">{{ $size }} / {{ __('page') }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif
</div>

{{-- One modal shell for form / view / receive / pay --}}
@if ($modal)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
        wire:key="modal-{{ $modal }}">
        <div role="dialog" aria-modal="true"
            class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl {{ $modal === 'pay' ? 'max-w-lg' : 'max-w-4xl' }}">

            {{-- Header --}}
            <div
                class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                    <i
                        class="bi {{ ['form' => 'bi-bag-plus', 'view' => 'bi-receipt', 'receive' => 'bi-box-arrow-in-down', 'pay' => 'bi-cash-coin'][$modal] }}"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                        @if ($modal === 'form')
                            {{ $purchaseId ? __('Edit purchase') : __('New purchase') }}
                        @else
                            {{ ['view' => __('Purchase'), 'receive' => __('Receive stock'), 'pay' => __('Pay supplier')][$modal] }}
                            · <span class="font-mono">{{ $this->current->purchase_no }}</span>
                        @endif
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        @if ($modal === 'form')
                            {{ __('Pick the supplier, location and products you are buying.') }}
                        @elseif ($modal === 'receive')
                            {{ __('Enter the quantity that arrived for each product.') }}
                        @elseif ($modal === 'pay')
                            {{ __('Record a payment to the supplier.') }}
                        @else
                            {{ $this->current->supplier?->name_en }} · {{ $this->current->location?->name_en }}
                        @endif
                    </p>
                </div>
                <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                        class="bi bi-x-lg"></i></button>
            </div>

            <div
                class="relative min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-6 text-sm text-slate-700 dark:text-slate-200">

                @if ($modal === 'form')
                    {{-- Details --}}
                    <section class="space-y-4">
                        <h3 class="{{ $section }}"><i class="bi bi-info-circle"></i> {{ __('Details') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $label }}">{{ __('Supplier') }} <span
                                        class="text-rose-500">*</span></label>
                                <select wire:model="supplier_id" class="{{ $input }}">
                                    <option value="">{{ __('Select supplier') }}</option>
                                    @foreach ($this->suppliers as $s)
                                        <option value="{{ $s->id }}">{{ $s->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">{{ __('Stock location') }} <span
                                        class="text-rose-500">*</span></label>
                                <select wire:model="location_id" class="{{ $input }}">
                                    <option value="">{{ __('Select location') }}</option>
                                    @foreach ($this->locations as $l)
                                        <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('location_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">{{ __('Supplier invoice no.') }}</label>
                                <input type="text" wire:model="supplier_invoice_no"
                                    class="{{ $input }}">
                                @error('supplier_invoice_no')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="{{ $label }}">{{ __('Currency') }}</label>
                                    <input type="text" maxlength="3" wire:model.blur="currency"
                                        class="{{ $input }} uppercase">
                                    @error('currency')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="{{ $label }}">{{ __('Exchange rate') }}</label>
                                    <input type="number" step="any" min="0"
                                        wire:model.blur="exchange_rate" class="{{ $input }}">
                                    @error('exchange_rate')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Products --}}
                    <section class="space-y-4">
                        <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}
                            <span
                                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] dark:bg-white/10">{{ count($items) }}</span>
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>

                        {{-- Searchable variant select: stays open so several can be picked --}}
                        <div wire:key="variant-picker" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape="open = false">
                            <button type="button"
                                @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                :aria-expanded="open"
                                class="{{ $input }} flex items-center justify-between text-left">
                                <span class="flex items-center gap-2 text-slate-400"><i
                                        class="bi bi-plus-circle"></i>
                                    {{ __('Add product variant…') }}</span>
                                <i class="bi bi-chevron-down text-xs transition-transform"
                                    :class="open && 'rotate-180'"></i>
                            </button>

                            <div x-show="open" x-cloak
                                class="mt-2 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                <input type="search" x-ref="search"
                                    wire:model.live.debounce.300ms="variantSearch" @keydown.enter.prevent
                                    class="{{ $input }}"
                                    placeholder="{{ __('Search name, SKU or barcode…') }}">
                                <div class="mt-2 max-h-72 space-y-0.5 overflow-y-auto">
                                    @forelse ($this->variantResults as $v)
                                        @php
                                            $added = collect($items)->firstWhere('variant_id', (string) $v->getKey());
                                            [$vTitle, $vSub] = $names($v);
                                        @endphp
                                        <button type="button" wire:key="v-{{ $v->getKey() }}"
                                            wire:click="addItem('{{ $v->getKey() }}')"
                                            class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                            {!! $thumb($v, 'h-11 w-11') !!}
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $vTitle }}</span>
                                                <span
                                                    class="block truncate text-xs text-slate-400">{{ $vSub ?: '—' }}</span>
                                            </span>
                                            @if ($added)
                                                <span
                                                    class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i
                                                        class="bi bi-check2"></i> ×
                                                    {{ $added['quantity'] }}</span>
                                            @else
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                        class="bi bi-plus-lg"></i></span>
                                            @endif
                                        </button>
                                    @empty
                                        <p class="px-3 py-6 text-center text-xs text-slate-400">
                                            {{ __('No products found') }}</p>
                                    @endforelse
                                </div>
                                <div class="mt-2 flex justify-end">
                                    <button type="button" @click="open = false"
                                        class="{{ $soft }}">{{ __('Done') }}</button>
                                </div>
                            </div>
                            @error('items')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        @if (!$items)
                            <div
                                class="flex flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-white/10">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-white/10"><i
                                        class="bi bi-box-seam"></i></span>
                                <p class="mt-2 text-xs text-slate-400">{{ __('No products added yet.') }}</p>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @foreach ($items as $i => $item)
                                <div wire:key="item-{{ $item['variant_id'] }}"
                                    class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                                    <div class="flex items-center gap-3">
                                        @if (!empty($item['image']))
                                            <button type="button" aria-label="{{ __('Preview image') }}"
                                                @click="preview = { src: @js($item['image']), name: @js($item['label']) }"
                                                class="h-14 w-14 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $item['image'] }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <span
                                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white text-xl text-slate-300 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10"><i
                                                    class="bi bi-image"></i></span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $item['label'] }}</p>
                                            <p class="text-xs tabular-nums text-slate-400">{{ __('Amount') }}
                                                <span
                                                    class="font-semibold text-slate-700 dark:text-slate-200">{{ $money((float) $item['quantity'] * (float) $item['unit_cost'] - (float) $item['discount_amount']) }}</span>
                                            </p>
                                        </div>
                                        <button type="button" wire:click="removeItem({{ $i }})"
                                            aria-label="{{ __('Remove') }}" title="{{ __('Remove') }}"
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-3">
                                        @foreach (['quantity' => __('Qty'), 'unit_cost' => __('Unit cost'), 'discount_amount' => __('Discount')] as $field => $text)
                                            <div>
                                                <label class="{{ $label }}">{{ $text }}</label>
                                                <input type="number" min="0"
                                                    step="{{ $field === 'quantity' ? 1 : 'any' }}"
                                                    wire:model.blur="items.{{ $i }}.{{ $field }}"
                                                    class="{{ $input }} tabular-nums">
                                            </div>
                                        @endforeach
                                    </div>

                                    @foreach ($errors->get("items.$i.*") as $messages)
                                        <p class="mt-2 text-xs text-rose-500">{{ $messages[0] }}</p>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Summary --}}
                    <section class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}">{{ __('Note') }}</label>
                            <textarea rows="5" wire:model="note" class="{{ $input }} resize-none"></textarea>
                        </div>
                        <div
                            class="space-y-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="{{ $label }}">{{ __('Discount') }}</label>
                                    <input type="number" min="0" step="any"
                                        wire:model.blur="discount_amount" class="{{ $input }}">
                                    @error('discount_amount')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="{{ $label }}">{{ __('Tax') }}</label>
                                    <input type="number" min="0" step="any"
                                        wire:model.blur="tax_amount" class="{{ $input }}">
                                    @error('tax_amount')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            @if ($this->totals['error'])
                                <p class="text-xs text-rose-500">{{ $this->totals['error'] }}</p>
                            @else
                                <div class="space-y-1 border-t border-slate-200 pt-3 dark:border-white/10">
                                    <p class="flex justify-between text-slate-500 dark:text-slate-400">
                                        <span>{{ __('Subtotal') }}</span><span
                                            class="tabular-nums">{{ $money($this->totals['subtotal']) }}</span>
                                    </p>
                                    <p
                                        class="flex justify-between text-base font-bold text-slate-900 dark:text-white">
                                        <span>{{ __('Total') }}</span><span
                                            class="tabular-nums">{{ $money($this->totals['total']) }}
                                            {{ strtoupper($currency) }}</span>
                                    </p>
                                </div>
                            @endif
                        </div>
                    </section>
                @elseif ($modal === 'view')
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

                    <section class="space-y-3">
                        <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>
                        <div class="space-y-2">
                            @foreach ($c->items as $item)
                                @php
                                    [$vTitle, $vSub] = $names($item->variant);
                                    $pct = $percent($item->received_qty, $item->quantity);
                                @endphp
                                <div wire:key="view-{{ $item->id }}"
                                    class="flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                                    {!! $thumb($item->variant, 'h-14 w-14', true) !!}
                                    <div class="min-w-0 flex-1 basis-40">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $vTitle }}</p>
                                        <p class="truncate text-xs text-slate-400">{{ $vSub ?: '—' }}</p>
                                        <div class="mt-2 flex items-center gap-2">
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

                    <section class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-3">
                            @if ($c->payments->isNotEmpty())
                                <h3 class="{{ $section }}"><i class="bi bi-cash-coin"></i>
                                    {{ __('Payments') }} <span
                                        class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span></h3>
                                @foreach ($c->payments as $pay)
                                    <p
                                        class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/[0.03]">
                                        <span class="min-w-0 truncate text-xs">
                                            {{ \Illuminate\Support\Carbon::parse($pay->paid_at)->format('d M Y') }}
                                            · {{ $pay->paymentMethod?->name_en }}
                                            {{ $pay->reference_no }}</span>
                                        <span
                                            class="shrink-0 font-semibold tabular-nums">{{ $money($pay->amount) }}
                                            {{ $pay->currency }}</span>
                                    </p>
                                @endforeach
                            @endif
                            @if ($c->note)
                                <p
                                    class="rounded-xl bg-amber-50/60 px-3 py-2 text-xs text-slate-600 dark:bg-amber-500/5 dark:text-slate-300">
                                    <i class="bi bi-sticky text-amber-500"></i> {{ $c->note }}
                                </p>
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
                    <div class="space-y-2">
                        @foreach ($this->current->items as $item)
                            @php
                                [$vTitle, $vSub] = $names($item->variant);
                                $left = $item->quantity - $item->received_qty;
                            @endphp
                            <div wire:key="r-{{ $item->id }}"
                                class="flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10 {{ $left <= 0 ? 'opacity-60' : '' }}">
                                {!! $thumb($item->variant, 'h-14 w-14', true) !!}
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
                        @endforeach
                    </div>
                @else
                    <div
                        class="flex items-center justify-between rounded-2xl bg-rose-50 px-4 py-3 dark:bg-rose-500/10">
                        <span class="text-sm text-rose-600 dark:text-rose-300">{{ __('Amount due') }}</span>
                        <b class="text-lg tabular-nums text-rose-600 dark:text-rose-300">
                            {{ $money($this->current->total - $this->current->paid_amount) }}
                            {{ $this->current->currency }}</b>
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Payment method') }} <span
                                class="text-rose-500">*</span></label>
                        <select wire:model="payment.payment_method_id" class="{{ $input }}">
                            <option value="">{{ __('Select method') }}</option>
                            @foreach ($this->paymentMethods as $m)
                                <option value="{{ $m->id }}">{{ $m->name_en }}</option>
                            @endforeach
                        </select>
                        @error('payment.payment_method_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
    'amount' => [__('Amount'), 'number'],
    'currency' => [__('Currency'), 'text'],
    'exchange_rate' => [__('Exchange rate (only for another currency)'), 'number'],
    'reference_no' => [__('Reference no.'), 'text'],
    'paid_at' => [__('Payment date'), 'date'],
] as $field => [$text, $type])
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

            {{-- Footer --}}
            <div
                class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                <button type="button" wire:click="closeModal"
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                @if ($modal !== 'view')
                    @php $action = ['form' => 'save', 'receive' => 'receive', 'pay' => 'pay'][$modal]; @endphp
                    <button type="button" wire:key="submit-{{ $action }}"
                        wire:click="{{ $action }}" wire:loading.attr="disabled"
                        class="{{ $primary }}">
                        {{ ['form' => __('Save draft'), 'receive' => __('Receive'), 'pay' => __('Add payment')][$modal] }}
                    </button>
                @endif
            </div>
        </div>
    </div>
@endif

{{-- Confirmation (same design as the supplier delete popup) --}}
<div x-show="box" x-cloak x-transition.opacity @keydown.escape.window="box = null"
    class="fixed inset-0 z-[55] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div role="alertdialog" aria-modal="true"
        class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full text-xl"
            :class="box?.method === 'order' ? 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' :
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

{{-- Full image preview (lightbox) --}}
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

{{-- Toast --}}
<div x-show="toast" x-cloak x-transition
    class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
    <i class="bi"
        :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
            'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
    <span x-text="toast?.message"></span>
</div>
</div>
