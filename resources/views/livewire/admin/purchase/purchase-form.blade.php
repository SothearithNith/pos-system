@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $card = 'rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $money = fn($v) => '$' . number_format((float) $v, 2);

    $existingUrl = $existingInvoiceFile
        ? app(\App\Services\ImageUploadService::class)->url($existingInvoiceFile)
        : null;

    $existingIsPdf = $existingInvoiceFile && str_ends_with(strtolower($existingInvoiceFile), '.pdf');
@endphp

<div class="mx-auto max-w-6xl space-y-6 pb-10" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.purchase-orders') }}" wire:navigate aria-label="{{ __('Back') }}"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-500 shadow-sm ring-1 ring-slate-200/70 transition hover:text-indigo-600 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ $purchaseId ? __('Edit purchase') : __('New purchase') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Select supplier, attach invoice file, and add product variants.') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.purchase-orders') }}" wire:navigate
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                {{ __('Cancel') }}
            </a>
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,invoiceFile"
                class="{{ $primary }}">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                {{ __('Save draft') }}
            </button>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_23rem]">

        {{-- LEFT COLUMN --}}
        <div class="space-y-6">

            {{-- Order Details --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Purchase details') }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">{{ __('Supplier') }} <span
                                class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model="supplier_id" :options="$this->suppliers" :placeholder="__('Select supplier')" />
                        @error('supplier_id')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $label }}">{{ __('Stock location') }} <span
                                class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model="location_id" :options="$this->locations" :placeholder="__('Select location')" />
                        @error('location_id')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $label }}">{{ __('Supplier invoice no.') }}</label>
                        <input type="text" wire:model="supplier_invoice_no" placeholder="INV-0001"
                            class="{{ $input }}">
                        @error('supplier_invoice_no')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $label }}">{{ __('Currency') }}</label>
                            <input type="text" maxlength="3" wire:model.blur="currency"
                                class="{{ $input }} uppercase">
                        </div>
                        <div>
                            <label class="{{ $label }}">{{ __('Exchange rate') }}</label>
                            <input type="number" step="any" min="0" wire:model.blur="exchange_rate"
                                class="{{ $input }} tabular-nums">
                        </div>
                    </div>
                </div>
            </section>
            {{-- Products Picker --}}
            <section class="{{ $card }} space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        {{ __('Products & Variants') }}
                        <span
                            class="ml-1.5 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                            {{ count($items) }}
                        </span>
                    </h2>
                    @if ($items)
                        <span class="text-xs font-semibold tabular-nums text-slate-500 dark:text-slate-400">
                            {{ __('Total qty:') }} <b
                                class="text-slate-900 dark:text-white">{{ collect($items)->sum('quantity') }}</b>
                        </span>
                    @endif
                </div>
                @error('items')
                    <p class="text-xs text-rose-500">{{ __($message) }}</p>
                @enderror

                @php
                    $ap = $this->activeProduct;
                    $addedMap = collect($items)->pluck('quantity', 'variant_id')->all();
                    $hex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c) ? $c : null;
                @endphp

                {{-- Step 1: Pick Product --}}
                <div x-data="{ open: false }" @click.outside="open = false" class="space-y-2">
                    <label class="{{ $label }}">{{ __('1. Choose a product') }}</label>

                    @if ($ap)
                        <div
                            class="flex items-center gap-3 rounded-2xl bg-indigo-50/70 p-2.5 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:ring-indigo-500/30">
                            @if ($this->productImage($ap))
                                <img src="{{ $this->productImage($ap) }}" alt=""
                                    class="h-10 w-10 shrink-0 rounded-xl object-cover">
                            @else
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($ap->name_en, 0, 2)) }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ $ap->name_en }}</p>
                                <p class="text-xs text-slate-400">{{ $this->variantResults->count() }}
                                    {{ __('variants') }}</p>
                            </div>
                            <button type="button" wire:click="clearProduct" class="{{ $soft }}">
                                <i class="bi bi-arrow-left-right"></i> {{ __('Change') }}
                            </button>
                        </div>
                    @else
                        <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.psearch.focus())"
                            class="{{ $input }} flex items-center justify-between text-left">
                            <span class="text-slate-400"><i
                                    class="bi bi-search mr-1.5"></i>{{ __('Search and select a product…') }}</span>
                            <i class="bi bi-chevron-down text-xs"></i>
                        </button>
                        <div x-show="open" x-cloak
                            class="rounded-2xl bg-white p-2 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                            <input type="search" x-ref="psearch" wire:model.live.debounce.300ms="productSearch"
                                class="{{ $input }}" placeholder="{{ __('Type product name…') }}">
                            <div class="mt-2 max-h-60 space-y-0.5 overflow-y-auto">
                                @forelse ($this->productResults as $pr)
                                    <button type="button" wire:key="pr-{{ $pr->getKey() }}"
                                        wire:click="selectProduct('{{ $pr->getKey() }}')" @click="open = false"
                                        class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/5">
                                        @if ($this->productImage($pr))
                                            <img src="{{ $this->productImage($pr) }}" alt=""
                                                class="h-9 w-9 shrink-0 rounded-lg object-cover">
                                        @else
                                            <span
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($pr->name_en, 0, 2)) }}</span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $pr->name_en }}</span>
                                            <span
                                                class="block truncate text-xs text-slate-400">{{ $pr->name_kh ?: '—' }}</span>
                                        </span>
                                        <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                @empty
                                    <p class="py-6 text-center text-xs text-slate-400">{{ __('No products found.') }}
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Step 2: Fast Variant Chips (Click to add/increment, or Add All) --}}
                @if ($ap)
                    <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200 dark:ring-white/10">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                            <span
                                class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('2. Tap variants to add') }}</span>
                            <div class="flex items-center gap-2">
                                <input type="search" wire:model.live.debounce.250ms="variantSearch"
                                    placeholder="{{ __('Filter size / SKU…') }}"
                                    class="w-36 rounded-lg border-0 bg-white px-2.5 py-1 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                <button type="button" wire:click="addAllVariants"
                                    class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-indigo-500">
                                    <i class="bi bi-check2-all"></i> {{ __('Add all') }}
                                </button>
                            </div>
                        </div>

                        <div class="flex max-h-52 flex-wrap gap-2 overflow-y-auto p-3">
                            @forelse ($this->variantResults as $v)
                                @php
                                    $vQty = $addedMap[(string) $v->getKey()] ?? 0;
                                    $vHex = $hex($v->color?->code);
                                @endphp
                                <button type="button" wire:key="v-{{ $v->getKey() }}"
                                    wire:click="addItem('{{ $v->getKey() }}')" title="{{ $v->sku }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-medium ring-1 transition active:scale-95
                                           {{ $vQty > 0
                                               ? 'bg-indigo-50 text-indigo-700 ring-indigo-300 dark:bg-indigo-500/20 dark:text-indigo-200 dark:ring-indigo-500/40'
                                               : 'bg-white text-slate-700 ring-slate-200/80 hover:bg-indigo-50/50 hover:ring-indigo-300 dark:bg-slate-800/80 dark:text-slate-200 dark:ring-white/10' }}">
                                    @if ($vHex)
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full ring-1 ring-black/15"
                                            style="background-color: {{ $vHex }}"></span>
                                    @endif
                                    <span class="font-semibold">{{ $v->size?->name_en ?: $v->name_en }}</span>
                                    @if ($v->color && $v->size)
                                        <span class="text-[11px] text-slate-400">· {{ $v->color->name_en }}</span>
                                    @endif
                                    @if ($vQty > 0)
                                        <span
                                            class="ml-0.5 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold text-white">×{{ $vQty }}</span>
                                    @else
                                        <i class="bi bi-plus text-indigo-500"></i>
                                    @endif
                                </button>
                            @empty
                                <p class="w-full py-4 text-center text-xs text-slate-400">
                                    {{ __('No variants available.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                {{-- Step 3: Fast Spreadsheet-Style Qty & Cost Entry with 1-Click Bulk Fill --}}
                <div class="space-y-3 pt-1">
                    <p class="{{ $label }}">{{ __('3. Quantities & Costs') }}</p>

                    @if (!$items)
                        <div
                            class="rounded-2xl border-2 border-dashed border-slate-200 py-10 text-center text-xs text-slate-400 dark:border-white/10">
                            <i class="bi bi-box-seam text-2xl"></i>
                            <p class="mt-2">{{ __('Select a product above and tap variants to start.') }}</p>
                        </div>
                    @else
                        @php
                            $groups = collect($items)
                                ->map(fn($it, $k) => $it + ['_i' => $k])
                                ->groupBy(fn($it) => $it['product_id'] ?? '');
                        @endphp

                        <div class="space-y-4">
                            @foreach ($groups as $pid => $rows)
                                @php $first = $rows->first(); @endphp
                                <div wire:key="group-{{ $pid }}" x-data="{ bQty: '', bCost: '' }"
                                    class="overflow-hidden rounded-2xl ring-1 ring-slate-200/80 dark:ring-white/10">

                                    {{-- Product Group Header + 1-Click Bulk Fill --}}
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-4 py-2.5 dark:bg-white/[0.04]">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            @if (!empty($first['product_image']))
                                                <img src="{{ $first['product_image'] }}" alt=""
                                                    class="h-8 w-8 shrink-0 rounded-lg object-cover">
                                            @else
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($first['product_name'] ?? '?', 0, 2)) }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                                    {{ $first['product_name'] ?? '—' }}</p>
                                                <p class="text-[11px] text-slate-400">
                                                    {{ $rows->count() }} {{ __('variants') }} ·
                                                    {{ $rows->sum('quantity') }} {{ __('units') }}
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Bulk Apply Controls (only shown when 2+ variants in group) --}}
                                        @if ($rows->count() > 1)
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <input type="number" min="1" x-model="bQty"
                                                    placeholder="{{ __('All qty') }}"
                                                    class="w-20 rounded-lg border-0 bg-white px-2.5 py-1 text-xs tabular-nums ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                                <input type="number" min="0" step="any" x-model="bCost"
                                                    placeholder="{{ __('All cost') }}"
                                                    class="w-20 rounded-lg border-0 bg-white px-2.5 py-1 text-xs tabular-nums ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                                <button type="button"
                                                    @click="$wire.applyBulkToProduct('{{ $pid }}', bQty, bCost); bQty = ''; bCost = ''"
                                                    class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-indigo-500">
                                                    {{ __('Apply all') }}
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Compact Variant Rows --}}
                                    <div
                                        class="divide-y divide-slate-100 bg-white dark:divide-white/5 dark:bg-slate-900">
                                        @foreach ($rows as $item)
                                            @php
                                                $i = $item['_i'];
                                                $lineTotal =
                                                    (float) $item['quantity'] * (float) $item['unit_cost'] -
                                                    (float) $item['discount_amount'];
                                            @endphp
                                            <div wire:key="item-{{ $item['variant_id'] }}"
                                                class="flex flex-col gap-2.5 px-3.5 py-2.5 sm:flex-row sm:items-center sm:gap-3">

                                                {{-- Variant Info --}}
                                                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                                                    @if (!empty($item['image']))
                                                        <button type="button"
                                                            @click="preview = { src: @js($item['image']), name: @js($item['label']) }"
                                                            class="h-9 w-9 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
                                                            <img src="{{ $item['image'] }}" alt=""
                                                                class="h-full w-full object-cover">
                                                        </button>
                                                    @else
                                                        <span
                                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-300 dark:bg-white/10"><i
                                                                class="bi bi-image"></i></span>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-1">
                                                            @if (!empty($item['size']))
                                                                <span
                                                                    class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $item['size'] }}</span>
                                                            @endif
                                                            @if (!empty($item['color']))
                                                                <span
                                                                    class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $item['color'] }}</span>
                                                            @endif
                                                            <p
                                                                class="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                                {{ $item['variant_name'] ?? $item['label'] }}</p>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Inline Stepper + Cost + Discount + Total --}}
                                                <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                                                    {{-- Qty Stepper --}}
                                                    <div
                                                        class="inline-flex items-center rounded-xl bg-slate-100 p-0.5 dark:bg-white/10">
                                                        <button type="button"
                                                            wire:click="changeQty({{ $i }}, -1)"
                                                            class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white dark:text-slate-300 dark:hover:bg-slate-800">−</button>
                                                        <input type="number" min="1" step="1"
                                                            wire:model.live.debounce.300ms="items.{{ $i }}.quantity"
                                                            aria-label="{{ __('Qty') }}"
                                                            class="h-7 w-12 border-0 bg-transparent p-0 text-center text-xs font-bold tabular-nums text-slate-900 [appearance:textfield] focus:ring-0 dark:text-white">
                                                        <button type="button"
                                                            wire:click="changeQty({{ $i }}, 1)"
                                                            class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white dark:text-slate-300 dark:hover:bg-slate-800">+</button>
                                                    </div>

                                                    {{-- Unit Cost --}}
                                                    <div class="relative w-24">
                                                        <span
                                                            class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400">$</span>
                                                        <input type="number" min="0" step="any"
                                                            wire:model.blur="items.{{ $i }}.unit_cost"
                                                            placeholder="{{ __('Cost') }}"
                                                            title="{{ __('Unit cost') }}"
                                                            class="w-full rounded-xl border-0 bg-slate-50 py-1.5 pl-6 pr-2 text-right text-xs font-semibold tabular-nums text-slate-900 ring-1 ring-slate-200/80 focus:bg-white focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10">
                                                    </div>

                                                    {{-- Discount --}}
                                                    <div class="relative w-20">
                                                        <span
                                                            class="pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-[11px] text-slate-400">−</span>
                                                        <input type="number" min="0" step="any"
                                                            wire:model.blur="items.{{ $i }}.discount_amount"
                                                            placeholder="{{ __('Disc') }}"
                                                            title="{{ __('Discount') }}"
                                                            class="w-full rounded-xl border-0 bg-slate-50 py-1.5 pl-5 pr-2 text-right text-xs tabular-nums text-slate-700 ring-1 ring-slate-200/80 focus:bg-white focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-slate-200 dark:ring-white/10">
                                                    </div>

                                                    {{-- Line Total --}}
                                                    <span
                                                        class="w-20 text-right text-xs font-bold tabular-nums text-slate-900 dark:text-white">
                                                        {{ $money($lineTotal) }}
                                                    </span>

                                                    <button type="button"
                                                        wire:click="removeItem({{ $i }})"
                                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10">
                                                        <i class="bi bi-trash3 text-xs"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

        </div>

        {{-- RIGHT COLUMN (Sticky) --}}
        <aside class="space-y-5 lg:sticky lg:top-4">

            {{-- Invoice File Attachment --}}
            <section class="{{ $card }} space-y-3" x-data="{ drag: false }">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Invoice file') }}
                    </h2>
                    @if ($invoiceFile || $existingUrl)
                        <button type="button" wire:click="clearInvoiceFile"
                            class="text-xs font-semibold text-rose-500 hover:underline">
                            {{ __('Remove') }}
                        </button>
                    @endif
                </div>

                <div class="relative overflow-hidden rounded-2xl ring-1 transition"
                    :class="drag ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/10' :
                        'bg-slate-50 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10'"
                    @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop="drag = false">

                    @if ($invoiceFile)
                        @php $isNewPdf = strtolower($invoiceFile->getClientOriginalExtension()) === 'pdf'; @endphp
                        @if ($isNewPdf)
                            <div class="flex items-center gap-3 p-4">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/20 dark:text-rose-300">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                        {{ $invoiceFile->getClientOriginalName() }}</p>
                                    <p class="text-[11px] text-slate-400">{{ __('PDF ready to upload') }}</p>
                                </div>
                            </div>
                        @else
                            <img src="{{ $invoiceFile->temporaryUrl() }}" alt=""
                                class="max-h-48 w-full object-cover">
                        @endif
                    @elseif ($existingUrl)
                        @if ($existingIsPdf)
                            <div class="flex items-center gap-3 p-4">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/20 dark:text-rose-300">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </span>
                                <a href="{{ $existingUrl }}" target="_blank"
                                    class="min-w-0 flex-1 truncate text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                    {{ basename($existingInvoiceFile) }}
                                </a>
                            </div>
                        @else
                            <img src="{{ $existingUrl }}" alt="" class="max-h-48 w-full object-cover">
                        @endif
                    @else
                        <div
                            class="flex flex-col items-center justify-center gap-1.5 border-2 border-dashed border-slate-300 px-4 py-7 text-center dark:border-white/15">
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-lg text-indigo-500 shadow-sm dark:bg-slate-800">
                                <i class="bi bi-file-earmark-arrow-up"></i>
                            </span>
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                {{ __('Upload supplier invoice') }}</p>
                            <p class="text-[11px] text-slate-400">{{ __('PDF, JPG, PNG, WebP · max 10 MB') }}</p>
                        </div>
                    @endif

                    <input type="file" wire:model="invoiceFile" accept=".pdf,image/jpeg,image/png,image/webp"
                        class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                    <div wire:loading.flex wire:target="invoiceFile"
                        class="absolute inset-0 items-center justify-center bg-white/75 backdrop-blur-sm dark:bg-slate-900/75">
                        <i class="bi bi-arrow-repeat animate-spin text-2xl text-indigo-500"></i>
                    </div>
                </div>
                @error('invoiceFile')
                    <p class="text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </section>

            {{-- Summary & Rich Text Note --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Summary') }}</h2>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $label }}">{{ __('Discount') }}</label>
                        <input type="number" min="0" step="any" wire:model.blur="discount_amount"
                            class="{{ $input }} tabular-nums" placeholder="0.00">
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Tax') }}</label>
                        <input type="number" min="0" step="any" wire:model.blur="tax_amount"
                            class="{{ $input }} tabular-nums" placeholder="0.00">
                    </div>
                </div>

                @if ($this->totals['error'])
                    <p
                        class="rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ $this->totals['error'] }}</p>
                @else
                    <div class="space-y-1.5 border-t border-dashed border-slate-200 pt-3 text-sm dark:border-white/10">
                        <p class="flex justify-between text-slate-500 dark:text-slate-400">
                            <span>{{ __('Subtotal') }}</span>
                            <span class="tabular-nums">{{ $money($this->totals['subtotal']) }}</span>
                        </p>
                        <p
                            class="flex items-baseline justify-between text-lg font-bold text-slate-900 dark:text-white">
                            <span>{{ __('Total') }}</span>
                            <span class="tabular-nums">{{ $money($this->totals['total']) }} <span
                                    class="text-xs font-semibold text-slate-400">{{ strtoupper($currency) }}</span></span>
                        </p>
                    </div>
                @endif

                {{-- Rich Text Note Editor (Bold, Italic, Underline, List) --}}
                <div wire:ignore x-data="{
                    content: @entangle('note'),
                    cmd(c) {
                        this.$refs.editor.focus();
                        document.execCommand(c, false, null);
                        this.content = this.$refs.editor.innerHTML;
                    }
                }" x-init="$refs.editor.innerHTML = content || ''" class="space-y-1.5">
                    <label class="{{ $label }}">{{ __('Note') }}</label>
                    <div
                        class="overflow-hidden rounded-xl bg-slate-50 ring-1 ring-slate-200/80 focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500 dark:bg-slate-800/60 dark:ring-white/10 dark:focus-within:bg-slate-800">
                        <div
                            class="flex items-center gap-1 border-b border-slate-200/70 px-2 py-1.5 dark:border-white/10">
                            <button type="button" @mousedown.prevent="cmd('bold')" title="{{ __('Bold') }}"
                                class="flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-type-bold"></i>
                            </button>
                            <button type="button" @mousedown.prevent="cmd('italic')" title="{{ __('Italic') }}"
                                class="flex h-7 w-7 items-center justify-center rounded-lg text-xs text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-type-italic"></i>
                            </button>
                            <button type="button" @mousedown.prevent="cmd('underline')"
                                title="{{ __('Underline') }}"
                                class="flex h-7 w-7 items-center justify-center rounded-lg text-xs text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-type-underline"></i>
                            </button>
                            <span class="mx-0.5 h-4 w-px bg-slate-200 dark:bg-white/10"></span>
                            <button type="button" @mousedown.prevent="cmd('insertUnorderedList')"
                                title="{{ __('Bullet list') }}"
                                class="flex h-7 w-7 items-center justify-center rounded-lg text-xs text-slate-600 transition hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">
                                <i class="bi bi-list-ul"></i>
                            </button>
                        </div>
                        <div x-ref="editor" contenteditable="true" @input="content = $el.innerHTML"
                            class="min-h-[5.5rem] px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none dark:text-white [&_ul]:list-disc [&_ul]:pl-5">
                        </div>
                    </div>
                </div>

                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,invoiceFile"
                    class="{{ $primary }} w-full">
                    <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                    {{ __('Save draft') }}
                </button>
            </section>
        </aside>
    </div>

    {{-- Lightbox --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg">
                <i class="bi bi-x-lg"></i>
            </button>
        </figure>
    </div>

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400' :
                'bi-check-circle-fill text-emerald-400'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
