@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $section = 'flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400';
    $card = 'rounded-2xl bg-white p-5 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $money = fn($v) => number_format((float) $v, 2);

    // Variant thumbnail (image, or initials when there is none).
    $thumb = function ($variant, string $size = 'h-12 w-12', bool $zoom = false) {
        $url = $this->variantImage($variant);

        if (!$url) {
            $initials = e(mb_strtoupper(mb_substr($variant?->product?->name_en ?? ($variant?->name_en ?? '?'), 0, 2)));

            return '<span class="flex ' .
                $size .
                ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                $initials .
                '</span>';
        }

        return '<span class="block ' .
            $size .
            ' shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10"><img src="' .
            e($url) .
            '" alt="" loading="lazy" class="h-full w-full object-cover"></span>';
    };
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    {{-- Page header --}}
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.purchase-orders') }}" wire:navigate aria-label="{{ __('Back') }}"
            class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-500 ring-1 ring-slate-200 transition hover:text-indigo-600 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10"><i
                class="bi bi-arrow-left"></i></a>
        <div class="min-w-0 flex-1">
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                {{ $purchaseId ? __('Edit purchase') : __('New purchase') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ __('Pick the supplier and location, then add products and their variants.') }}</p>
        </div>
        <a href="{{ route('admin.purchase-orders') }}" wire:navigate
            class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</a>
        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
            class="{{ $primary }}">
            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
            <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
            {{ __('Save draft') }}
        </button>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">

        {{-- Main column --}}
        <div class="space-y-6">
            <div class="{{ $card }}">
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
                            <input type="text" wire:model="supplier_invoice_no" class="{{ $input }}">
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
                                <input type="number" step="any" min="0" wire:model.blur="exchange_rate"
                                    class="{{ $input }}">
                                @error('exchange_rate')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="{{ $card }}">
                {{-- Products: 1) choose a product  2) choose its variants  3) enter quantities --}}
                <section class="space-y-4">
                    <h3 class="{{ $section }}"><i class="bi bi-box-seam"></i> {{ __('Products') }}
                        <span
                            class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] dark:bg-white/10">{{ count($items) }}</span>
                        <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                    </h3>
                    @error('items')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror

                    @php
                        $ap = $this->activeProduct;
                        $pthumb = function ($product, string $size = 'h-11 w-11') {
                            $url = $this->productImage($product);

                            return $url
                                ? '<img src="' .
                                        e($url) .
                                        '" alt="" loading="lazy" class="' .
                                        $size .
                                        ' shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">'
                                : '<span class="flex ' .
                                        $size .
                                        ' shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                                        e(mb_strtoupper(mb_substr($product?->name_en ?? '?', 0, 2))) .
                                        '</span>';
                        };
                        $step =
                            'mr-1.5 inline-flex h-4 w-4 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white';
                    @endphp

                    {{-- Step 1: product --}}
                    <div wire:key="product-picker" x-data="{ open: false }" @click.outside="open = false"
                        @keydown.escape="open = false">
                        <label class="{{ $label }}"><span
                                class="{{ $step }}">1</span>{{ __('Choose a product') }}</label>

                        @if ($ap)
                            <div
                                class="flex items-center gap-3 rounded-2xl bg-indigo-50/60 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                                {!! $pthumb($ap, 'h-12 w-12') !!}
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                        {{ $ap->name_en }}</p>
                                    <p class="text-xs text-slate-400">{{ $ap->name_kh ?: '—' }} ·
                                        {{ $this->variantResults->count() }} {{ __('variants') }}</p>
                                </div>
                                <button type="button" wire:click="clearProduct" class="{{ $soft }}"><i
                                        class="bi bi-arrow-left-right"></i> {{ __('Change') }}</button>
                            </div>
                        @else
                            <button type="button"
                                @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                :aria-expanded="open"
                                class="{{ $input }} flex items-center justify-between text-left"
                                @disabled(false)>
                                <span class="flex items-center gap-2 text-slate-400"><i class="bi bi-search"></i>
                                    {{ __('Search and select a product…') }}</span>
                                <i class="bi bi-chevron-down text-xs transition-transform"
                                    :class="open && 'rotate-180'"></i>
                            </button>

                            <div x-show="open" x-cloak
                                class="mt-2 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                                <input type="search" x-ref="search" wire:model.live.debounce.300ms="productSearch"
                                    @keydown.enter.prevent class="{{ $input }}"
                                    placeholder="{{ __('Search product name…') }}">
                                <div class="mt-2 max-h-72 space-y-0.5 overflow-y-auto">
                                    @forelse ($this->productResults as $pr)
                                        <button type="button" wire:key="pr-{{ $pr->getKey() }}"
                                            wire:click="selectProduct('{{ $pr->getKey() }}')" @click="open = false"
                                            class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                            {!! $pthumb($pr) !!}
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pr->name_en }}</span>
                                                <span
                                                    class="block truncate text-xs text-slate-400">{{ $pr->name_kh ?: '—' }}</span>
                                            </span>
                                            <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                                        </button>
                                    @empty
                                        <p class="px-3 py-6 text-center text-xs text-slate-400">
                                            {{ __('No products found') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Step 2: variants of the chosen product --}}
                    @if ($ap)
                        <div
                            class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                            <div
                                class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-white/10">
                                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"><span
                                        class="{{ $step }}">2</span>{{ __('Choose variants') }}</span>
                                <button type="button" wire:click="addAllVariants" class="{{ $soft }}"><i
                                        class="bi bi-check2-all"></i> {{ __('Add all') }}</button>
                            </div>
                            <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                                @forelse ($this->variantResults as $v)
                                    @php $added = collect($items)->firstWhere('variant_id', (string) $v->getKey()); @endphp
                                    <button type="button" wire:key="v-{{ $v->getKey() }}"
                                        wire:click="addItem('{{ $v->getKey() }}')"
                                        class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-indigo-50/60 dark:hover:bg-white/5">
                                        {!! $thumb($v, 'h-11 w-11', false) !!}
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $v->name_en ?: '—' }}</span>
                                            <span
                                                class="block truncate font-mono text-xs text-slate-400">{{ $v->sku ?? ($v->code ?? ($v->barcode ?? '—')) }}</span>
                                        </span>
                                        @if ($added)
                                            <span
                                                class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><i
                                                    class="bi bi-check2"></i> × {{ $added['quantity'] }}</span>
                                        @else
                                            <span
                                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10"><i
                                                    class="bi bi-plus-lg"></i></span>
                                        @endif
                                    </button>
                                @empty
                                    <p class="px-4 py-6 text-center text-xs text-slate-400">
                                        {{ __('No variants available for this product.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    {{-- Step 3: quantities, grouped by product --}}
                    <div>
                        <p class="{{ $label }}"><span
                                class="{{ $step }}">3</span>{{ __('Enter quantities') }}</p>

                        @if (!$items)
                            <div
                                class="flex flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-white/10">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400 dark:bg-white/10"><i
                                        class="bi bi-box-seam"></i></span>
                                <p class="mt-2 text-xs text-slate-400">{{ __('No products added yet.') }}</p>
                            </div>
                        @endif

                        @php
                            $groups = collect($items)
                                ->map(fn($it, $k) => $it + ['_i' => $k])
                                ->groupBy(fn($it) => $it['product_id'] ?? '');
                        @endphp

                        <div class="space-y-4">
                            @foreach ($groups as $pid => $rows)
                                @php $first = $rows->first(); @endphp
                                <div wire:key="group-{{ $pid }}"
                                    class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">
                                    <div class="flex items-center gap-3 bg-slate-50 px-4 py-3 dark:bg-white/[0.04]">
                                        @if (!empty($first['product_image']))
                                            <img src="{{ $first['product_image'] }}" alt="" loading="lazy"
                                                class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                        @else
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($first['product_name'] ?? '?', 0, 2)) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $first['product_name'] ?? '—' }}</p>
                                            <p class="text-xs text-slate-400">{{ $rows->count() }}
                                                {{ __('variants') }}</p>
                                        </div>
                                        <p class="text-right text-xs tabular-nums text-slate-400">{{ __('Amount') }}
                                            <span
                                                class="block text-sm font-bold text-slate-900 dark:text-white">{{ $money($rows->sum(fn($r) => (float) $r['quantity'] * (float) $r['unit_cost'] - (float) $r['discount_amount'])) }}</span>
                                        </p>
                                    </div>

                                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                                        @foreach ($rows as $item)
                                            @php $i = $item['_i']; @endphp
                                            <div wire:key="item-{{ $item['variant_id'] }}" class="p-3">
                                                <div class="flex items-center gap-3">
                                                    @if (!empty($item['image']))
                                                        <button type="button" aria-label="{{ __('Preview image') }}"
                                                            @click="preview = { src: @js($item['image']), name: @js($item['label']) }"
                                                            class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                            <img src="{{ $item['image'] }}" alt=""
                                                                loading="lazy" class="h-full w-full object-cover">
                                                        </button>
                                                    @else
                                                        <span
                                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-300 dark:bg-white/10"><i
                                                                class="bi bi-image"></i></span>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                            {{ $item['variant_name'] ?? $item['label'] }}</p>
                                                        <p class="text-xs tabular-nums text-slate-400">
                                                            {{ __('Amount') }} <span
                                                                class="font-semibold text-slate-700 dark:text-slate-200">{{ $money((float) $item['quantity'] * (float) $item['unit_cost'] - (float) $item['discount_amount']) }}</span>
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="removeItem({{ $i }})"
                                                        aria-label="{{ __('Remove') }}" title="{{ __('Remove') }}"
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                            class="bi bi-trash3"></i></button>
                                                </div>

                                                <div class="mt-3 grid grid-cols-3 gap-3">
                                                    @foreach (['quantity' => __('Qty'), 'unit_cost' => __('Unit cost'), 'discount_amount' => __('Discount')] as $field => $text)
                                                        <div>
                                                            <label
                                                                class="{{ $label }}">{{ $text }}</label>
                                                            <input type="number"
                                                                min="{{ $field === 'quantity' ? 1 : 0 }}"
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
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Summary (sticks while scrolling) --}}
        <aside class="space-y-4 lg:sticky lg:top-4">
            <div class="{{ $card }} space-y-4">
                <h3 class="{{ $section }}"><i class="bi bi-calculator"></i> {{ __('Summary') }}
                    <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                </h3>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $label }}">{{ __('Discount') }}</label>
                        <input type="number" min="0" step="any" wire:model.blur="discount_amount"
                            class="{{ $input }} tabular-nums">
                        @error('discount_amount')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Tax') }}</label>
                        <input type="number" min="0" step="any" wire:model.blur="tax_amount"
                            class="{{ $input }} tabular-nums">
                        @error('tax_amount')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($this->totals['error'])
                    <p class="text-xs text-rose-500">{{ $this->totals['error'] }}</p>
                @else
                    <div class="space-y-1.5 border-t border-slate-100 pt-4 text-sm dark:border-white/10">
                        <p class="flex justify-between text-slate-500 dark:text-slate-400">
                            <span>{{ __('Items') }}</span><span class="tabular-nums">{{ count($items) }}</span>
                        </p>
                        <p class="flex justify-between text-slate-500 dark:text-slate-400">
                            <span>{{ __('Subtotal') }}</span><span
                                class="tabular-nums">{{ $money($this->totals['subtotal']) }}</span>
                        </p>
                        <p class="flex justify-between text-lg font-bold text-slate-900 dark:text-white">
                            <span>{{ __('Total') }}</span><span
                                class="tabular-nums">{{ $money($this->totals['total']) }}
                                {{ strtoupper($currency) }}</span>
                        </p>
                    </div>
                @endif

                <div>
                    <label class="{{ $label }}">{{ __('Note') }}</label>
                    <textarea rows="4" wire:model="note" class="{{ $input }} resize-none"></textarea>
                </div>

                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                    class="{{ $primary }} w-full">
                    <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                    {{ __('Save draft') }}
                </button>
            </div>
        </aside>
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
