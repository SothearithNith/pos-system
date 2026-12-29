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
    $err = 'mt-1 text-xs text-rose-500';
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <x-busy target="save" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Choose a supplier, add products, then save.') }}</p>
        <a href="{{ route('admin.purchase-orders') }}" wire:navigate x-data="{ going: false }" @click="going = true"
            class="pf-btn-soft ring-1 ring-slate-200 dark:ring-white/10"><i class="bi bi-arrow-left"
                x-show="! going"></i><span x-show="going" x-cloak class="{{ $spinner }}"></span>
            {{ __('Back') }}</a>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-5">
            <section class="pf-card space-y-4">
                <h2 class="pf-title">{{ __('Supplier and location') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="pf-label">{{ __('Supplier') }} <span class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model="supplier_id" :options="$this->suppliers" :placeholder="__('Select supplier')" />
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

            <section class="pf-card space-y-4">
                <h2 class="pf-title">{{ __('Add products') }}</h2>
                <div class="relative">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="productSearch"
                        wire:keydown.enter.prevent="scan" class="pf-input pl-10 pr-10"
                        placeholder="{{ __('Search name, or scan a barcode…') }}">
                    <span wire:loading wire:target="productSearch,scan"
                        class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
                </div>
                <div class="grid max-h-[22rem] grid-cols-2 gap-3 overflow-y-auto p-0.5 sm:grid-cols-3 xl:grid-cols-4">
                    @forelse ($this->productResults as $product)
                        @php
                            $photo = $this->image($product);
                            $count = $added[$product->id] ?? 0;
                        @endphp
                        <button type="button" wire:key="p-{{ $product->id }}"
                            wire:click="openPicker('{{ $product->id }}')" wire:loading.attr="disabled"
                            wire:target="openPicker"
                            class="relative overflow-hidden rounded-xl text-left ring-1 transition hover:ring-2 hover:ring-indigo-500 {{ $count ? 'ring-2 ring-indigo-500' : 'ring-slate-200 dark:ring-white/10' }}">
                            <span
                                class="flex aspect-square items-center justify-center bg-slate-50 text-2xl text-slate-300 dark:bg-white/5">
                                @if ($photo)
                                    <img src="{{ $photo }}" alt="" loading="lazy"
                                    class="h-full w-full object-cover">@else<i class="bi bi-box-seam"></i>
                                @endif
                            </span>
                            <span wire:loading.flex wire:target="openPicker('{{ $product->id }}')"
                                class="absolute inset-0 items-center justify-center bg-white/70 text-indigo-600 dark:bg-slate-900/70"><span
                                    class="h-6 w-6 animate-spin rounded-full border-[3px] border-current border-t-transparent"></span></span>
                            <span
                                class="line-clamp-2 block p-2 text-xs font-semibold text-slate-900 dark:text-white">{{ $product->name_en }}</span>
                            @if ($count)
                                <span
                                    class="absolute right-2 top-2 rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-bold text-white">{{ $count }}</span>
                            @endif
                        </button>
                    @empty
                        <p class="col-span-full py-8 text-center text-sm text-slate-400">{{ __('No products found.') }}
                        </p>
                    @endforelse
                </div>
            </section>

            <section class="pf-card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="pf-title">{{ __('Your order') }}</h2>
                    <span
                        class="text-sm font-semibold tabular-nums text-slate-500">{{ collect($items)->sum(fn($i) => (int) $i['quantity']) }}
                        {{ __('units') }}</span>
                </div>
                @error('items')
                    <p class="{{ $err }}">{{ __($message) }}</p>
                @enderror

                @forelse ($groups as $pid => $rows)
                    <div wire:key="g-{{ $pid }}" x-data="{ cost: '' }"
                        class="rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                        <div
                            class="flex flex-wrap items-center gap-2 rounded-t-xl bg-slate-50 px-3 py-2 dark:bg-white/5">
                            <button type="button" wire:click="openPicker('{{ $pid }}')"
                                class="mr-auto text-left text-sm font-bold text-slate-900 hover:text-indigo-600 dark:text-white">
                                {{ $rows->first()['product_name'] }} <i class="bi bi-pencil ml-1 text-xs"></i>
                            </button>
                            @if ($rows->count() > 1)
                                <input type="number" min="0" step="any" x-model="cost"
                                    placeholder="{{ __('Cost for all') }}" class="pf-input !w-32 !py-1.5 !text-xs">
                                <button type="button" @click="$wire.applyCost('{{ $pid }}', cost); cost = ''"
                                    class="pf-btn-soft !py-1.5 !text-xs">{{ __('Apply') }}</button>
                            @endif
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($rows as $item)
                                @php $i = $item['_i']; @endphp
                                <div wire:key="i-{{ $item['variant_id'] }}" class="flex flex-wrap items-end gap-3 p-3">
                                    <div class="flex min-w-[10rem] flex-1 items-center gap-3 self-center">
                                        @if ($item['image'])
                                            <img src="{{ $item['image'] }}" alt=""
                                                class="h-10 w-10 rounded-lg object-cover">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ $item['option'] ?: __('Standard') }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ $item['sku'] }}</p>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="pf-label">{{ __('Qty') }}</span>
                                        <div class="flex items-center">
                                            <button type="button" wire:click="changeQty({{ $i }}, -1)"
                                                aria-label="-" class="pf-icon-btn">−</button>
                                            <input type="number" min="1"
                                                wire:model.live.debounce.400ms="items.{{ $i }}.quantity"
                                                class="pf-input !w-16 text-center">
                                            <button type="button" wire:click="changeQty({{ $i }}, 1)"
                                                aria-label="+" class="pf-icon-btn">+</button>
                                        </div>
                                    </div>
                                    <label><span class="pf-label">{{ __('Unit cost') }}</span><input type="number"
                                            min="0" step="any"
                                            wire:model.blur="items.{{ $i }}.unit_cost"
                                            class="pf-input !w-28 text-right"></label>
                                    <label><span class="pf-label">{{ __('Discount') }}</span><input type="number"
                                            min="0" step="any"
                                            wire:model.blur="items.{{ $i }}.discount_amount"
                                            class="pf-input !w-24 text-right"></label>
                                    <p
                                        class="w-24 self-center text-right text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $money((float) $item['quantity'] * (float) $item['unit_cost'] - (float) $item['discount_amount']) }}
                                    </p>
                                    <button type="button" wire:click="removeItem({{ $i }})"
                                        aria-label="{{ __('Remove') }}" class="pf-icon-btn"><i
                                            class="bi bi-trash3"></i></button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p
                        class="rounded-xl border-2 border-dashed border-slate-200 py-10 text-center text-sm text-slate-400 dark:border-white/10">
                        {{ __('Tap a product above to add it.') }}</p>
                @endforelse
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
                            class="rounded-lg py-2 text-sm font-semibold {{ $currency === $code ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500' }}"><span
                                wire:loading wire:target="setCurrency('{{ $code }}')"
                                class="{{ $spinner }}"></span> {{ $text }}</button>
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
                    <p class="{{ $err }}">{{ $message }}</p>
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
                <div class="grid grid-cols-2 gap-3">
                    <label><span class="pf-label">{{ __('Discount') }}</span><input type="number" min="0"
                            step="any" wire:model.blur="discount_amount" class="pf-input"></label>
                    <label><span class="pf-label">{{ __('Tax') }}</span><input type="number" min="0"
                            step="any" wire:model.blur="tax_amount" class="pf-input"></label>
                </div>
                @if ($totals['error'])
                    <p class="text-sm text-rose-600">{{ __($totals['error']) }}</p>
                @else
                    <div class="border-t border-slate-100 pt-3 dark:border-white/10">
                        <p class="flex justify-between text-sm text-slate-500">
                            <span>{{ __('Subtotal') }}</span><span>{{ $money($totals['subtotal']) }}</span></p>
                        <p class="flex justify-between text-xl font-bold text-slate-900 dark:text-white">
                            <span>{{ __('Total') }}</span><span
                                class="tabular-nums">{{ $money($totals['total']) }}</span></p>
                        @if ($other)
                            <p class="text-right text-xs text-slate-400">≈ {{ $other }}</p>
                        @endif
                    </div>
                @endif
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,invoiceFile"
                    class="pf-btn w-full"><i class="bi bi-check2-circle" wire:loading.remove
                        wire:target="save"></i><span wire:loading wire:target="save"
                        class="{{ $spinner }}"></span> {{ __('Save draft') }}</button>
            </section>
        </aside>
    </div>

    @if ($pickerId && $this->pickerProduct)
        @include('livewire.admin.purchase.partials.product-picker')
    @endif
</div>
