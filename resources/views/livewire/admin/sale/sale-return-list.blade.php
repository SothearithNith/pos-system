@php
    $money = fn($v) => \App\Support\Money::format($v, 'USD', $symbol);
    $line = 'border-slate-100 dark:border-white/10';
    $split = 'divide-y divide-slate-100 dark:divide-white/5';
@endphp

<div class="space-y-5">
    <x-busy target="askReturn,save,__dispatch" />
    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Type an invoice number to return items.') }}</p>

    @if ($this->scopedClientId)
        <div class="relative max-w-xl">
            <i class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="search" wire:model.live.debounce.500ms="invoice" autofocus
                placeholder="{{ __('Type the invoice number') }}" class="pf-input pl-10 pr-10">
            <span wire:loading wire:target="invoice"
                class="absolute right-4 top-3 h-3.5 w-3.5 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent"></span>
        </div>
        @if (!$sale && $invoice !== '')
            <p class="text-sm text-amber-600 dark:text-amber-400">{{ __('No completed sale has this invoice number.') }}
            </p>
        @endif
    @endif

    @if ($sale)
        <div wire:key="return-{{ $sale->id }}"
            class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:pt-12" x-data="{
                count: 0,
                value: 0,
                preview: null,
                sum() {
                    const rows = [...this.$root.querySelectorAll('[data-price]')];
                    this.count = rows.reduce((n, i) => n + Number(i.value || 0), 0);
                    this.value = rows.reduce((n, i) => n + Number(i.value || 0) * Number(i.dataset.price), 0);
                },
                add(input, by) {
                    input.value = Math.max(0, Math.min(Number(input.max), Number(input.value || 0) + by));
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }"
            x-on:input="sum()" x-on:keydown.escape.window="preview ? preview = null : $wire.set('invoice', '')">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm dark:bg-black/70"
                wire:click="$set('invoice', '')"></div>

            <div role="dialog" aria-modal="true" aria-label="{{ __('Return items') }}"
                class="relative flex max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10 sm:max-h-[calc(100dvh-6rem)]">
                <header class="flex items-center gap-3 border-b {{ $line }} px-5 py-4">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xl text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                            class="bi bi-arrow-counterclockwise"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Return items') }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            <span class="font-mono">{{ $sale->invoice_no }}</span> ·
                            {{ db_translation($sale->customer, 'name') ?: __('Walk-in') }}
                        </p>
                    </div>
                    <button type="button" wire:click="$set('invoice', '')" class="pf-icon-btn"
                        aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                </header>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    <div class="flex items-center justify-between px-5 pt-3">
                        <p class="text-xs font-semibold text-slate-500">{{ __('Choose items') }}</p>
                        <button type="button" class="text-xs font-bold text-indigo-600 dark:text-indigo-400"
                            x-on:click="$root.querySelectorAll('[data-price]').forEach(i => add(i, Number(i.max)))">{{ __('Return all') }}</button>
                    </div>
                    <ul class="space-y-2 px-5 py-3">
                        @foreach ($sale->items as $item)
                            @php $left = max($item->quantity - ($done[$item->id] ?? 0), 0); @endphp
                            <li wire:key="ri-{{ $item->id }}-{{ $left }}" x-data="{ n: 0 }"
                                x-on:input="n = Number($event.target.value)"
                                class="flex flex-wrap items-center gap-3 rounded-xl p-3 ring-1 transition {{ $left ? '' : 'opacity-50' }}"
                                :class="n > 0 ? 'ring-2 ring-indigo-500 bg-indigo-50/60 dark:bg-indigo-500/10' :
                                    'ring-slate-200 dark:ring-white/10'">
                                @if ($images[$item->variant_id] ?? null)
                                    <button type="button" x-on:click="preview = @js($images[$item->variant_id])"
                                        aria-label="{{ __('View photo') }}" class="shrink-0">
                                        <img src="{{ $images[$item->variant_id] }}" alt=""
                                            class="h-14 w-14 rounded-lg object-cover">
                                    </button>
                                @else
                                    <span
                                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-white/10"><i
                                            class="bi bi-box-seam"></i></span>
                                @endif
                                <div class="min-w-[9rem] flex-1">
                                    <p class="line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ db_translation($item, 'product_name') }}</p>
                                    @php
                                        $color = $item->variant?->color;
                                        $size = $item->variant?->size;
                                    @endphp
                                    <div class="my-1 flex flex-wrap items-center gap-1.5 text-xs">
                                        @if ($color)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                                @if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $color->code))
                                                    <span class="h-2.5 w-2.5 rounded-full ring-1 ring-black/20"
                                                        style="background-color: #{{ ltrim($color->code, '#') }}"></span>
                                                @endif
                                                {{ db_translation($color, 'name') }}
                                            </span>
                                        @endif
                                        @if ($size)
                                            <span
                                                class="rounded-md bg-indigo-50 px-2 py-0.5 font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('Size') }}
                                                {{ db_translation($size, 'name') }}</span>
                                        @endif
                                        <span class="font-mono text-slate-500">SKU: {{ $item->sku }}</span>
                                    </div>
                                    @foreach ($item->combo_choices ?? [] as $part)
                                        <p class="text-xs text-slate-600 dark:text-slate-300">• {{ $part['label'] }} ×
                                            {{ $part['quantity'] }}</p>
                                    @endforeach
                                    <p class="text-xs text-slate-500">{{ $money($item->unit_price) }}</p>
                                    <p
                                        class="text-xs font-semibold {{ $left ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">
                                        {{ $left ? __('Can return :n of :total', ['n' => $left, 'total' => $item->quantity]) : __('All returned') }}
                                    </p>
                                </div>
                                <div
                                    class="ml-auto flex shrink-0 items-center rounded-xl bg-slate-100 p-1 dark:bg-white/5">
                                    <button type="button" class="pf-icon-btn" aria-label="{{ __('Less') }}"
                                        x-on:click="add($refs.qty, -1)"><i class="bi bi-dash-lg"></i></button>
                                    <input x-ref="qty"
                                        data-price="{{ $item->line_total / max($item->quantity, 1) }}" type="number"
                                        min="0" max="{{ $left }}" @disabled(!$left)
                                        inputmode="numeric" wire:model="qty.{{ $item->id }}" placeholder="0"
                                        class="w-10 border-0 bg-transparent p-0 text-center text-base font-bold text-slate-900 [appearance:textfield] focus:ring-0 dark:text-white">
                                    <button type="button" class="pf-icon-btn" aria-label="{{ __('More') }}"
                                        x-on:click="add($refs.qty, 1)"><i class="bi bi-plus-lg"></i></button>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="space-y-2 px-5 pb-4">
                        <p class="text-xs font-semibold text-slate-500">{{ __('Reason') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ([__('Wrong size'), __('Damaged item'), __('Changed mind')] as $choice)
                                <button type="button" x-on:click="$wire.reason = @js($choice)"
                                    :class="$wire.reason === @js($choice) ? 'bg-indigo-600 text-white' :
                                        'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'"
                                    class="rounded-full px-3.5 py-1.5 text-xs font-semibold">{{ $choice }}</button>
                            @endforeach
                        </div>
                        <input type="text" wire:model="reason" maxlength="255"
                            placeholder="{{ __('Or type a reason') }}" class="pf-input">
                        @error('reason')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        @error('qty.*')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <footer
                    class="flex flex-wrap items-center justify-between gap-3 border-t {{ $line }} bg-slate-50 px-5 py-4 dark:bg-white/[0.03]">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Item value') }} (<span x-text="count">0</span>)</p>
                        <p class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ $symbol }}<span x-text="value.toFixed(2)">0.00</span></p>
                        <p class="text-[11px] text-slate-400">
                            {{ __('Order discount and tax are applied when saved.') }}</p>
                    </div>
                    <div class="ml-auto flex gap-2">
                        <button type="button" wire:click="$set('invoice', '')"
                            class="pf-btn-soft">{{ __('Cancel') }}</button>
                        <button type="button" wire:click="askReturn" wire:loading.attr="disabled"
                            x-bind:disabled="count < 1"
                            class="pf-btn disabled:cursor-not-allowed disabled:opacity-40"><i
                                class="bi bi-arrow-counterclockwise"></i> {{ __('Return items') }}</button>
                    </div>
                </footer>
            </div>

            <div x-show="preview" x-cloak x-on:click="preview = null"
                class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4">
                <img :src="preview" alt=""
                    class="max-h-[80vh] max-w-full rounded-2xl bg-white object-contain">
            </div>
        </div>
    @endif

    {{-- Return history --}}
    <div
        class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex items-center gap-2 border-b {{ $line }} px-4 py-3.5 sm:px-5">
            <i class="bi bi-clock-history text-indigo-600 dark:text-indigo-400"></i>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Return history') }}</h3>
        </div>

        <ul wire:loading.class="pointer-events-none opacity-60" wire:target="gotoPage,nextPage,previousPage"
            class="{{ $split }} transition-opacity">
            @forelse ($returns as $r)
                <li wire:key="r-{{ $r->id }}"
                    class="flex flex-col gap-3 px-4 py-3.5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:px-5 dark:hover:bg-white/5">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <div class="flex w-24 shrink-0 -space-x-3">
                            @foreach (array_slice(array_keys($r->items ?? []), 0, 3) as $id)
                                @if ($photo = $images[$oldItems[$id]->variant_id ?? ''] ?? null)
                                    <img src="{{ $photo }}" alt="" loading="lazy"
                                        class="h-11 w-11 rounded-xl bg-white object-cover ring-2 ring-white dark:ring-slate-900">
                                @else
                                    <span
                                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-400 ring-2 ring-white dark:bg-slate-800 dark:ring-slate-900"><i
                                            class="bi bi-box-seam"></i></span>
                                @endif
                            @endforeach
                        </div>

                        <div class="min-w-0">
                            <a href="{{ route('admin.sales.show', $r->sale_id) }}" wire:navigate
                                class="font-mono text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ $r->sale?->invoice_no }}</a>
                            <div
                                class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                @if ($r->reason)
                                    <span
                                        class="rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">{{ $r->reason }}</span>
                                @endif
                                <span>{{ $r->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 text-right tabular-nums">
                        <b class="text-base text-slate-900 dark:text-white">{{ $money($r->amount) }}</b>
                        <p class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ __('Refunded') }}
                            {{ $money($r->refund) }}</p>
                    </div>
                </li>
            @empty
                <li class="p-12 text-center text-sm text-slate-500">
                    <i class="bi bi-arrow-counterclockwise mb-2 block text-3xl text-slate-300 dark:text-slate-600"></i>
                    {{ __('No returns yet.') }}
                </li>
            @endforelse
        </ul>

        @if ($returns->hasPages())
            <div class="border-t {{ $line }} bg-slate-50/60 px-4 py-3 dark:bg-white/5">
                <x-pill-pagination :paginator="$returns" />
            </div>
        @endif
    </div>
</div>
