{{-- RIGHT: Receipt-style Order Panel --}}
        <aside id="cart"
            class="{{ $card }} flex scroll-mt-4 flex-col overflow-hidden lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 dark:border-white/10">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-white">
                    <i class="bi bi-bag-check text-indigo-500"></i> {{ __('Order') }}
                    @if ($count)
                        <span
                            class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-bold text-white">{{ $count }}</span>
                    @endif
                </h2>
                @if ($items && $step === 'shop')
                    <button type="button" wire:click="askClear"
                        class="text-xs font-semibold text-slate-400 transition hover:text-rose-500">
                        {{ __('Clear') }}
                    </button>
                @endif
            </div>


            @php $fixedLabel = $code === 'USD' ? $symbol : $code; @endphp

            <div class="min-h-0 flex-1 overflow-y-auto">
                <div class="space-y-2 p-3">
                    @if ($selectedCustomer)
                        <div
                            class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.04] dark:ring-white/10">
                            <div class="flex items-center gap-3 text-sm">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $selectedCustomer->is_default ? 'bg-amber-500' : 'bg-indigo-600' }} text-xs font-bold text-white">
                                    {{ mb_strtoupper(mb_substr($selectedCustomer->name_en ?: '?', 0, 1)) }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1.5">
                                        <span
                                            class="truncate font-semibold text-slate-900 dark:text-white">{{ $selectedCustomer->name_en }}</span>
                                        @if ($selectedCustomer->is_default)
                                            <span
                                                class="shrink-0 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                {{ __('Default') }}
                                            </span>
                                        @endif
                                    </span>
                                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ collect([$selectedCustomer->group?->name_en, $selectedCustomer->phone])->filter()->join(' · ') ?:__('Walk-in') }}
                                    </span>
                                </span>
                                @if ($step === 'shop')
                                    <button type="button" wire:click="clearCustomer"
                                        title="{{ __('Change customer') }}"
                                        class="rounded-lg px-2 py-1 text-xs font-semibold text-indigo-600 transition hover:bg-white dark:text-indigo-400 dark:hover:bg-white/10">
                                        {{ __('Change') }}
                                    </button>
                                @endif
                            </div>

                            @if ($customerDiscount)
                                <p
                                    class="mt-2 flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold {{ $cdApplied ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                                    <i class="bi {{ $cdApplied ? 'bi-check-circle-fill' : 'bi-info-circle' }}"></i>
                                    {{ $off($customerDiscount['type'], $customerDiscount['value']) }}
                                    {{ $cdApplied
                                        ? ($customerDiscount['source'] === 'group'
                                            ? __('off · :name group', ['name' => $customerDiscount['name']])
                                            : __('off · customer discount'))
                                        : __('applied when subtotal > 0') }}
                                </p>
                            @endif
                        </div>
                    @endif

                    @if ($step === 'shop' && (!$selectedCustomer || $selectedCustomer->is_default))
                        <div class="relative">
                            <i
                                class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" wire:model.live.debounce.250ms="customerSearch"
                                placeholder="{{ __('Search customer by name or phone…') }}"
                                class="{{ $input }} pl-10">
                        </div>

                        @if ($customerResults->isNotEmpty())
                            <div
                                class="max-h-48 divide-y divide-slate-100 overflow-y-auto rounded-xl bg-white ring-1 ring-slate-200 dark:divide-white/5 dark:bg-slate-900 dark:ring-white/10">
                                @foreach ($customerResults as $c)
                                    @php
                                        $g = $c->group;
                                        $cd =
                                            $c->discount_type && (float) $c->discount_value > 0
                                                ? [$c->discount_type, $c->discount_value]
                                                : ($g &&
                                                $g->is_active &&
                                                $g->discount_type &&
                                                (float) $g->discount_value > 0
                                                    ? [$g->discount_type, $g->discount_value]
                                                    : null);
                                    @endphp
                                    <button type="button" wire:key="customer-{{ $c->id }}"
                                        wire:click="selectCustomer('{{ $c->id }}')"
                                        class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm transition hover:bg-indigo-50 dark:hover:bg-white/10">
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-center gap-1.5">
                                                <span
                                                    class="truncate font-medium text-slate-800 dark:text-slate-100">{{ $c->name_en }}</span>
                                                @if ($c->is_default)
                                                    <span
                                                        class="rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">{{ __('Default') }}</span>
                                                @endif
                                            </span>
                                            <span class="block truncate text-xs text-slate-400">
                                                {{ collect([$c->phone, $g?->name_en])->filter()->join(' · ') }}
                                            </span>
                                        </span>
                                        @if ($cd)
                                            <span
                                                class="shrink-0 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                −{{ $off($cd[0], $cd[1]) }}
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @elseif (trim($customerSearch) !== '')
                            <p class="px-1 text-center text-xs text-slate-400">{{ __('No active customer found.') }}
                            </p>
                        @endif

                        @if (!$selectedCustomer && $defaultCustomer)
                            <button type="button" wire:click="selectDefaultCustomer"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-amber-50 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300">
                                <i class="bi bi-star-fill text-[10px]"></i> {{ __('Use default:') }}
                                {{ $defaultCustomer->name_en }}
                            </button>
                        @endif
                    @elseif (!$selectedCustomer)
                        <p class="px-1 text-xs text-slate-400">{{ __('Walk-in customer') }}</p>
                    @endif
                </div>

                {{-- Cart Items --}}
                <div
                    class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10">
                    @forelse ($items as $k => $item)
                        @php $hasItemDiscount = (float) ($item['discount_value'] ?: 0) > 0; @endphp
                        <div wire:key="line-{{ $item['variant_id'] }}" x-data="{ disc: @js($hasItemDiscount) }" class="p-3">
                            <div class="flex gap-3">
                                @if ($images[$item['variant_id']] ?? null)
                                    <img src="{{ $images[$item['variant_id']] }}" alt=""
                                        class="h-12 w-12 shrink-0 rounded-xl object-cover">
                                @else
                                    <span
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/5"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between gap-2">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $item['product'] }}</p>
                                        <b class="shrink-0 text-sm tabular-nums text-slate-900 dark:text-white">
                                            {{ $money($quote['lines'][$item['variant_id']]['line_total'] ?? $item['price'] * (int) $item['quantity'], $code) }}
                                        </b>
                                    </div>
                                    <p class="truncate text-xs text-slate-400">{{ $item['variant'] }} ·
                                        {{ $money($item['price'], $code) }}</p>

                                    @if ($step === 'shop')
                                        <div class="mt-1.5 flex items-center gap-1">
                                            <div
                                                class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-white/10">
                                                <button type="button"
                                                    wire:click="changeQty({{ $k }}, -1)"
                                                    class="h-7 w-7 rounded-l-lg text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">−</button>
                                                <input type="number" min="1"
                                                    wire:model.live.debounce.400ms="items.{{ $k }}.quantity"
                                                    class="h-7 w-10 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 [appearance:textfield] dark:text-white">
                                                <button type="button"
                                                    wire:click="changeQty({{ $k }}, 1)"
                                                    class="h-7 w-7 rounded-r-lg text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">+</button>
                                            </div>
                                            <button type="button" @click="disc = !disc"
                                                title="{{ __('Item discount') }}"
                                                class="ml-auto rounded-lg px-2 py-1.5 text-xs {{ $hasItemDiscount ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' : 'text-slate-400 hover:bg-slate-100 hover:text-indigo-500 dark:hover:bg-white/10' }}">
                                                <i class="bi bi-tag"></i>
                                            </button>
                                            <button type="button" wire:click="removeItem({{ $k }})"
                                                class="rounded-lg px-2 py-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-500/10">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    @else
                                        <p class="mt-1 text-xs font-semibold text-slate-500">×
                                            {{ $item['quantity'] }}</p>
                                    @endif
                                </div>
                            </div>

                            @include('livewire.admin.sale.partials.combo-choices')
{{-- Item discount: [ % | $ ] + value (percent by default, empty value = no discount) --}}
                            @if ($step === 'shop')
                                <div x-show="disc" x-cloak class="mt-2 flex items-center gap-2">
                                    <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-0.5 dark:bg-white/10">
                                        @foreach (['percent' => '%', 'fixed' => $fixedLabel] as $t => $label)
                                            <button type="button"
                                                wire:key="idt-{{ $item['variant_id'] }}-{{ $t }}"
                                                wire:click="$set('items.{{ $k }}.discount_type', '{{ $t }}')"
                                                title="{{ $t === 'percent' ? __('Percent (%)') : __('Fixed ($)') }}"
                                                class="min-w-9 rounded-[10px] px-2.5 py-1.5 text-xs font-bold transition {{ $item['discount_type'] === $t ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <input type="number" min="0" step="0.01"
                                        @if ($item['discount_type'] === 'percent') max="100" @endif
                                        wire:model.live.debounce.400ms="items.{{ $k }}.discount_value"
                                        placeholder="0.00"
                                        class="{{ $input }} min-w-0 flex-1 py-1.5 text-xs">
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-12 text-center">
                            <span
                                class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400 dark:bg-white/10"><i
                                    class="bi bi-bag"></i></span>
                            <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ __('The order is empty') }}</p>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ __('Tap a product or scan a barcode to add it.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($step === 'shop')
                    @php $hasOrderDiscount = (float) ($discount['value'] ?: 0) > 0; @endphp
                    <div x-data="{ open: @js($coupon_code !== '' || $hasOrderDiscount || $note !== '') }" class="border-t border-slate-100 p-3 dark:border-white/10">
                        <button type="button" @click="open = !open"
                            class="flex w-full items-center justify-between text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                            <span><i
                                    class="bi bi-ticket-perforated mr-1"></i>{{ __('Discounts, Coupon & Note') }}</span>
                            <i class="bi bi-chevron-down transition" :class="open && 'rotate-180'"></i>
                        </button>
                        <div x-show="open" x-cloak class="mt-3 space-y-2.5">
                            <div class="relative">
                                <i
                                    class="bi bi-ticket-detailed pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" maxlength="30" wire:model.live.debounce.500ms="coupon_code"
                                    placeholder="{{ __('Coupon code') }}"
                                    class="{{ $input }} pl-9 uppercase">
                            </div>
 
                            <div>
                                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                    {{ __('Order discount') }}</p>
                                <div class="flex items-center gap-2">
                                    <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-0.5 dark:bg-white/10">
                                        @foreach (['percent' => '%', 'fixed' => $fixedLabel] as $t => $label)
                                            <button type="button" wire:key="odt-{{ $t }}"
                                                wire:click="$set('discount.type', '{{ $t }}')"
                                                title="{{ $t === 'percent' ? __('Percent (%)') : __('Fixed ($)') }}"
                                                class="min-w-9 rounded-[10px] px-3 py-2 text-xs font-bold transition {{ $discount['type'] === $t ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <input type="number" min="0" step="0.01"
                                        @if ($discount['type'] === 'percent') max="100" @endif
                                        wire:model.live.debounce.400ms="discount.value"
                                        placeholder="{{ __('Value') }}"
                                        class="{{ $input }} min-w-0 flex-1">
                                </div>
                            </div>

                            <textarea wire:model="note" rows="2" placeholder="{{ __('Order note (optional)') }}"
                                class="{{ $input }} resize-none"></textarea>
                        </div>
                    </div>
                @endif
            </div>

            <div
                class="space-y-3 border-t-2 border-dashed border-slate-200 bg-slate-50/80 p-4 dark:border-white/15 dark:bg-white/[0.03]">
                @if ($quoteError)
                    <p
                        class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ __($quoteError) }}</p>
                @endif

                <dl class="space-y-1.5 text-sm text-slate-500 dark:text-slate-400">
                    <div class="flex justify-between">
                        <dt>{{ __('Subtotal') }}</dt>
                        <dd class="tabular-nums">{{ $money($quote['subtotal'] ?? 0, $code) }}</dd>
                    </div>
                    @if (!empty($quote['applied_discounts']))
                        @foreach ($quote['applied_discounts'] as $ad)
                            <div
                                class="flex justify-between gap-3 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                <dt class="truncate">{{ $ad['name'] ?: $sourceName($ad['source'] ?? null) }}</dt>
                                <dd class="shrink-0 tabular-nums">−{{ $money($ad['amount'], $code) }}</dd>
                            </div>
                        @endforeach
                    @elseif ($quote && $quote['discount'] > 0)
                        <div class="flex justify-between gap-3 font-medium text-emerald-600 dark:text-emerald-400">
                            <dt class="truncate">{{ $discountFor($quote) }}</dt>
                            <dd class="shrink-0 tabular-nums">−{{ $money($quote['discount'], $code) }}</dd>
                        </div>
                    @endif
                    @include('livewire.admin.sale.partials.tax-row')
