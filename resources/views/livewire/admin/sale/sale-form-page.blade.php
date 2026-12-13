@php
    $code = strtoupper($currency ?: 'USD');
    $total = $quote['total'] ?? 0;
    $count = collect($items)->sum(fn($i) => (int) $i['quantity']);
    $money = fn($v, $c = 'USD') => ($c === 'USD' ? $symbol : '') .
        number_format((float) $v, 2) .
        ($c === 'USD' ? '' : ' ' . $c);
    $hex = fn($c) => preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $c) ? '#' . ltrim($c, '#') : null;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-3 text-sm font-semibold text-white
                shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50';
    $soft = 'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200
             disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $pill = fn($active) => 'shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition ' .
        ($active
            ? 'bg-indigo-600 text-white shadow-md shadow-indigo-500/30'
            : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:ring-indigo-300 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10');
@endphp

<div class="space-y-4 pb-20 lg:pb-0">

    {{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sales.index') }}" wire:navigate aria-label="{{ __('Back to sales') }}"
                class="flex h-10 w-10 items-center justify-center {{ $card }} text-slate-500 hover:text-indigo-600"><i
                    class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="text-lg font-bold text-slate-900 dark:text-white">
                    {{ $saleId ? __('Edit held sale') : __('New sale') }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $myShift ? $myShift->register?->name_en ?? '—' : __('No open cash shift') }}
                </p>
            </div>
        </div>

        <ol class="flex items-center gap-2 text-xs font-semibold">
            @foreach (['shop' => __('Products'), 'pay' => __('Payment')] as $key => $text)
                <li
                    class="flex items-center gap-2 rounded-full px-3 py-1.5 {{ $step === $key ? 'bg-indigo-600 text-white' : 'bg-slate-200/70 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                    <span>{{ $loop->iteration }}</span> {{ $text }}
                </li>
            @endforeach
        </ol>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_24rem]">

        {{-- LEFT --}}
        <div class="min-w-0 space-y-4">
            @if ($step === 'pay')
                <div class="{{ $card }} space-y-5 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <button type="button" wire:click="backToShop" class="{{ $soft }}"><i
                                class="bi bi-arrow-left"></i> {{ __('Back to products') }}</button>
                        <div class="text-right">
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Amount due') }}</p>
                            <p class="text-4xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $money($total, $code) }}</p>
                        </div>
                    </div>
                    @include('livewire.admin.sale.partials.payment')
                </div>
            @elseif ($catalog['product'])
                @php $product = $catalog['product']; @endphp
                <div class="{{ $card }} space-y-5 p-5">
                    <div class="flex items-start gap-4">
                        @if ($product->image)
                            <img src="{{ $product->image }}" alt=""
                                class="h-24 w-24 shrink-0 rounded-2xl object-cover sm:h-32 sm:w-32">
                        @else
                            <span
                                class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-3xl text-slate-300 dark:bg-white/5 sm:h-32 sm:w-32"><i
                                    class="bi bi-image"></i></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                                {{ collect([$product->category?->name_en, $product->brand?->name_en])->filter()->join(' · ') }}
                            </p>
                            <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ $product->name_en }}</h2>
                            <p class="text-sm text-slate-400">{{ $product->name_kh }}</p>
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Tap a variant to add it to the cart.') }}</p>
                        </div>
                        <button type="button" wire:click="backToProducts" class="{{ $soft }}"><i
                                class="bi bi-x-lg"></i><span
                                class="hidden sm:inline">{{ __('Back') }}</span></button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($product->variants as $v)
                            @php $inCart = collect($items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0; @endphp
                            <button type="button" wire:key="variant-{{ $v->id }}"
                                wire:click="addItem('{{ $v->id }}')"
                                class="relative overflow-hidden rounded-2xl text-left ring-1 transition hover:shadow-lg {{ $inCart ? 'ring-2 ring-indigo-500' : 'ring-slate-200 dark:ring-white/10' }}">
                                @if ($v->image)
                                    <img src="{{ $v->image }}" alt="" loading="lazy"
                                        class="aspect-square w-full object-cover">
                                @else
                                    <span
                                        class="flex aspect-square w-full items-center justify-center bg-slate-100 text-3xl text-slate-300 dark:bg-white/5"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                @if ($inCart)
                                    <span
                                        class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-indigo-600 px-2 text-xs font-bold text-white">{{ $inCart }}</span>
                                @endif
                                <span class="block space-y-1 p-3">
                                    <span
                                        class="flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-white">
                                        @if ($hex($v->color?->code))
                                            <span class="h-3.5 w-3.5 shrink-0 rounded-full ring-1 ring-black/10"
                                                style="background-color: {{ $hex($v->color->code) }}"></span>
                                        @endif
                                        <span
                                            class="truncate">{{ collect([$v->color?->name_en, $v->size?->name_en])->filter()->join(' / ') ?:$v->name_en }}</span>
                                    </span>
                                    <span
                                        class="block truncate font-mono text-[11px] text-slate-400">{{ $v->sku }}</span>
                                    <span
                                        class="block font-bold tabular-nums text-indigo-600 dark:text-indigo-300">{{ $money($v->price) }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="relative">
                    <i
                        class="bi bi-upc-scan pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="productSearch" wire:keydown.enter="scan"
                        autofocus placeholder="{{ __('Search product, or scan a barcode…') }}"
                        class="{{ $input }} !bg-white py-3.5 pl-11 dark:!bg-slate-900">
                </div>

                @if ($catalog['categories']->isNotEmpty())
                    <div class="flex gap-2 overflow-x-auto p-0.5">
                        <button type="button" wire:click="selectCategory"
                            class="{{ $pill(!$categoryId) }}">{{ __('All') }}</button>
                        @foreach ($catalog['categories'] as $cat)
                            <button type="button" wire:key="cat-{{ $cat->id }}"
                                wire:click="selectCategory('{{ $cat->id }}')"
                                class="{{ $pill($categoryId == $cat->id) }}">{{ $cat->name_en }}</button>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @forelse ($catalog['products'] as $p)
                        <button type="button" wire:key="product-{{ $p->id }}"
                            wire:click="selectProduct('{{ $p->id }}')"
                            class="group {{ $card }} overflow-hidden text-left transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-indigo-300 dark:hover:ring-indigo-500/60">
                            <span class="block aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-white/5">
                                @if ($p->image)
                                    <img src="{{ $p->image }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <span
                                        class="flex h-full w-full items-center justify-center text-3xl text-slate-300 dark:text-slate-600"><i
                                            class="bi bi-image"></i></span>
                                @endif
                            </span>
                            <span class="block p-3">
                                <span
                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $p->name_en }}</span>
                                <span class="block truncate text-xs text-slate-400">{{ $p->name_kh }}&nbsp;</span>
                                <span class="mt-2 flex items-center justify-between">
                                    <b
                                        class="tabular-nums text-indigo-600 dark:text-indigo-300">{{ $money($p->variants->min('price')) }}</b>
                                    <span
                                        class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 dark:bg-white/10 dark:text-slate-400">
                                        {{ $p->variants->count() > 1 ? __(':n options', ['n' => $p->variants->count()]) : __('Add') }}
                                    </span>
                                </span>
                            </span>
                        </button>
                    @empty
                        <div
                            class="{{ $card }} col-span-full py-16 text-center text-sm text-slate-500 dark:text-slate-400">
                            <i class="bi bi-search text-2xl"></i>
                            <p class="mt-2">{{ __('No product found.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($catalog['hasMore'])
                    <div class="text-center"><button type="button" wire:click="loadMore"
                            class="{{ $soft }}">{{ __('Load more') }}</button></div>
                @endif
            @endif
        </div>

        {{-- RIGHT: order --}}
        <aside id="cart"
            class="{{ $card }} flex flex-col overflow-hidden lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)]">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-white/10">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                    {{ __('Order') }}
                    <span
                        class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $count }}</span>
                </h2>
                @if ($items && $step === 'shop')
                    <button type="button" wire:click="clearCart" wire:confirm="{{ __('Remove all items?') }}"
                        class="text-xs font-semibold text-slate-400 hover:text-rose-500">{{ __('Clear') }}</button>
                @endif
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto">
                {{-- Customer --}}
                <div class="border-b border-slate-100 p-3 dark:border-white/10">
                    @if ($selectedCustomer)
                        <div class="flex items-center gap-2 text-sm">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                                    class="bi bi-person"></i></span>
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate font-semibold text-slate-800 dark:text-slate-100">{{ $selectedCustomer->name_en }}</span>
                                <span class="block text-xs text-slate-400">{{ $selectedCustomer->phone }}</span>
                            </span>
                            <button type="button" wire:click="clearCustomer" aria-label="{{ __('Remove') }}"
                                class="p-2 text-slate-400 hover:text-rose-500"><i class="bi bi-x-lg"></i></button>
                        </div>
                    @else
                        <input type="search" wire:model.live.debounce.300ms="customerSearch"
                            placeholder="{{ __('Add customer (name, phone, code)') }}" class="{{ $input }}">
                        @foreach ($customerResults as $c)
                            <button type="button" wire:key="customer-{{ $c->id }}"
                                wire:click="selectCustomer('{{ $c->id }}')"
                                class="block w-full rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-indigo-50 dark:text-slate-200 dark:hover:bg-white/10">{{ $c->name_en }}
                                · {{ $c->phone }}</button>
                        @endforeach
                    @endif
                </div>

                {{-- Lines --}}
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($items as $k => $item)
                        <div wire:key="line-{{ $item['variant_id'] }}" x-data="{ disc: @js($item['discount_type'] !== '') }" class="p-3">
                            <div class="flex gap-3">
                                @if ($images[$item['variant_id']] ?? null)
                                    <img src="{{ $images[$item['variant_id']] }}" alt=""
                                        class="h-14 w-14 shrink-0 rounded-xl object-cover">
                                @else
                                    <span
                                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/5"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between gap-2">
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $item['product'] }}</p>
                                        <b
                                            class="shrink-0 text-sm tabular-nums text-slate-900 dark:text-white">{{ $money($quote['lines'][$item['variant_id']]['line_total'] ?? $item['price'] * (int) $item['quantity'], $code) }}</b>
                                    </div>
                                    <p class="truncate text-xs text-slate-400">{{ $item['variant'] }} ·
                                        {{ $money($item['price'], $code) }}</p>

                                    @if ($step === 'shop')
                                        <div class="mt-1.5 flex items-center gap-1">
                                            <div
                                                class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-white/10">
                                                <button type="button"
                                                    wire:click="changeQty({{ $k }}, -1)"
                                                    aria-label="{{ __('Less') }}"
                                                    class="h-7 w-7 text-slate-600 dark:text-slate-300">−</button>
                                                <input type="number" min="1"
                                                    wire:model.live.debounce.400ms="items.{{ $k }}.quantity"
                                                    value="{{ $item['quantity'] }}"
                                                    aria-label="{{ __('Quantity') }}"
                                                    class="h-7 w-10 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 [appearance:textfield] dark:text-white">
                                                <button type="button" wire:click="changeQty({{ $k }}, 1)"
                                                    aria-label="{{ __('More') }}"
                                                    class="h-7 w-7 text-slate-600 dark:text-slate-300">+</button>
                                            </div>
                                            <button type="button" @click="disc = !disc"
                                                aria-label="{{ __('Item discount') }}"
                                                class="ml-auto px-2 text-slate-400 hover:text-indigo-500"><i
                                                    class="bi bi-tag"></i></button>
                                            <button type="button" wire:click="removeItem({{ $k }})"
                                                aria-label="{{ __('Remove') }}"
                                                class="px-2 text-slate-400 hover:text-rose-500"><i
                                                    class="bi bi-trash"></i></button>
                                        </div>
                                    @else
                                        <p class="mt-1 text-xs font-semibold text-slate-500">× {{ $item['quantity'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            @if ($step === 'shop')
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
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-12 text-center text-sm text-slate-400">
                            <i class="bi bi-bag text-3xl"></i>
                            <p class="mt-2">{{ __('The cart is empty.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($step === 'shop')
                    <div x-data="{ open: @js($coupon_code !== '' || $discount['type'] !== '' || $note !== '') }" class="border-t border-slate-100 p-3 dark:border-white/10">
                        <button type="button" @click="open = !open"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                            <i class="bi bi-ticket-perforated"></i> {{ __('Coupon, discount, note') }}
                        </button>
                        <div x-show="open" x-cloak class="mt-3 grid grid-cols-2 gap-2">
                            <input type="text" maxlength="30" wire:model.live.debounce.500ms="coupon_code"
                                placeholder="{{ __('Coupon code') }}" class="{{ $input }} col-span-2">
                            <select wire:model.live="discount.type" aria-label="{{ __('Order discount') }}"
                                class="{{ $input }}">
                                <option value="">{{ __('No order discount') }}</option>
                                <option value="percent">%</option>
                                <option value="fixed">{{ __('Fixed') }}</option>
                            </select>
                            <input type="number" min="0" step="0.01"
                                wire:model.live.debounce.400ms="discount.value" placeholder="{{ __('Value') }}"
                                class="{{ $input }}">
                            <input type="text" maxlength="3" wire:model.live.debounce.500ms="currency"
                                aria-label="{{ __('Currency') }}" class="{{ $input }} uppercase">
                            <input type="number" step="any" wire:model.live.debounce.500ms="exchange_rate"
                                aria-label="{{ __('Exchange rate') }}" class="{{ $input }}">
                            <textarea wire:model="note" rows="2" placeholder="{{ __('Note') }}"
                                class="{{ $input }} col-span-2"></textarea>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Totals --}}
            <div
                class="space-y-3 border-t border-dashed border-slate-200 bg-slate-50/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                @if ($quoteError)
                    <p
                        class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ $quoteError }}</p>
                @endif
                @if ($step === 'shop' && $errors->any())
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

                @if ($step === 'pay')
                    <button type="button" wire:click="complete" wire:loading.attr="disabled"
                        @disabled(!$quote || !$payments) class="{{ $primary }} w-full">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="complete"></i>
                        {{ __('Complete sale') }}
                    </button>
                @elseif ($saleId)
                    <button type="button" wire:click="hold" wire:loading.attr="disabled"
                        @disabled(!$quote) class="{{ $primary }} w-full">
                        <i class="bi bi-check-lg"></i> {{ __('Save changes') }}
                    </button>
                @else
                    <div class="flex gap-2">
                        <button type="button" wire:click="hold" wire:loading.attr="disabled"
                            @disabled(!$quote) class="{{ $soft }}">
                            <i class="bi bi-pause-circle"></i> {{ __('Hold') }}
                        </button>
                        <button type="button" wire:click="goToPayment" wire:loading.attr="disabled"
                            @disabled(!$quote) class="{{ $primary }} flex-1">
                            {{ __('Charge') }} {{ $money($total, $code) }} <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    {{-- Mobile: jump to the cart --}}
    @if ($items)
        <a href="#cart" class="{{ $primary }} fixed inset-x-4 bottom-4 z-40 justify-between lg:hidden">
            <span><i class="bi bi-bag"></i> {{ __('View order') }} ({{ $count }})</span>
            <span class="tabular-nums">{{ $money($total, $code) }}</span>
        </a>
    @endif

    @include('livewire.admin.sale.partials.toast')
</div>
