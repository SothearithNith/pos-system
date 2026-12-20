@php
    $code = strtoupper($currency ?: 'USD');
    $total = (float) ($quote['total'] ?? 0);
    $paid = $payMode === 'due' ? 0 : (float) ($summary['paid'] ?? 0);
    $change = $payMode === 'due' ? 0 : (float) ($summary['change'] ?? max(round($paid - $total, 2), 0));
    $remaining = max(round($total - $paid, 2), 0);
    $paidPct = $total > 0 ? min(100, round(($paid / $total) * 100)) : 0;
    $count = collect($items)->sum(fn($i) => (int) $i['quantity']);

    $money = fn($v, $c = 'USD') => ($c === 'USD' ? $symbol : '') .
        number_format((float) $v, 2) .
        ($c === 'USD' ? '' : ' ' . $c);
    $hex = fn($c) => preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $c) ? '#' . ltrim($c, '#') : null;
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
    $typeBadge = fn($t) => match ((int) $t) {
        1 => ['label' => __('Service'), 'icon' => 'bi-stars', 'class' => 'bg-sky-500/90 text-white'],
        2 => ['label' => __('Combo'), 'icon' => 'bi-boxes', 'class' => 'bg-violet-600/90 text-white'],
        default => null,
    };

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition
                hover:brightness-110 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none';
    $soft = 'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200
             disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $pill = fn($active) => 'shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition ' .
        ($active
            ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25'
            : 'bg-white text-slate-600 ring-1 ring-slate-200/80 hover:ring-indigo-300 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10');

    $cdApplied =
        $customerDiscount &&
        collect($quote['applied_discounts'] ?? [])->contains('source', $customerDiscount['source']);
    $typeTabs = ['' => __('All'), '0' => __('Standard'), '1' => __('Service'), '2' => __('Combo')];
@endphp

