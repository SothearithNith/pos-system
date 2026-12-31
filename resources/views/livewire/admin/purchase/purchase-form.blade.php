@php
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    $money = fn($v) => $currency === 'KHR' ? number_format((float) $v, 0) . ' ៛' : '$' . number_format((float) $v, 2);
    $invoiceName = $invoiceFile
        ? $invoiceFile->getClientOriginalName()
        : ($existingInvoiceFile
            ? basename($existingInvoiceFile)
            : null);
    $totals = $this->totals;
    $other = null;
    if ((float) $khrRate > 0) {
        $other =
            $currency === 'USD'
                ? number_format($totals['total'] * (float) $khrRate, 0) . ' ៛'
                : '$' . number_format($totals['total'] / (float) $khrRate, 2);
    }
    $groups = collect($items)->map(fn($it, $k) => $it + ['_i' => $k])->groupBy('product_id');
    $added = collect($items)->groupBy('product_id')->map(fn($r) => $r->sum('quantity'));
    $missing = array_filter([
        !$supplier_id ? __('Choose a supplier') : null,
        !$location_id ? __('Choose a stock location') : null,
        empty($items) ? __('Add at least one product') : null,
        (float) $khrRate <= 0 ? __('Enter the exchange rate') : null,
    ]);
    $err = 'mt-1 text-xs text-rose-500';
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <x-busy target="save" />

    {{-- plain CSS, so heights and columns do not depend on a Tailwind rebuild --}}
    <style>
        .po-box {
            container-type: inline-size;
        }

        .po-scroll {
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .po-line {
            border: 1px solid rgba(148, 163, 184, .2);
        }

        .po-soft {
            background: rgba(148, 163, 184, .1);
        }

        .po-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .625rem;
            align-items: center;
            padding: .75rem 1rem;
            border-top: 1px solid rgba(148, 163, 184, .16);
        }

        .po-name {
            grid-column: 1 / -1;
        }

        .po-head {
            display: none;
        }

        .po-label {
            display: block;
            font-size: .6875rem;
            opacity: .6;
        }

        @container (min-width: 38rem)

            {

            .po-row,
            .po-head {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 8rem 6.5rem 5.5rem 6rem 2.25rem;
                gap: .625rem;
            }

            .po-head {
                padding: .375rem 1rem;
                font-size: .6875rem;
                opacity: .6;
            }

            .po-name {
                grid-column: auto;
            }

            .po-label {
                display: none;
            }
        }
    </style>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-sm text-rose-600">
            <b>{{ __('Please fix these before saving:') }}</b>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ __($message) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Choose a supplier, add products, then save.') }}</p>
        <a href="{{ route('admin.purchase-orders') }}" wire:navigate x-data="{ going: false }" @click="going = true"
            class="pf-btn-soft ring-1 ring-slate-200 dark:ring-white/10">
            <i class="bi bi-arrow-left" x-show="! going"></i>
            <span x-show="going" x-cloak class="{{ $spinner }}"></span>
            {{ __('Back') }}
        </a>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-5">
            <section class="pf-card space-y-4">
                <h2 class="pf-title">{{ __('Supplier and location') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="pf-label">{{ __('Supplier') }} <span class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model.live="supplier_id" :options="$this->suppliers" :placeholder="__('Select supplier')" />
                        @error('supplier_id')
                            <p class="{{ $err }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="pf-label">{{ __('Stock location') }} <span class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model.live="location_id" :options="$this->locations" :placeholder="__('Select location')" />
                        @error('location_id')
                            <p class="{{ $err }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="pf-card space-y-3">
                <h2 class="pf-title">{{ __('Add products') }}</h2>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                    @keydown.escape="open = false">
                    <i class="bi bi-search pointer-events-none absolute left-3.5 top-3 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="productSearch"
                        wire:keydown.enter.prevent="scan" @focus="open = true" @click="open = true" @input="open = true"
                        autocomplete="off" class="pf-input w-full pl-10 pr-10"
                        placeholder="{{ __('Click to choose, type to search, or scan') }}">
                    <span wire:loading wire:target="productSearch,scan,openPicker"
                        class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>

                    <ul x-show="open" x-cloak style="display: none; max-height: 20rem"
                        class="po-line po-scroll absolute left-0 right-0 z-30 mt-1 rounded-xl bg-white p-2 shadow-lg dark:bg-slate-900">
                        @forelse ($this->productResults as $product)
                            @php
                                $photo = $this->image($product);
                                $count = $added[(string) $product->id] ?? 0;
                            @endphp
                            <li wire:key="p-{{ $product->id }}">
                                <button type="button" @click="open = false"
                                    wire:click="openPicker('{{ $product->id }}')"
                                    class="flex w-full items-center gap-3 rounded-lg p-2 text-left hover:bg-indigo-500/10">
                                    <span
                                        class="po-soft flex shrink-0 items-center justify-center overflow-hidden rounded-lg text-slate-400"
                                        style="width: 2.75rem; height: 2.75rem">
                                        @if ($photo)
                                            <img src="{{ $photo }}" alt="" loading="lazy"
                                                class="h-full w-full object-cover">
                                        @else
                                            <i class="bi bi-box-seam"></i>
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $product->name_en }}</span>
                                        @if ($product->has_serial)
                                            <span class="text-xs text-amber-500"><i class="bi bi-upc-scan"></i>
                                                {{ __('Serial') }}</span>
                                        @endif
                                    </span>
                                    @if ($count)
                                        <span class="text-xs font-bold text-indigo-600">{{ $count }}
                                            {{ __('added') }}</span>
                                    @else
                                        <i class="bi bi-plus-circle text-lg text-indigo-500"></i>
                                    @endif
                                </button>
                            </li>
                        @empty
                            <li class="py-4 text-center text-sm text-slate-400">{{ __('No products found.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </section>

            <section class="pf-card po-box space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="pf-title">{{ __('Your order') }}</h2>
                    <span class="po-soft rounded-full px-3 py-1 text-sm font-semibold tabular-nums text-slate-500">
                        {{ collect($items)->sum(fn($i) => (int) $i['quantity']) }} {{ __('units') }}
                    </span>
                </div>
                @error('items')
                    <p class="{{ $err }}">{{ __($message) }}</p>
                @enderror

                @if ($groups->isEmpty())
                    <p
                        class="rounded-2xl border-2 border-dashed border-slate-200 py-10 text-center text-sm text-slate-400 dark:border-white/10">
                        <i
                            class="bi bi-cart mb-2 block text-3xl"></i>{{ __('Search above, then click a product to add it.') }}
                    </p>
                @else
                    <div class="po-scroll space-y-3" style="max-height: 34rem">
                        @foreach ($groups as $pid => $rows)
                            @php
                                $first = $rows->first();
                                $lineTotal = fn($i) => (float) $i['quantity'] * (float) $i['unit_cost'] -
                                    (float) $i['discount_amount'];
                            @endphp
                            <div wire:key="g-{{ $pid }}" x-data="{ open: true, cost: '' }"
                                class="po-line overflow-hidden" style="flex-shrink: 0; border-radius: 1.25rem">
                                <div class="po-soft flex items-center gap-3 p-3">
                                    <button type="button" @click="open = ! open" :aria-expanded="open"
                                        class="flex min-w-0 flex-1 items-center gap-3 text-left">
                                        @if ($first['image'])
                                            <img src="{{ $first['image'] }}" alt=""
                                                class="shrink-0 object-cover"
                                                style="width: 3.25rem; height: 3.25rem; border-radius: .875rem">
                                        @else
                                            <i class="bi bi-box-seam text-2xl text-slate-400"></i>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-bold text-slate-900 dark:text-white">{{ $first['product_name'] }}</span>
                                            <span class="block text-xs text-slate-500">{{ $rows->count() }}
                                                {{ __('variations') }},
                                                {{ $rows->sum(fn($i) => (int) $i['quantity']) }}
                                                {{ __('units') }}</span>
                                            @if ($first['has_serial'] ?? false)
                                                <span class="block text-xs font-semibold text-amber-500"><i
                                                        class="bi bi-upc-scan"></i>
                                                    {{ __('Serial number needed when receiving') }}</span>
                                            @endif
                                        </span>
                                        <b
                                            class="shrink-0 tabular-nums text-slate-900 dark:text-white">{{ $money($rows->sum($lineTotal)) }}</b>
                                        <i class="bi shrink-0 text-slate-400"
                                            :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                                    </button>
                                </div>

                                <div x-show="open">
                                    <div class="flex flex-wrap items-center gap-2 px-3 py-2">
                                        <button type="button" wire:click="openPicker('{{ $pid }}')"
                                            class="pf-btn-soft !py-1.5 !text-xs">
                                            <i class="bi bi-plus-lg"></i> {{ __('Add sizes') }}</button>
                                        <button type="button" wire:click="removeProduct('{{ $pid }}')"
                                            wire:confirm="{{ __('Remove this product?') }}"
                                            class="pf-btn-soft !py-1.5 !text-xs text-rose-500">
                                            <i class="bi bi-trash3"></i> {{ __('Remove') }}</button>
                                        @if ($rows->count() > 1)
                                            <span class="ml-auto flex items-center gap-2">
                                                <input type="number" min="0" step="any" x-model="cost"
                                                    @keydown.enter.prevent="$wire.applyCost('{{ $pid }}', cost); cost = ''"
                                                    placeholder="{{ __('Cost for all') }}"
                                                    class="pf-input !py-1.5 !text-xs" style="width: 8rem">
                                                <button type="button"
                                                    @click="$wire.applyCost('{{ $pid }}', cost); cost = ''"
                                                    class="pf-btn-soft !py-1.5 !text-xs">{{ __('Apply') }}</button>
                                            </span>
                                        @endif
                                    </div>

                                    @foreach ($rows->groupBy(fn($i) => $i['color'] ?? '') as $color => $sizes)
                                        <div wire:key="gc-{{ $pid }}-{{ md5($color) }}">
                                            @if ($color !== '')
                                                <div class="flex items-center gap-2 px-4 py-2"
                                                    style="border-top: 1px solid rgba(148, 163, 184, .16)">
                                                    @if ($sizes->first()['image'])
                                                        <img src="{{ $sizes->first()['image'] }}" alt=""
                                                            class="object-cover"
                                                            style="width: 1.75rem; height: 1.75rem; border-radius: 999px">
                                                    @endif
                                                    <b
                                                        class="mr-auto text-sm text-slate-900 dark:text-white">{{ $color }}</b>
                                                    <span class="text-xs tabular-nums text-slate-500">
                                                        {{ $sizes->sum(fn($i) => (int) $i['quantity']) }}
                                                        {{ __('units') }},
                                                        {{ $money($sizes->sum($lineTotal)) }}</span>
                                                </div>
                                            @endif
                                            <div class="po-head">
                                                <span>{{ __('Size') }}</span><span>{{ __('Qty') }}</span><span>{{ __('Unit cost') }}</span>
                                                <span>{{ __('Discount') }}</span><span
                                                    class="text-right">{{ __('Total') }}</span><span></span>
                                            </div>
                                            @foreach ($sizes as $item)
                                                @php $i = $item['_i']; @endphp
                                                <div wire:key="i-{{ $item['variant_id'] }}" class="po-row">
                                                    <p class="po-name truncate text-sm font-bold text-slate-900 dark:text-white"
                                                        title="{{ $item['sku'] }}">
                                                        {{ $item['size'] ?? '' ?: ($item['option'] ?: __('Standard')) }}
                                                    </p>
                                                    <div>
                                                        <span class="po-label">{{ __('Qty') }}</span>
                                                        <div class="po-soft flex items-center justify-between"
                                                            style="border-radius: .75rem">
                                                            <button type="button"
                                                                wire:click="changeQty({{ $i }}, -1)"
                                                                aria-label="-" class="px-3 py-2">−</button>
                                                            <input type="number" min="1"
                                                                wire:model.live.debounce.400ms="items.{{ $i }}.quantity"
                                                                aria-label="{{ __('Qty') }}"
                                                                class="min-w-0 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 dark:text-white"
                                                                style="width: 3rem">
                                                            <button type="button"
                                                                wire:click="changeQty({{ $i }}, 1)"
                                                                aria-label="+" class="px-3 py-2">+</button>
                                                        </div>
                                                    </div>
                                                    <label><span class="po-label">{{ __('Unit cost') }}</span>
                                                        <input type="number" min="0" step="any"
                                                            wire:model.blur="items.{{ $i }}.unit_cost"
                                                            class="pf-input w-full !py-2 text-right"></label>
                                                    <label><span class="po-label">{{ __('Discount') }}</span>
                                                        <input type="number" min="0" step="any"
                                                            wire:model.blur="items.{{ $i }}.discount_amount"
                                                            class="pf-input w-full !py-2 text-right"></label>
                                                    <p
                                                        class="text-right text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                                        {{ $money($lineTotal($item)) }}</p>
                                                    <button type="button"
                                                        wire:click="removeItem({{ $i }})"
                                                        wire:confirm="{{ __('Remove this item?') }}"
                                                        aria-label="{{ __('Remove') }}"
                                                        class="pf-icon-btn justify-self-end text-rose-500"><i
                                                            class="bi bi-x-lg"></i></button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="pf-card space-y-3">
                <h2 class="pf-title">{{ __('Note') }}</h2>
                <x-rich-editor model="note" :placeholder="__('Write a note…')" />
                @error('note')
                    <p class="{{ $err }}">{{ __($message) }}</p>
                @enderror
            </section>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-20">
            <section class="pf-card space-y-3">
                <h2 class="pf-title">{{ __('Currency') }}</h2>
                <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                    @foreach (['USD' => 'USD $', 'KHR' => 'KHR ៛'] as $code => $text)
                        <button type="button" wire:click="setCurrency('{{ $code }}')"
                            wire:loading.attr="disabled" wire:target="setCurrency"
                            aria-pressed="{{ $currency === $code ? 'true' : 'false' }}"
                            class="rounded-lg py-2 text-sm font-semibold {{ $currency === $code ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500' }}">
                            <span wire:loading wire:target="setCurrency('{{ $code }}')"
                                class="{{ $spinner }}"></span>
                            {{ $text }}</button>
                    @endforeach
                </div>
                <label class="block">
                    <span class="pf-label">{{ __('1 USD = how many KHR') }}</span>
                    <input type="number" min="0" step="any" wire:model.blur="khrRate" class="pf-input">
                </label>
                @php $saved = $this->latestRate(); @endphp
                @if ($saved)
                    <p class="text-xs text-slate-500">{{ __('Saved rate') }}:
                        {{ number_format((float) $saved->usd_to_khr) }} ៛
                        ({{ $saved->effective_date?->format('d M Y') }})
                        @if (abs((float) $saved->usd_to_khr - (float) $khrRate) >= 0.005)
                            <button type="button" wire:click="useSavedRate"
                                class="ml-1 font-semibold text-indigo-600">{{ __('Use it') }}</button>
                        @endif
                    </p>
                @endif
                @error('khrRate')
                    <p class="{{ $err }}">{{ __($message) }}</p>
                @enderror
                @if ($khrRate === '')
                    <p class="text-xs text-amber-600">{{ __('No exchange rate saved yet. Type it here.') }}</p>
                @endif
            </section>

            <section class="pf-card space-y-3">
                <h2 class="pf-title">{{ __('Invoice') }}</h2>
                <input type="text" wire:model="supplier_invoice_no"
                    placeholder="{{ __('Supplier invoice no.') }}" class="pf-input">
                <label
                    class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-slate-200 p-3 text-sm text-slate-600 hover:border-indigo-500 dark:border-white/15 dark:text-slate-300">
                    <i class="bi bi-paperclip text-lg text-indigo-500"></i>
                    <span class="min-w-0 flex-1 truncate">{{ $invoiceName ?? __('Attach PDF or photo') }}</span>
                    <span wire:loading wire:target="invoiceFile" class="{{ $spinner }} text-indigo-500"></span>
                    <input type="file" wire:model="invoiceFile" accept=".pdf,image/jpeg,image/png,image/webp"
                        class="sr-only">
                </label>
                @if ($invoiceName)
                    <button type="button" wire:click="clearInvoiceFile"
                        class="text-xs font-semibold text-rose-500">{{ __('Remove') }}</button>
                @endif
                @error('invoiceFile')
                    <p class="{{ $err }}">{{ __($message) }}</p>
                @enderror
            </section>

            <section class="pf-card space-y-3">
                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <span class="pf-label">{{ __('Discount') }}</span>
                        <div class="flex gap-1 rounded-lg bg-slate-100 p-0.5 dark:bg-white/10">
                            @foreach (['fixed' => $currency === 'KHR' ? '៛' : '$', 'percent' => '%'] as $type => $symbol)
                                <button type="button" wire:click="$set('discount_type', '{{ $type }}')"
                                    aria-pressed="{{ $discount_type === $type ? 'true' : 'false' }}"
                                    title="{{ $type === 'fixed' ? __('Fixed amount') : __('Percent') }}"
                                    class="rounded-md px-3 py-1 text-xs font-bold {{ $discount_type === $type ? 'bg-indigo-600 text-white' : 'text-slate-500' }}">{{ $symbol }}</button>
                            @endforeach
                        </div>
                    </div>
                    <input type="number" min="0" step="any"
                        @if ($discount_type === 'percent') max="100" @endif
                        wire:model.live.debounce.400ms="discount_value" placeholder="0" class="pf-input">
                    @error('discount_value')
                        <p class="{{ $err }}">{{ __($message) }}</p>
                    @enderror
                </div>
                <label class="block">
                    <span class="pf-label">{{ __('Tax') }}</span>
                    <select wire:model.live="tax_id" class="pf-input">
                        <option value="">{{ __('No tax') }}</option>
                        @foreach ($this->taxes as $tax)
                            <option value="{{ $tax->id }}">
                                {{ app()->getLocale() === 'km' && $tax->name_kh ? $tax->name_kh : $tax->name_en }}
                                ({{ (float) $tax->rate }}%)
                            </option>
                        @endforeach
                    </select>
                    @error('tax_id')
                        <p class="{{ $err }}">{{ __($message) }}</p>
                    @enderror
                </label>
                @if ($purchaseId && !$tax_id && (float) $tax_amount > 0)
                    <p class="text-xs text-amber-600">
                        {{ __('This draft had a manual tax of :amount. Select a tax before saving.', ['amount' => $money($tax_amount)]) }}
                    </p>
                @endif
                @if ($totals['error'])
                    <p class="text-sm text-rose-600">{{ __($totals['error']) }}</p>
                @else
                    <div class="border-t border-slate-100 pt-3 dark:border-white/10">
                        <p class="flex justify-between text-sm text-slate-500">
                            <span>{{ __('Subtotal') }}</span><span>{{ $money($totals['subtotal']) }}</span>
                        </p>
                        @if ($totals['discount'] > 0)
                            <p class="flex justify-between text-sm text-rose-500">
                                <span>{{ __('Discount') }} @if ($discount_type === 'percent')
                                        ({{ (float) $discount_value }}%)
                                    @endif
                                </span>
                                <span>−{{ $money($totals['discount']) }}</span>
                            </p>
                        @endif
                        @if ($totals['tax'] > 0)
                            <p class="flex justify-between text-sm text-slate-500">
                                <span>{{ __('Tax') }}
                                    ({{ $totals['tax_rate'] }}%)</span><span>+{{ $money($totals['tax']) }}</span>
                            </p>
                        @endif
                        <p class="flex justify-between text-xl font-bold text-slate-900 dark:text-white">
                            <span>{{ __('Total') }}</span><span
                                class="tabular-nums">{{ $money($totals['total']) }}</span>
                        </p>
                        @if ($other)
                            <p class="text-right text-xs text-slate-400">≈ {{ $other }}</p>
                        @endif
                    </div>
                @endif

                @if ($missing)
                    <ul class="space-y-1 text-sm text-amber-600">
                        @foreach ($missing as $step)
                            <li><i class="bi bi-circle"></i> {{ $step }}</li>
                        @endforeach
                    </ul>
                @endif
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,invoiceFile"
                    class="pf-btn w-full">
                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                    <span wire:loading wire:target="save" class="{{ $spinner }}"></span>
                    {{ __('Save draft') }}
                </button>
            </section>
        </aside>
    </div>

    {{-- Phone save bar --}}
    @if (!empty($items))
        <div
            class="po-line sticky bottom-0 z-20 flex items-center justify-between gap-3 rounded-2xl bg-white p-3 shadow-lg dark:bg-slate-900 lg:hidden">
            <span>
                <span class="block text-xs text-slate-500">{{ __('Total') }}</span>
                <b class="text-lg tabular-nums text-slate-900 dark:text-white">{{ $money($totals['total']) }}</b>
            </span>
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,invoiceFile"
                class="pf-btn">{{ __('Save draft') }}</button>
        </div>
    @endif

    @if ($pickerId && $this->pickerProduct)
        @include('livewire.admin.purchase.partials.product-picker')
    @endif
</div>