<div class="flex items-baseline justify-between pt-1 text-slate-900 dark:text-white">
                        <dt class="font-semibold">{{ __('Total') }}</dt>
                        <dd class="text-3xl font-bold tabular-nums tracking-tight">{{ $money($total, $code) }}</dd>
                    </div>
                    @if ($step === 'pay')
                        <div class="flex justify-between border-t border-slate-200 pt-2 dark:border-white/10">
                            <dt>{{ __('Paying now') }}</dt>
                            <dd class="font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ $money($paid, $code) }}</dd>
                        </div>
                        @if ($remaining > 0)
                            <div class="flex justify-between font-semibold text-amber-600 dark:text-amber-400">
                                <dt>{{ __('Remaining Due') }}</dt>
                                <dd class="tabular-nums">{{ $money($remaining, $code) }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="hidden lg:block">
@if ($step === 'shop' && ! $saleId)
                        <button type="button" wire:click="saveQuotation" @disabled(!$canSubmit) class="{{ $soft }} mb-2 w-full">
                            <i class="bi bi-file-earmark-text"></i> {{ __('Save as quotation') }}
                        </button>
                    @endif
                    @if ($step === 'pay')
                        <button type="button" wire:click="complete" wire:loading.attr="disabled"
                            wire:target="complete" @disabled(!$canSubmit)
                            class="{{ $primary }} w-full !py-3.5 text-base">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="complete"></i>
                            <i class="bi bi-check2-circle" wire:loading.remove wire:target="complete"></i>
                            {{ $payMode === 'due'
                                ? __('Complete as Due (:amt)', ['amt' => $money($total, $code)])
                                : ($remaining > 0
                                    ? __('Pay :paid (Due :due)', ['paid' => $money($paid, $code), 'due' => $money($remaining, $code)])
                                    : __('Complete sale')) }}
                        </button>
                    @else
                        <div class="flex gap-2">
                            <button type="button" wire:click="hold" wire:loading.attr="disabled"
                                @disabled(!$canSubmit) class="{{ $soft }}">
                                <i class="bi bi-pause-circle"></i> {{ $saleId ? __('Save hold') : __('Hold') }}
                            </button>
                            <button type="button" wire:click="goToPayment" wire:loading.attr="disabled"
                                @disabled(!$canSubmit) class="{{ $primary }} flex-1">
                                {{ __('Charge') }} {{ $money($total, $code) }} <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    @endif
                    @if ($blocker && $items)
                        <p class="mt-2 text-center text-xs font-medium text-amber-600 dark:text-amber-400">
                            <i class="bi bi-info-circle"></i> {{ __($blocker) }}
                        </p>
                    @endif
                </div>
            </div>
        </aside>
