@php
    $total = $quote['total'] ?? 0;
    $code = strtoupper($currency ?: 'USD');
@endphp

<div class="fixed inset-0 z-50 flex items-stretch justify-center sm:p-4">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

    <div role="dialog" aria-modal="true"
        class="relative flex w-full max-w-7xl flex-col overflow-hidden bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-white/10">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                {{ $editingId ? __('Edit held sale') : __('New sale') }}</h2>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}" class="{{ $iconBtn }}"><i
                    class="bi bi-x-lg"></i></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto lg:grid lg:grid-cols-[1fr_27rem] lg:overflow-hidden">

            {{-- LEFT: product, then variant --}}
            <div class="max-h-[45vh] space-y-4 overflow-y-auto p-5 lg:max-h-none">
                @if ($catalog['product'])
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="backToProducts" class="{{ $soft }}"><i
                                class="bi bi-arrow-left"></i> {{ __('Products') }}</button>
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-900 dark:text-white">
                                {{ $catalog['product']->name_en }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ __('Choose a variant') }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($catalog['variants'] as $v)
                            @php $inCart = collect($items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0; @endphp
                            <button type="button" wire:key="variant-{{ $v->id }}"
                                wire:click="addItem('{{ $v->id }}')"
                                class="rounded-2xl p-4 text-left ring-1 transition hover:shadow-md {{ $inCart ? 'bg-indigo-50 ring-indigo-400 dark:bg-indigo-500/10' : 'ring-slate-200 hover:ring-indigo-300 dark:ring-white/10' }}">
                                <span class="flex items-start justify-between gap-2">
                                    <span
                                        class="font-semibold text-slate-900 dark:text-white">{{ $v->name_en }}</span>
                                    @if ($inCart)
                                        <span
                                            class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-bold text-white">×{{ $inCart }}</span>
                                    @endif
                                </span>
                                <span
                                    class="mt-1 block font-mono text-[11px] text-slate-400">{{ $v->sku }}</span>
                                <span
                                    class="mt-3 block text-lg font-bold tabular-nums text-indigo-600 dark:text-indigo-300">{{ $money($v->price) }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="relative">
                        <i
                            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" wire:model.live.debounce.300ms="productSearch" autofocus
                            placeholder="{{ __('Search product name or SKU…') }}" class="{{ $input }} pl-10">
                    </div>

                    <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
                        @forelse ($catalog['products'] as $p)
                            <button type="button" wire:key="product-{{ $p->id }}"
                                wire:click="selectProduct('{{ $p->id }}')"
                                class="group flex items-center gap-3 rounded-2xl p-3 text-left ring-1 ring-slate-200 transition hover:shadow-md hover:ring-indigo-300 dark:ring-white/10 dark:hover:ring-indigo-500/60">
                                <span
                                    class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white sm:flex">{{ $initials($p->name_en) }}</span>
                                <span class="min-w-0">
                                    <span
                                        class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $p->name_en }}</span>
                                    <span class="block truncate text-xs text-slate-400">{{ $p->name_kh }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        <b class="text-indigo-600 dark:text-indigo-300">{{ $money($p->min_price) }}</b>
                                        · {{ $p->variant_count }} {{ __('variants') }}
                                    </span>
                                </span>
                            </button>
                        @empty
                            <p class="col-span-full py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('No product found.') }}</p>
                        @endforelse
                    </div>
                @endif
            </div>

            {{-- RIGHT: cart --}}
            <div
                class="flex flex-col border-t border-slate-100 bg-slate-50/60 dark:border-white/10 dark:bg-white/[0.02] lg:min-h-0 lg:border-l lg:border-t-0">
                <div class="space-y-4 p-5 lg:min-h-0 lg:flex-1 lg:overflow-y-auto">

                    {{-- Customer --}}
                    <div>
                        <span class="{{ $label }}">{{ __('Customer') }}</span>
                        @if ($selectedCustomer)
                            <div
                                class="flex items-center justify-between rounded-xl bg-white px-3.5 py-2 text-sm ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                                <span class="truncate text-slate-800 dark:text-slate-100"><i
                                        class="bi bi-person-check text-indigo-500"></i>
                                    {{ $selectedCustomer->name_en }} · {{ $selectedCustomer->phone }}</span>
                                <button type="button" wire:click="clearCustomer" aria-label="{{ __('Remove') }}"
                                    class="{{ $iconBtn }}"><i class="bi bi-x-lg"></i></button>
                            </div>
                        @else
                            <input type="search" wire:model.live.debounce.300ms="customerSearch"
                                placeholder="{{ __('Walk-in (search name, phone or code)') }}"
                                class="{{ $input }}">
                            @if ($customerResults->isNotEmpty())
                                <div
                                    class="mt-1 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                    @foreach ($customerResults as $c)
                                        <button type="button" wire:key="customer-{{ $c->id }}"
                                            wire:click="selectCustomer('{{ $c->id }}')"
                                            class="block w-full px-3.5 py-2 text-left text-sm text-slate-700 hover:bg-indigo-50 dark:text-slate-200 dark:hover:bg-white/10">{{ $c->name_en }}
                                            · {{ $c->phone }}</button>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>

                    {{-- Lines --}}
                    <div class="space-y-2">
                        @forelse ($items as $k => $item)
                            <div wire:key="line-{{ $item['variant_id'] }}" x-data="{ disc: @js($item['discount_type'] !== '') }"
                                class="rounded-2xl bg-white p-3 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $item['product'] }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $item['variant'] }} · {{ $money($item['price']) }}</p>
                                    </div>
                                    <button type="button" wire:click="removeItem({{ $k }})"
                                        aria-label="{{ __('Remove') }}" class="{{ $iconBtn }}"><i
                                            class="bi bi-trash"></i></button>
                                </div>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1">
                                        <button type="button" wire:click="changeQty({{ $k }}, -1)"
                                            aria-label="{{ __('Less') }}"
                                            class="h-8 w-8 rounded-lg {{ $chip }}">−</button>
                                        <input type="number" min="1"
                                            wire:model.live.debounce.400ms="items.{{ $k }}.quantity"
                                            aria-label="{{ __('Quantity') }}"
                                            class="h-8 w-14 rounded-lg border-0 bg-slate-50 text-center text-sm font-semibold text-slate-900 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                        <button type="button" wire:click="changeQty({{ $k }}, 1)"
                                            aria-label="{{ __('More') }}"
                                            class="h-8 w-8 rounded-lg {{ $chip }}">+</button>
                                        <button type="button" @click="disc = !disc"
                                            aria-label="{{ __('Item discount') }}" title="{{ __('Item discount') }}"
                                            class="{{ $iconBtn }}"><i class="bi bi-tag"></i></button>
                                    </div>
                                    <b
                                        class="text-sm tabular-nums text-slate-900 dark:text-white">{{ $money($quote['lines'][$item['variant_id']]['line_total'] ?? $item['price'] * (int) $item['quantity']) }}</b>
                                </div>
                                <div x-show="disc" x-cloak class="mt-2 grid grid-cols-2 gap-2">
                                    <select wire:model.live="items.{{ $k }}.discount_type"
                                        aria-label="{{ __('Discount type') }}" class="{{ $input }}">
                                        <option value="">{{ __('No discount') }}</option>
                                        <option value="percent">%</option>
                                        <option value="fixed">{{ __('Fixed') }}</option>
                                    </select>
                                    <input type="number" min="0" step="0.01"
                                        wire:model.live.debounce.400ms="items.{{ $k }}.discount_value"
                                        placeholder="0.00" class="{{ $input }}">
                                </div>
                            </div>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-400 dark:border-white/10">
                                <i class="bi bi-cart3 text-2xl"></i>
                                <p class="mt-1">{{ __('Pick a product to start.') }}</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Extras --}}
                    <div x-data="{ open: @js($coupon_code !== '' || $discount['type'] !== '' || $note !== '') }">
                        <button type="button" @click="open = !open"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                            <i class="bi bi-sliders"></i> {{ __('Coupon, discount, currency, note') }}
                        </button>
                        <div x-show="open" x-cloak class="mt-3 grid grid-cols-2 gap-3">
                            <label class="{{ $label }} col-span-2">{{ __('Coupon code') }}
                                <input type="text" maxlength="30" wire:model.live.debounce.500ms="coupon_code"
                                    class="{{ $input }} mt-1">
                            </label>
                            <label class="{{ $label }}">{{ __('Order discount') }}
                                <select wire:model.live="discount.type" class="{{ $input }} mt-1">
                                    <option value="">{{ __('None') }}</option>
                                    <option value="percent">%</option>
                                    <option value="fixed">{{ __('Fixed') }}</option>
                                </select>
                            </label>
                            <label class="{{ $label }}">{{ __('Value') }}
                                <input type="number" min="0" step="0.01"
                                    wire:model.live.debounce.400ms="discount.value" class="{{ $input }} mt-1">
                            </label>
                            <label class="{{ $label }}">{{ __('Currency') }}
                                <input type="text" maxlength="3" wire:model.live.debounce.500ms="currency"
                                    class="{{ $input }} mt-1 uppercase">
                            </label>
                            <label class="{{ $label }}">{{ __('Exchange rate') }}
                                <input type="number" step="any" wire:model.live.debounce.500ms="exchange_rate"
                                    class="{{ $input }} mt-1">
                            </label>
                            <textarea wire:model="note" rows="2" placeholder="{{ __('Note') }}"
                                class="{{ $input }} col-span-2"></textarea>
                        </div>
                    </div>

                    @if (!$editingId && $quote)
                        @include('livewire.admin.sale.partials.payment-rows', [
                            'due' => $total,
                            'dueCurrency' => $code,
                            'dueRate' => (float) $exchange_rate,
                        ])
                    @endif
                </div>

                {{-- Totals --}}
                <div
                    class="space-y-3 border-t border-slate-200/70 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                    @if ($quoteError)
                        <p
                            class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                            {{ $quoteError }}</p>
                    @endif
                    @if ($errors->any())
                        <ul
                            class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <dl class="space-y-1 text-sm text-slate-500 dark:text-slate-400">
                        <div class="flex justify-between">
                            <dt>{{ __('Subtotal') }}</dt>
                            <dd class="tabular-nums">{{ $money($quote['subtotal'] ?? 0, $code) }}</dd>
                        </div>
                        @if ($quote && $quote['discount'] > 0)
                            <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                <dt>{{ __('Discount') }} ({{ __($quote['source']) }})</dt>
                                <dd class="tabular-nums">−{{ $money($quote['discount'], $code) }}</dd>
                            </div>
                        @endif
                        <div class="flex items-baseline justify-between text-slate-900 dark:text-white">
                            <dt class="font-semibold">{{ __('Total') }}</dt>
                            <dd class="text-2xl font-bold tabular-nums">{{ $money($total, $code) }}</dd>
                        </div>
                    </dl>

                    <div class="flex gap-2">
                        <button type="button" wire:click="hold" wire:loading.attr="disabled"
                            @disabled(!$quote)
                            class="{{ $editingId ? $primary : $soft }} flex-1 disabled:opacity-50">
                            <i class="bi {{ $editingId ? 'bi-check-lg' : 'bi-pause-circle' }}"></i>
                            {{ $editingId ? __('Save changes') : __('Hold') }}
                        </button>
                        @unless ($editingId)
                            <button type="button" wire:click="complete" wire:loading.attr="disabled"
                                @disabled(!$quote) class="{{ $primary }} flex-[2]">
                                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="complete"></i>
                                {{ __('Complete sale') }}
                            </button>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