<div class="space-y-5 pb-24 lg:pb-0">

    {{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sales') }}" wire:navigate aria-label="{{ __('Back to sales') }}"
                class="flex h-10 w-10 items-center justify-center {{ $card }} text-slate-500 transition hover:text-indigo-600">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-lg font-bold leading-tight text-slate-900 dark:text-white">
                    {{ $saleId ? __('Edit held sale') : __('Point of Sale') }}
                </h1>
                <p
                    class="mt-0.5 inline-flex items-center gap-1.5 text-xs font-medium {{ $myShift ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ $myShift ? 'animate-pulse bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $myShift ? $myShift->register?->name_en ?? __('Shift open') : __('No open cash shift') }}
                </p>
            </div>
        </div>

        <ol class="flex items-center gap-2 text-xs font-semibold">
            @foreach (['shop' => __('1. Products'), 'pay' => __('2. Payment & Due')] as $key => $text)
                @php $done = $key === 'shop' && $step === 'pay'; @endphp
                <li
                    class="flex items-center gap-1.5 rounded-full px-3 py-1.5 {{ $step === $key ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' : ($done ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-400 dark:bg-white/5') }}">
                    @if ($done)
                        <i class="bi bi-check-lg"></i>
                    @endif
                    {{ $text }}
                </li>
            @endforeach
        </ol>
    </div>

    @unless ($myShift)
        <div
            class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/20">
            <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
            <p><b>{{ __('Open a cash shift before selling.') }}</b>
                {{ __('Totals and the Charge button stay off until your shift is open.') }}</p>
        </div>
    @endunless

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_25rem]">

        {{-- LEFT PANEL --}}
        <div class="min-w-0 space-y-4">
            @if ($step === 'pay')
                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-indigo-950 p-6 text-white shadow-xl sm:p-7">
                    <div
                        class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-indigo-500/25 blur-3xl">
                    </div>
                    <div class="relative flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-300">
                                {{ __('Total to collect') }}</p>
                            <p class="mt-1 text-5xl font-bold tabular-nums tracking-tight">{{ $money($total, $code) }}
                            </p>
                            @if ($quote && $quote['discount'] > 0)
                                <p
                                    class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-xs font-semibold text-emerald-300">
                                    <i class="bi bi-tag-fill"></i> {{ $discountFor($quote) }} · {{ __('saved') }}
                                    {{ $money($quote['discount'], $code) }}
                                </p>
                            @endif
                        </div>
                        <button type="button" wire:click="backToShop"
                            class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                            <i class="bi bi-arrow-left"></i> {{ __('Edit order') }}
                        </button>
                    </div>

                    <div class="relative mt-5">
                        <div class="mb-1.5 flex justify-between text-xs font-medium">
                            <span class="text-slate-300">{{ __('Paid now:') }} <b
                                    class="text-white">{{ $paidPct }}%</b></span>
                            @if ($remaining > 0)
                                <span class="text-amber-300">{{ __('Remaining due:') }}
                                    <b>{{ $money($remaining, $code) }}</b></span>
                            @else
                                <span class="text-emerald-300">{{ __('Fully paid') }}</span>
                            @endif
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                            <div class="h-full rounded-full transition-all duration-300 {{ $remaining > 0 ? 'bg-amber-400' : 'bg-emerald-400' }}"
                                style="width: {{ $paidPct }}%"></div>
                        </div>
                    </div>

                    <div class="relative mt-5 grid grid-cols-2 gap-3 border-t border-white/10 pt-5 sm:grid-cols-3">
                        <div class="rounded-2xl bg-white/5 px-4 py-3">
                            <p class="text-xs text-slate-400">{{ __('Paying now') }}</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-white">{{ $money($paid, $code) }}</p>
                        </div>
                        @if ($change > 0)
                            <div class="rounded-2xl bg-emerald-500/20 px-4 py-3 ring-1 ring-emerald-400/30">
                                <p class="text-xs font-medium text-emerald-300">{{ __('Change to return') }}</p>
                                <p class="mt-0.5 text-xl font-bold tabular-nums text-emerald-300">
                                    {{ $money($change, $code) }}</p>
                            </div>
                        @else
                            <div
                                class="rounded-2xl {{ $remaining > 0 ? 'bg-amber-500/15 ring-1 ring-amber-400/30' : 'bg-white/5' }} px-4 py-3">
                                <p class="text-xs {{ $remaining > 0 ? 'text-amber-300' : 'text-slate-400' }}">
                                    {{ __('Balance Due') }}</p>
                                <p
                                    class="mt-0.5 text-xl font-bold tabular-nums {{ $remaining > 0 ? 'text-amber-300' : 'text-emerald-300' }}">
                                    {{ $money($remaining, $code) }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Payment Mode Selector --}}
                <div class="grid gap-3 sm:grid-cols-3">
                    <button type="button" wire:click="setPayMode('full', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'full' ? 'bg-indigo-50/80 ring-2 ring-indigo-500 dark:bg-indigo-500/15' : 'bg-white ring-slate-200/70 hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'full' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-check2-circle text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Pay Full') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $money($total, $code) }}</p>
                        </div>
                    </button>

                    <button type="button" wire:click="setPayMode('partial', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'partial' ? 'bg-amber-50/80 ring-2 ring-amber-500 dark:bg-amber-500/15' : 'bg-white ring-slate-200/70 hover:ring-amber-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'partial' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-pie-chart-fill text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Partial Pay') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Pay part now, rest due') }}
                            </p>
                        </div>
                    </button>

                    <button type="button" wire:click="setPayMode('due', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'due' ? 'bg-rose-50/80 ring-2 ring-rose-500 dark:bg-rose-500/15' : 'bg-white ring-slate-200/70 hover:ring-rose-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'due' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-clock-history text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Pay Later (Due)') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('$0.00 now, full due') }}</p>
                        </div>
                    </button>
                </div>

                @if ($payMode !== 'due')
                    <div class="{{ $card }} p-5">
                        @include('livewire.admin.sale.partials.payment-rows')
                    </div>
                @else
                    <div
                        class="{{ $card }} flex items-center gap-3.5 p-5 text-sm text-slate-600 dark:text-slate-300">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ __('Full amount will be recorded as Unpaid (Due)') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Stock will be deducted now. You can collect the :amt balance later from the sale invoice.', ['amt' => $money($total, $code)]) }}
                            </p>
                        </div>
                    </div>
                @endif
            @elseif ($catalog['product'])
                @php $product = $catalog['product']; @endphp
                <div class="{{ $card }} space-y-4 p-5">
                    <div class="flex items-start gap-4">
                        @if ($product->image)
                            <img src="{{ $product->image }}" alt=""
                                class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                        @else
                            <span
                                class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-300 dark:bg-white/5"><i
                                    class="bi bi-image"></i></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ collect([$product->category?->name_en, $product->brand?->name_en])->filter()->join(' · ') }}
                            </p>
                            <h2 class="truncate text-lg font-bold text-slate-900 dark:text-white">
                                {{ $product->name_en }}</h2>
                            <p class="text-xs text-slate-400">
                                {{ $product->variants->count() }} {{ __('variants') }}
                                @if ($product->name_kh)
                                    · {{ $product->name_kh }}
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="backToProducts" class="{{ $soft }} !px-3.5 !py-2">
                            <i class="bi bi-arrow-left"></i> {{ __('Back') }}
                        </button>
                    </div>

                    <div class="space-y-2.5 border-y border-slate-100 py-3 dark:border-white/10">
                        <div class="relative">
                            <i
                                class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" wire:model.live.debounce.250ms="variantSearch" id=""
                                placeholder="{{ __('Search size, color, SKU, or barcode…') }}"
                                class="{{ $input }} pl-10">
                        </div>

                        @if ($variantColors->isNotEmpty())
                            <div class="-mx-1 flex gap-1.5 overflow-x-auto px-1 py-0.5">
                                <button type="button" wire:click="$set('variantColorId', '')"
                                    class="{{ $pill($variantColorId === '') }}">
                                    {{ __('All colors') }} ({{ $product->variants->count() }})
                                </button>
                                @foreach ($variantColors as $c)
                                    <button type="button" wire:key="vcol-{{ $c->id }}"
                                        wire:click="$set('variantColorId', '{{ $c->id }}')"
                                        class="{{ $pill($variantColorId === (string) $c->id) }} inline-flex items-center gap-1.5">
                                        @if ($hex($c->code))
                                            <span class="h-3 w-3 shrink-0 rounded-full ring-1 ring-black/20"
                                                style="background-color: {{ $hex($c->code) }}"></span>
                                        @endif
                                        {{ $c->name_en }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($variantGroups->isEmpty())
                        <div class="py-10 text-center text-sm text-slate-400">
                            <i class="bi bi-search text-2xl"></i>
                            <p class="mt-2 font-medium text-slate-600 dark:text-slate-300">
                                {{ __('No variants match your search.') }}</p>
                        </div>
                    @else
                        <div class="max-h-[60vh] space-y-5 overflow-y-auto pr-1">
                            @foreach ($variantGroups as $colorKey => $groupVariants)
                                @php
                                    $groupColor = $groupVariants->first()->color;
                                    $groupHex = $hex($groupColor?->code);
                                @endphp
                                <div wire:key="vgroup-{{ $colorKey }}" class="space-y-2.5">
                                    @if ($variantGroups->count() > 1 || $groupColor)
                                        <div class="flex items-center gap-2">
                                            @if ($groupHex)
                                                <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/15"
                                                    style="background-color: {{ $groupHex }}"></span>
                                            @endif
                                            <h3
                                                class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                {{ $groupColor?->name_en ?? __('Other') }}
                                            </h3>
                                            <span
                                                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500 dark:bg-white/10 dark:text-slate-400">
                                                {{ $groupVariants->count() }}
                                            </span>
                                        </div>
                                    @endif

                                    <div
                                        class="mt-3 mb-3 ml-2 mr-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
                                        @foreach ($groupVariants as $v)
                                            @php
                                                $inCart =
                                                    collect($items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0;
                                                $vOut = $v->available_stock !== null && $v->available_stock <= 0;
                                            @endphp
                                            <button type="button" wire:key="variant-{{ $v->id }}"
                                                wire:click="addItem('{{ $v->id }}')"
                                                @disabled($vOut)
                                                class="relative flex items-center gap-3 overflow-hidden rounded-2xl bg-slate-50/70 p-2.5 text-left ring-1 transition dark:bg-slate-800/40
                                                       {{ $vOut
                                                           ? 'cursor-not-allowed opacity-50 ring-slate-200 dark:ring-white/10'
                                                           : ($inCart
                                                               ? 'bg-indigo-50/60 ring-2 ring-indigo-500 dark:bg-indigo-500/15'
                                                               : 'ring-slate-200/80 hover:bg-white hover:shadow-md hover:ring-indigo-300 dark:ring-white/10 dark:hover:bg-slate-800') }}">
                                                <div
                                                    class="relative h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                                                    @if ($v->image)
                                                        <img src="{{ $v->image }}" alt="" loading="lazy"
                                                            class="h-full w-full object-cover {{ $vOut ? 'grayscale' : '' }}">
                                                    @else
                                                        <span
                                                            class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"><i
                                                                class="bi bi-image"></i></span>
                                                    @endif
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span
                                                            class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                                            {{ $v->size?->name_en ?: $v->name_en }}
                                                        </span>
                                                        @if ($inCart)
                                                            <span
                                                                class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-indigo-600 px-1.5 text-[10px] font-bold text-white">
                                                                {{ $inCart }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="truncate font-mono text-[10px] text-slate-400">
                                                        {{ $v->sku }}</p>
                                                    <div
                                                        class="mt-0.5 flex items-center justify-between gap-1 text-xs">
                                                        <span
                                                            class="font-bold tabular-nums text-indigo-600 dark:text-indigo-400">{{ $money($v->price) }}</span>
                                                        @if ($vOut)
                                                            <span
                                                                class="rounded bg-rose-50 px-1 py-0.5 text-[9px] font-bold uppercase text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">{{ __('Out') }}</span>
                                                        @elseif ($v->available_stock !== null)
                                                            <span
                                                                class="text-[10px] tabular-nums {{ $v->available_stock <= 5 ? 'font-bold text-amber-600 dark:text-amber-400' : 'text-slate-400' }}">
                                                                {{ $v->available_stock }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <i
                            class="bi bi-upc-scan pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
                        <input type="search" wire:model.live.debounce.300ms="productSearch"
                            wire:keydown.enter="scan" autofocus id=""
                            placeholder="{{ __('Search product name, SKU, or scan barcode…') }}"
                            class="{{ $input }} !bg-white py-3 pl-12 text-sm shadow-sm dark:!bg-slate-900">
                    </div>

                    <div
                        class="inline-flex shrink-0 rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                        @foreach ($typeTabs as $tKey => $tLabel)
                            <button type="button" wire:click="selectType('{{ $tKey }}')"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $typeFilter === (string) $tKey ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                                {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($catalog['categories']->isNotEmpty())
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 py-0.5">
                        <button type="button" wire:click="selectCategory"
                            class="{{ $pill(!$categoryId) }}">{{ __('All categories') }}</button>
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
                            $tb = $typeBadge($p->type);
                            $isOut = $p->available_stock !== null && $p->available_stock <= 0;
                            $isLow =
                                $p->available_stock !== null && $p->available_stock > 0 && $p->available_stock <= 5;
                        @endphp
                        <button type="button" wire:key="product-{{ $p->id }}"
                            wire:click="selectProduct('{{ $p->id }}')" @disabled($isOut)
                            class="group relative overflow-hidden rounded-2xl bg-white text-left ring-1 transition dark:bg-slate-900
                                   {{ $isOut ? 'cursor-not-allowed opacity-60 ring-slate-200/70 dark:ring-white/10' : 'ring-slate-200/70 hover:-translate-y-0.5 hover:shadow-lg hover:ring-indigo-300 dark:ring-white/10 dark:hover:ring-indigo-500/60' }}">
                            <span class="relative block aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-white/5">
                                @if ($p->image)
                                    <img src="{{ $p->image }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover transition duration-300 {{ $isOut ? 'grayscale' : 'group-hover:scale-105' }}">
                                @else
                                    <span
                                        class="flex h-full w-full items-center justify-center text-3xl text-slate-300 dark:text-slate-600"><i
                                            class="bi bi-image"></i></span>
                                @endif

                                @if ($isOut)
                                    <span
                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/55 backdrop-blur-[1px]">
                                        <span
                                            class="rounded-full bg-rose-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white shadow">
                                            {{ __('Out of stock') }}
                                        </span>
                                    </span>
                                @endif

                                @if ($tb)
                                    <span
                                        class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase shadow-sm backdrop-blur {{ $tb['class'] }}">
                                        <i class="bi {{ $tb['icon'] }}"></i> {{ $tb['label'] }}
                                    </span>
                                @endif

                                <span
                                    class="absolute bottom-2 left-2 rounded-lg bg-white/95 px-2 py-0.5 text-sm font-bold tabular-nums text-slate-900 shadow-sm backdrop-blur dark:bg-slate-900/90 dark:text-white">
                                    {{ $money($min) }}
                                </span>

                                @if ($inCartQty)
                                    <span
                                        class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-indigo-600 px-2 text-xs font-bold text-white shadow">
                                        {{ $inCartQty }}
                                    </span>
                                @endif
                            </span>
                            <span class="block px-3 py-2.5">
                                <span
                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $p->name_en }}</span>
                                <span class="mt-0.5 flex items-center justify-between gap-2 text-xs">
                                    @if ($isOut)
                                        <span class="font-semibold text-rose-500">{{ __('0 in stock') }}</span>
                                    @elseif ($p->available_stock === null)
                                        <span class="text-sky-500">{{ __('Service') }}</span>
                                    @elseif ($isLow)
                                        <span class="font-semibold text-amber-600 dark:text-amber-400">
                                            {{ (int) $p->type === 2 ? __(':n sets left', ['n' => $p->available_stock]) : __('Only :n left', ['n' => $p->available_stock]) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">
                                            {{ (int) $p->type === 2 ? __(':n sets', ['n' => $p->available_stock]) : __(':n in stock', ['n' => $p->available_stock]) }}
                                        </span>
                                    @endif

                                    <span
                                        class="shrink-0 font-medium {{ $isOut ? 'text-slate-400' : 'text-indigo-600 dark:text-indigo-400' }}">
                                        {{ $p->variants->count() > 1 ? __(':n options', ['n' => $p->variants->count()]) : ($isOut ? __('Unavailable') : __('+ Add')) }}
                                    </span>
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
                        </div>
                    @endforelse
                </div>

                @if ($catalog['hasMore'])
                    <div class="text-center">
                        <button type="button" wire:click="loadMore"
                            class="{{ $soft }}">{{ __('Load more') }}</button>
                    </div>
                @endif
            @endif
        </div>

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

                {{-- Discounts (Coupon, Order discount, Note) --}}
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

                            {{-- Order discount: [ % | $ ] + value --}}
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
    </div>

    {{-- Mobile Bottom Bar --}}
    @if ($items)
        <div
            class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur dark:border-white/10 dark:bg-slate-900/95 lg:hidden">
            <div class="flex items-center gap-3">
                <a href="#cart" class="min-w-0 shrink-0">
                    <span class="block text-[11px] text-slate-500">{{ $count }} {{ __('items') }}</span>
                    <span
                        class="block text-lg font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($total, $code) }}</span>
                </a>
                @if ($step === 'pay')
                    <button type="button" wire:click="complete" @disabled(!$canSubmit)
                        class="{{ $primary }} flex-1">
                        {{ $payMode === 'due' ? __('Complete as Due') : ($remaining > 0 ? __('Pay Partial') : __('Complete sale')) }}
                    </button>
                @else
                    <button type="button" wire:click="hold" @disabled(!$canSubmit)
                        class="{{ $soft }} !px-3.5"><i class="bi bi-pause-circle"></i></button>
                    <button type="button" wire:click="goToPayment" @disabled(!$canSubmit)
                        class="{{ $primary }} flex-1">{{ __('Charge') }} <i
                            class="bi bi-arrow-right"></i></button>
                @endif
            </div>
        </div>
    @endif
</div>
