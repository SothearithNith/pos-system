@php
    $code = strtoupper($currency ?: 'USD');
    $total = (float) ($quote['total'] ?? 0);
    $paid = (float) ($summary['paid'] ?? 0);
    $change = (float) ($summary['change'] ?? max(round($paid - $total, 2), 0));
    $remaining = max(round($total - $paid, 2), 0);
    $count = collect($items)->sum(fn($i) => (int) $i['quantity']);
    $money = fn($v, $c = 'USD') => ($c === 'USD' ? $symbol : '') .
        number_format((float) $v, 2) .
        ($c === 'USD' ? '' : ' ' . $c);
    $hex = fn($c) => preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $c) ? '#' . ltrim($c, '#') : null;
    // "10%" or "$5.00"
    $off = fn($type, $value) => $type === 'percent'
        ? rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%'
        : $money($value, $code);
    $sourceName = fn($src) => match ($src) {
        'group' => __('Group discount'),
        'customer' => __('Customer discount'),
        'promotion' => trim($coupon_code) !== '' ? __('Coupon') : __('Auto discount'),
        'manual' => __('Order discount'),
        default => __('Discount'),
    };
    $discountFor = function (?array $q) use ($sourceName): string {
        if (!$q) {
            return __('Discount');
        }

        $label = $q['discount_name'] ?: $sourceName($q['source'] ?? null);

        $scope = match ($q['discount_scope'] ?? null) {
            'product' => __('Product'),
            'category' => __('Category'),
            default => null,
        };

        if ($scope && !empty($q['discount_target'])) {
            return "{$label} ({$scope}: {$q['discount_target']})";
        }

        if ($scope) {
            return "{$label} ({$scope})";
        }

        return $label;
    };

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition
                hover:bg-indigo-500 active:scale-[.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500
                disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none dark:disabled:bg-white/10 dark:disabled:text-slate-500';
    $soft = 'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200
             disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $pill = fn($active) => 'shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium transition ' .
        ($active
            ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
            : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:ring-slate-400 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10');

    // Customer discount from the customers / customer_groups tables
    $cdApplied = $customerDiscount && ($quote['source'] ?? null) === $customerDiscount['source'];
@endphp

<div class="space-y-5 pb-24 lg:pb-0">

    {{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sales') }}" wire:navigate aria-label="{{ __('Back to sales') }}"
                class="flex h-10 w-10 items-center justify-center {{ $card }} text-slate-500 transition hover:text-indigo-600"><i
                    class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="text-lg font-bold leading-tight text-slate-900 dark:text-white">
                    {{ $saleId ? __('Edit held sale') : __('New sale') }}</h1>
                <p
                    class="mt-0.5 inline-flex items-center gap-1.5 text-xs font-medium {{ $myShift ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $myShift ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $myShift ? $myShift->register?->name_en ?? __('Shift open') : __('No open cash shift') }}
                </p>
            </div>
        </div>

        <ol class="flex items-center gap-2 text-sm font-medium" aria-label="{{ __('Progress') }}">
            @foreach (['shop' => __('Products'), 'pay' => __('Payment')] as $key => $text)
                @php $done = $key === 'shop' && $step === 'pay'; @endphp
                <li class="flex items-center gap-2 {{ $step === $key ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}"
                    @if ($step === $key) aria-current="step" @endif>
                    <span
                        class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $step === $key ? 'bg-indigo-600 text-white' : ($done ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500 dark:bg-white/10') }}">
                        @if ($done)
                            <i class="bi bi-check-lg"></i>
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </span>{{ $text }}
                </li>
                @unless ($loop->last)
                    <li aria-hidden="true" class="h-px w-6 bg-slate-300 dark:bg-white/20"></li>
                @endunless
            @endforeach
        </ol>
    </div>

    @unless ($myShift)
        <div
            class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
            <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
            <p><b>{{ __('Open a cash shift before selling.') }}</b>
                {{ __('Totals and the Charge button stay off until your shift is open.') }}</p>
        </div>
    @endunless

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]">

        {{-- LEFT --}}
        <div class="min-w-0 space-y-4">
            @if ($step === 'pay')
                {{-- Amount due & Change return --}}
                <div class="relative overflow-hidden rounded-3xl bg-slate-900 p-6 text-white sm:p-8">
                    <div
                        class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-indigo-500/25 blur-3xl">
                    </div>
                    <div class="relative flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-300">{{ __('Amount due') }}</p>
                            <p class="mt-1 text-5xl font-bold tabular-nums tracking-tight sm:text-6xl">
                                {{ $money($total, $code) }}</p>
                            @if ($quote && $quote['discount'] > 0)
                                <p
                                    class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-xs font-semibold text-emerald-300">
                                    <i class="bi bi-tag-fill"></i>
                                    {{ $discountFor($quote) }} · {{ __('saved') }}
                                    {{ $money($quote['discount'], $code) }}
                                </p>
                            @endif
                        </div>
                        <button type="button" wire:click="backToShop"
                            class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                            <i class="bi bi-arrow-left"></i> {{ __('Edit order') }}
                        </button>
                    </div>

                    {{-- Live Received / Change / Remaining bar --}}
                    <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/10 pt-5 sm:grid-cols-3">
                        <div class="rounded-2xl bg-white/5 px-4 py-3">
                            <p class="text-xs text-slate-400">{{ __('Received') }}</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-white">{{ $money($paid, $code) }}</p>
                        </div>
                        @if ($change > 0)
                            <div class="rounded-2xl bg-emerald-500/20 px-4 py-3 ring-1 ring-emerald-400/30">
                                <p class="text-xs font-medium text-emerald-300">{{ __('Change to return') }}</p>
                                <p class="mt-0.5 text-xl font-bold tabular-nums text-emerald-300">
                                    {{ $money($change, $code) }}</p>
                            </div>
                        @else
                            <div class="rounded-2xl bg-white/5 px-4 py-3">
                                <p class="text-xs text-slate-400">{{ __('Remaining') }}</p>
                                <p
                                    class="mt-0.5 text-xl font-bold tabular-nums {{ $remaining > 0 ? 'text-amber-300' : 'text-emerald-300' }}">
                                    {{ $money($remaining, $code) }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="{{ $card }} p-5">
                    @include('livewire.admin.sale.partials.payment-rows')
                </div>
            @elseif ($catalog['product'])
                @php $product = $catalog['product']; @endphp
                <div class="{{ $card }} space-y-5 p-5">
                    <div class="flex items-start gap-4">
                        @if ($product->image)
                            <img src="{{ $product->image }}" alt=""
                                class="h-24 w-24 shrink-0 rounded-2xl object-cover sm:h-28 sm:w-28">
                        @else
                            <span
                                class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-3xl text-slate-300 dark:bg-white/5 sm:h-28 sm:w-28"><i
                                    class="bi bi-image"></i></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ collect([$product->category?->name_en, $product->brand?->name_en])->filter()->join(' · ') }}
                            </p>
                            <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ $product->name_en }}</h2>
                            <p class="text-sm text-slate-400">{{ $product->name_kh }}</p>
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Tap a variant to add it to the order.') }}</p>
                        </div>
                        <button type="button" wire:click="backToProducts" class="{{ $soft }} !px-3 !py-2">
                            <i class="bi bi-x-lg"></i><span
                                class="hidden sm:inline">{{ __('Back') }}</span></button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($product->variants as $v)
                            @php $inCart = collect($items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0; @endphp
                            <button type="button" wire:key="variant-{{ $v->id }}"
                                wire:click="addItem('{{ $v->id }}')"
                                class="relative overflow-hidden rounded-2xl bg-white text-left ring-1 transition hover:-translate-y-0.5 hover:shadow-lg dark:bg-slate-900 {{ $inCart ? 'ring-2 ring-indigo-500' : 'ring-slate-200 dark:ring-white/10' }}">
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
                                        class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-indigo-600 px-2 text-xs font-bold text-white shadow">{{ $inCart }}</span>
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
                                        class="block font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($v->price) }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="relative">
                    <i
                        class="bi bi-upc-scan pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="productSearch" wire:keydown.enter="scan"
                        autofocus placeholder="{{ __('Search a product, or scan a barcode…') }}"
                        class="{{ $input }} !bg-white py-3.5 pl-12 text-base shadow-sm dark:!bg-slate-900">
                </div>

                @if ($catalog['categories']->isNotEmpty())
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 py-0.5">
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
                        @php
                            $min = $p->variants->min('price');
                            $inCartQty = collect($items)
                                ->whereIn('variant_id', $p->variants->pluck('id'))
                                ->sum('quantity');
                        @endphp
                        <button type="button" wire:key="product-{{ $p->id }}"
                            wire:click="selectProduct('{{ $p->id }}')"
                            class="group relative overflow-hidden rounded-2xl bg-white text-left ring-1 ring-slate-200/70 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/10 hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10 dark:hover:ring-indigo-500/60">
                            <span class="relative block aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-white/5">
                                @if ($p->image)
                                    <img src="{{ $p->image }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <span
                                        class="flex h-full w-full items-center justify-center text-3xl text-slate-300 dark:text-slate-600"><i
                                            class="bi bi-image"></i></span>
                                @endif
                                <span
                                    class="absolute bottom-2 left-2 rounded-lg bg-white/90 px-2 py-1 text-sm font-bold tabular-nums text-slate-900 shadow-sm backdrop-blur dark:bg-slate-900/90 dark:text-white">{{ $money($min) }}</span>
                                @if ($inCartQty)
                                    <span
                                        class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-indigo-600 px-2 text-xs font-bold text-white shadow">{{ $inCartQty }}</span>
                                @endif
                            </span>
                            <span class="block px-3 py-2.5">
                                <span
                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $p->name_en }}</span>
                                <span class="flex items-center justify-between gap-2 text-xs text-slate-400">
                                    <span class="truncate">{{ $p->name_kh }}&nbsp;</span>
                                    <span
                                        class="shrink-0 font-medium text-slate-500 dark:text-slate-400">{{ $p->variants->count() > 1 ? __(':n options', ['n' => $p->variants->count()]) : __('Tap to add') }}</span>
                                </span>
                            </span>
                        </button>
                    @empty
                        <div
                            class="{{ $card }} col-span-full flex flex-col items-center py-16 text-center text-sm text-slate-500 dark:text-slate-400">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400 dark:bg-white/10"><i
                                    class="bi bi-search"></i></span>
                            <p class="mt-3 font-semibold text-slate-800 dark:text-slate-100">
                                {{ __('No product found') }}</p>
                            <p class="mt-1">{{ __('Check the spelling, or clear the category filter.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($catalog['hasMore'])
                    <div class="text-center"><button type="button" wire:click="loadMore"
                            class="{{ $soft }}">{{ __('Load more') }}</button></div>
                @endif
            @endif
        </div>

        {{-- RIGHT: order, laid out like a receipt --}}
        <aside id="cart"
            class="{{ $card }} flex scroll-mt-4 flex-col overflow-hidden lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)]">
            <div class="flex items-center justify-between px-4 py-3.5">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-white">
                    {{ __('Order') }}
                    @if ($count)
                        <span
                            class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-bold text-white">{{ $count }}</span>
                    @endif
                </h2>
                @if ($items && $step === 'shop')
                    <button type="button" wire:click="clearCart" wire:confirm="{{ __('Remove all items?') }}"
                        class="text-xs font-semibold text-slate-400 transition hover:text-rose-500">{{ __('Clear order') }}</button>
                @endif
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto">
                <div class="px-3 pb-3">
                    @if ($selectedCustomer)
                        <div
                            class="rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.04] dark:ring-white/10">
                            <div class="flex items-center gap-3 text-sm">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($selectedCustomer->name_en ?: '?', 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate font-semibold text-slate-900 dark:text-white">{{ $selectedCustomer->name_en }}</span>
                                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ collect([$selectedCustomer->group?->name_en, $selectedCustomer->phone])->filter()->join(' · ') }}
                                    </span>
                                </span>
                                @if ($step === 'shop')
                                    <button type="button" wire:click="clearCustomer"
                                        aria-label="{{ __('Remove customer') }}"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-rose-500 dark:hover:bg-white/10"><i
                                            class="bi bi-x-lg"></i></button>
                                @endif
                            </div>

                            @if ($customerDiscount)
                                <p
                                    class="mt-2.5 flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold {{ $cdApplied ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                                    <i class="bi {{ $cdApplied ? 'bi-check-circle-fill' : 'bi-info-circle' }}"></i>
                                    @if ($cdApplied)
                                        {{ $off($customerDiscount['type'], $customerDiscount['value']) }}
                                        {{ $customerDiscount['source'] === 'group' ? __('off · :name group', ['name' => $customerDiscount['name']]) : __('off · customer discount') }}
                                    @else
                                        {{ $off($customerDiscount['type'], $customerDiscount['value']) }}
                                        {{ __('customer discount not used: another discount is applied') }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    @elseif ($step === 'shop')
                        <div class="relative mt-2">
                            <i
                                class="bi bi-person-plus pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" wire:model.live.debounce.300ms="customerSearch"
                                placeholder="{{ __('Add customer: name, phone or code') }}"
                                class="{{ $input }} pl-10">
                        </div>
                        @if ($customerResults->isNotEmpty())
                            <div class="mt-1.5 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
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
                                        class="flex w-full items-center gap-3 px-3 py-2.5 text-left text-sm transition hover:bg-indigo-50 dark:hover:bg-white/10">
                                        <span
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500 dark:bg-white/10">{{ mb_strtoupper(mb_substr($c->name_en ?: '?', 0, 1)) }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate font-medium text-slate-800 dark:text-slate-100">{{ $c->name_en }}</span>
                                            <span
                                                class="block truncate text-xs text-slate-400">{{ collect([$g?->name_en, $c->phone])->filter()->join(' · ') }}</span>
                                        </span>
                                        @if ($cd)
                                            <span
                                                class="shrink-0 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">−{{ $off($cd[0], $cd[1]) }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <p class="px-1 text-xs text-slate-400">{{ __('Walk-in customer') }}</p>
                    @endif
                </div>

                <div
                    class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10">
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
                                                    class="h-7 w-7 rounded-l-lg text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">−</button>
                                                <input type="number" min="1"
                                                    wire:model.live.debounce.400ms="items.{{ $k }}.quantity"
                                                    aria-label="{{ __('Quantity') }}"
                                                    class="h-7 w-10 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 [appearance:textfield] dark:text-white">
                                                <button type="button"
                                                    wire:click="changeQty({{ $k }}, 1)"
                                                    aria-label="{{ __('More') }}"
                                                    class="h-7 w-7 rounded-r-lg text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">+</button>
                                            </div>
                                            <button type="button" @click="disc = !disc"
                                                aria-label="{{ __('Item discount') }}"
                                                class="ml-auto rounded-lg px-2 py-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-500 dark:hover:bg-white/10"><i
                                                    class="bi bi-tag"></i></button>
                                            <button type="button" wire:click="removeItem({{ $k }})"
                                                aria-label="{{ __('Remove') }}"
                                                class="rounded-lg px-2 py-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-500/10"><i
                                                    class="bi bi-trash"></i></button>
                                        </div>
                                    @else
                                        <p class="mt-1 text-xs font-semibold text-slate-500">×
                                            {{ $item['quantity'] }}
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
                                        placeholder="0.00" aria-label="{{ __('Discount value') }}"
                                        class="{{ $input }}">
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
                                {{ __('Tap a product or scan a barcode to add it.') }}
                            </p>
                        </div>
                    @endforelse
                </div>

                @if ($step === 'shop')
                    <div x-data="{ open: @js($coupon_code !== '' || $discount['type'] !== '' || $note !== '') }" class="border-t border-slate-100 p-3 dark:border-white/10">
                        <button type="button" @click="open = !open" :aria-expanded="open"
                            class="flex w-full items-center justify-between text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <span><i
                                    class="bi bi-ticket-perforated mr-1"></i>{{ __('Coupon, discount, note') }}</span>
                            <i class="bi bi-chevron-down transition" :class="open && 'rotate-180'"></i>
                        </button>
                        <div x-show="open" x-cloak class="mt-3 grid grid-cols-2 gap-2">
                            <input type="text" maxlength="30" wire:model.live.debounce.500ms="coupon_code"
                                placeholder="{{ __('Coupon code') }}" aria-label="{{ __('Coupon code') }}"
                                class="{{ $input }} col-span-2">
                            <select wire:model.live="discount.type" aria-label="{{ __('Order discount') }}"
                                class="{{ $input }}">
                                <option value="">{{ __('No order discount') }}</option>
                                <option value="percent">%</option>
                                <option value="fixed">{{ __('Fixed') }}</option>
                            </select>
                            <input type="number" min="0" step="0.01"
                                wire:model.live.debounce.400ms="discount.value" placeholder="{{ __('Value') }}"
                                aria-label="{{ __('Discount value') }}" class="{{ $input }}">
                            <input type="text" maxlength="3" wire:model.live.debounce.500ms="currency"
                                aria-label="{{ __('Currency') }}" class="{{ $input }} uppercase">
                            <input type="number" step="any" wire:model.live.debounce.500ms="exchange_rate"
                                aria-label="{{ __('Exchange rate') }}" class="{{ $input }}">
                            <textarea wire:model="note" rows="2" placeholder="{{ __('Note') }}" aria-label="{{ __('Note') }}"
                                class="{{ $input }} col-span-2"></textarea>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Totals --}}
            <div
                class="space-y-3 border-t-2 border-dashed border-slate-200 bg-slate-50/80 p-4 dark:border-white/15 dark:bg-white/[0.03]">
                @if ($quoteError)
                    <p
                        class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ __($quoteError) }}</p>
                @endif
                @if ($step === 'shop' && $errors->any())
                    <ul
                        class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        @foreach ($errors->all() as $error)
                            <li>{{ __($error) }}</li>
                        @endforeach
                    </ul>
                @endif

                <dl class="space-y-1.5 text-sm text-slate-500 dark:text-slate-400">
                    <div class="flex justify-between">
                        <dt>{{ __('Subtotal') }}</dt>
                        <dd class="tabular-nums">{{ $money($quote['subtotal'] ?? 0, $code) }}</dd>
                    </div>
                    @if ($quote && $quote['discount'] > 0)
                        <div class="flex justify-between gap-3 font-medium text-emerald-600 dark:text-emerald-400">
                            <dt class="min-w-0">
                                <span class="block truncate">{{ $discountFor($quote) }}</span>
                                @if ($quote['discount_type'])
                                    <span class="text-xs opacity-75">
                                        {{ $sourceName($quote['source']) }} ·
                                        {{ $off($quote['discount_type'], $quote['discount_value']) }}
                                    </span>
                                @endif
                            </dt>
                            <dd class="shrink-0 tabular-nums">−{{ $money($quote['discount'], $code) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-baseline justify-between pt-1 text-slate-900 dark:text-white">
                        <dt class="font-semibold">{{ __('Total') }}</dt>
                        <dd class="text-3xl font-bold tabular-nums tracking-tight">{{ $money($total, $code) }}</dd>
                    </div>

                    @if ($step === 'pay')
                        <div class="flex justify-between border-t border-slate-200 pt-2 dark:border-white/10">
                            <dt>{{ __('Received') }}</dt>
                            <dd class="font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ $money($paid, $code) }}</dd>
                        </div>
                        @if ($change > 0)
                            <div
                                class="flex justify-between rounded-lg bg-emerald-50 px-2.5 py-1.5 font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <dt>{{ __('Change to return') }}</dt>
                                <dd class="tabular-nums">{{ $money($change, $code) }}</dd>
                            </div>
                        @elseif ($remaining > 0)
                            <div class="flex justify-between font-medium text-amber-600 dark:text-amber-400">
                                <dt>{{ __('Remaining') }}</dt>
                                <dd class="tabular-nums">{{ $money($remaining, $code) }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                {{-- Desktop actions (mobile has the bar at the bottom) --}}
                <div class="hidden lg:block">
                    @if ($step === 'pay')
                        <button type="button" wire:click="complete" wire:loading.attr="disabled"
                            wire:target="complete" @disabled(!$canSubmit)
                            class="{{ $primary }} w-full !py-3.5 text-base">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="complete"></i>
                            <i class="bi bi-check2-circle" wire:loading.remove wire:target="complete"></i>
                            {{ __('Complete sale') }}
                        </button>
                    @elseif ($saleId)
                        <button type="button" wire:click="hold" wire:loading.attr="disabled" wire:target="hold"
                            @disabled(!$canSubmit) class="{{ $primary }} w-full">
                            <i class="bi bi-check-lg"></i> {{ __('Save changes') }}
                        </button>
                    @else
                        <div class="flex gap-2">
                            <button type="button" wire:click="hold" wire:loading.attr="disabled" wire:target="hold"
                                @disabled(!$canSubmit) class="{{ $soft }}">
                                <i class="bi bi-pause-circle"></i> {{ __('Hold') }}
                            </button>
                            <button type="button" wire:click="goToPayment" wire:loading.attr="disabled"
                                wire:target="goToPayment" @disabled(!$canSubmit)
                                class="{{ $primary }} flex-1">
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
    </div>

    {{-- Mobile action bar --}}
    @if ($items)
        <div
            class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur dark:border-white/10 dark:bg-slate-900/95 lg:hidden">
            @if ($blocker)
                <p class="mb-2 text-center text-xs font-medium text-amber-600 dark:text-amber-400">
                    {{ $blocker }}</p>
            @endif
            <div class="flex items-center gap-3">
                <a href="#cart" class="min-w-0 shrink-0">
                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $step === 'pay' && $change > 0 ? __('Change') : $count . ' ' . __('items') }}
                    </span>
                    <span
                        class="block text-lg font-bold tabular-nums {{ $step === 'pay' && $change > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white' }}">
                        {{ $money($step === 'pay' && $change > 0 ? $change : $total, $code) }}
                    </span>
                </a>
                @if ($step === 'pay')
                    <button type="button" wire:click="complete" wire:loading.attr="disabled" wire:target="complete"
                        @disabled(!$canSubmit) class="{{ $primary }} flex-1">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="complete"></i>
                        {{ __('Complete sale') }}
                    </button>
                @elseif ($saleId)
                    <button type="button" wire:click="hold" wire:loading.attr="disabled"
                        @disabled(!$canSubmit)
                        class="{{ $primary }} flex-1">{{ __('Save changes') }}</button>
                @else
                    <button type="button" wire:click="hold" wire:loading.attr="disabled"
                        @disabled(!$canSubmit) aria-label="{{ __('Hold') }}"
                        class="{{ $soft }} !px-3.5"><i class="bi bi-pause-circle"></i></button>
                    <button type="button" wire:click="goToPayment" wire:loading.attr="disabled"
                        @disabled(!$canSubmit) class="{{ $primary }} flex-1">{{ __('Charge') }} <i
                            class="bi bi-arrow-right"></i></button>
                @endif
            </div>
        </div>
    @endif

    @include('livewire.admin.sale.partials.toast')
</div>
