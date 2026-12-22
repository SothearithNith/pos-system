@php
    $plain = 'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $box = 'rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $ap = $this->activeProduct;
    $avail = $this->available;
    $totalUnits = collect($items)->sum(fn($i) => (int) $i['qty']);
@endphp

@teleport('body')
<div class="fixed inset-0 z-[65] flex items-start justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4" wire:key="modal-form"
    @keydown.escape.window="$wire.closeForm()">
    <form wire:submit="save" role="dialog" aria-modal="true"
        class="flex h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-slate-50 shadow-2xl dark:bg-slate-950">

        <div class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25"><i class="bi bi-arrow-left-right"></i></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-base font-bold tracking-tight {{ $strong }}">{{ $editingId ? __('Edit transfer') : __('New transfer') }}</h2>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ __('Choose the locations, then add the products to move.') }}</p>
            </div>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 text-sm">
            {{-- Locations --}}
            <div class="{{ $box }} relative z-20 space-y-3">
                <div class="grid items-center gap-3 sm:grid-cols-[1fr_auto_1fr]">
                    <div wire:key="form-from">
                        <x-searchable-select wire:model.live="formFrom" :options="$this->locations" :placeholder="__('From (source)') . ' *'" />
                        @error('formFrom') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                    <i class="bi bi-arrow-right hidden text-center text-slate-400 sm:block"></i>
                    <div wire:key="form-to-{{ $formFrom }}">
                        <x-searchable-select wire:model="formTo" :options="$this->locations->where('id', '!=', $formFrom)->values()" :placeholder="__('To (destination)') . ' *'" />
                        @error('formTo') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </div>
                <input type="text" wire:model="formNote" class="{{ $input }}" placeholder="{{ __('Note') }}">
                @error('formNote') <p class="{{ $err }}">{{ $message }}</p> @enderror
            </div>

            {{-- Product picker --}}
            <div class="{{ $box }} space-y-3">
                @if ($formFrom === '')
                    <p class="text-center text-xs text-amber-600 dark:text-amber-300"><i class="bi bi-info-circle"></i> {{ __('Select the source location first.') }}</p>
                @elseif (! $ap)
                    <input type="search" wire:model.live.debounce.300ms="productSearch" @keydown.enter.prevent="$wire.addByCode()"
                        class="{{ $input }}" placeholder="{{ __('Scan barcode or search product…') }}">
                    <div class="max-h-56 overflow-y-auto">
                        @forelse ($this->productResults as $pr)
                            <button type="button" wire:key="pr-{{ $pr['id'] }}" wire:click="selectProduct('{{ $pr['id'] }}')"
                                class="flex w-full items-center gap-3 rounded-xl p-2 text-left hover:bg-indigo-50 dark:hover:bg-white/5">
                                {!! $pthumb($pr['image'], $pr['name'], 'h-10 w-10') !!}
                                <span class="min-w-0 flex-1 truncate font-semibold {{ $strong }}">{{ $pr['name'] }}</span>
                                @if ($pr['added']) <span class="text-xs font-bold text-emerald-600"><i class="bi bi-check2"></i> {{ $pr['added'] }}</span> @endif
                                <i class="bi bi-chevron-right text-slate-400"></i>
                            </button>
                        @empty
                            <p class="py-4 text-center text-xs text-slate-400">{{ __('No products found') }}</p>
                        @endforelse
                    </div>
                @else
                    @php $variants = $this->variantResults; @endphp
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="clearProduct" class="{{ $plain }}" aria-label="{{ __('Change') }}"><i class="bi bi-arrow-left"></i></button>
                        <p class="min-w-0 flex-1 truncate font-bold {{ $strong }}">{{ $ap->name_en }}</p>
                        <button type="button" wire:click="addAllVariants" class="{{ $plain }}"><i class="bi bi-check2-all"></i> {{ __('Add all in stock') }}</button>
                    </div>
                    <input type="search" wire:model.live.debounce.250ms="variantSearch" @keydown.enter.prevent class="{{ $input }}" placeholder="{{ __('Filter by SKU, barcode, color or size…') }}">
                    <div class="grid max-h-56 grid-cols-2 gap-2 overflow-y-auto p-0.5 lg:grid-cols-4">
                        @forelse ($variants as $v)
                            @php $out = $v['available'] < 1; @endphp
                            <button type="button" wire:key="v-{{ $v['variant_id'] }}" wire:click="toggleVariant('{{ $v['variant_id'] }}')" @disabled($out && ! $v['added'])
                                class="flex items-center gap-2 rounded-xl p-2 text-left ring-1 transition {{ $v['added'] ? 'bg-emerald-50 ring-emerald-400 dark:bg-emerald-500/10' : 'ring-slate-200 hover:ring-indigo-400 dark:ring-white/10' }} {{ $out && ! $v['added'] ? 'cursor-not-allowed opacity-50' : '' }}">
                                {!! $pthumb($v['image'], $v['name'], 'h-10 w-10') !!}
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1 text-xs font-bold {{ $strong }}">{!! $swatch($v['color_code']) !!}<span class="truncate">{{ $v['meta'] ?: $v['sku'] }}</span></span>
                                    <span class="text-[11px] {{ $out ? 'text-rose-500' : 'text-slate-400' }}">{{ $out ? __('Out of stock') : __('Available') . ' ' . $num($v['available']) }}</span>
                                </span>
                                <i class="bi {{ $v['added'] ? 'bi-check-circle-fill text-emerald-500' : ($out ? 'bi-slash-circle text-slate-300' : 'bi-plus-circle text-slate-400') }}"></i>
                            </button>
                        @empty
                            <p class="col-span-full py-4 text-center text-xs text-slate-400">{{ __('No variants match.') }}</p>
                        @endforelse
                    </div>
                @endif
            </div>

            {{-- Quantities --}}
            @error('items') <p class="{{ $err }}">{{ $message }}</p> @enderror
            @forelse (collect($items)->groupBy('product_id') as $pid => $lines)
                <div wire:key="group-{{ $pid }}" class="{{ $box }}">
                    <div class="flex items-center gap-3">
                        {!! $pthumb($lines->first()['product_image'], $lines->first()['product_name'], 'h-10 w-10') !!}
                        <p class="min-w-0 flex-1 truncate font-bold {{ $strong }}">{{ $lines->first()['product_name'] }}</p>
                        <button type="button" wire:click="askRemoveProduct('{{ $pid }}')" class="{{ $plain }}" aria-label="{{ __('Remove') }}"><i class="bi bi-trash3"></i></button>
                    </div>

                    @foreach ($lines as $item)
                        @php $id = $item['variant_id']; $av = $avail[$id] ?? 0; @endphp
                        <div wire:key="item-{{ $id }}" class="mt-3 border-t border-slate-100 pt-3 dark:border-white/10"
                            x-data="{
                                av: {{ $av }},
                                get q() { return Number($wire.items?.['{{ $id }}']?.qty || 0) },
                                step(by) { $wire.set('items.{{ $id }}.qty', String(Math.min(this.av, Math.max(1, this.q + by))), false) },
                            }">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="min-w-[8rem] flex-1">
                                    <p class="flex items-center gap-1.5 font-semibold {{ $strong }}">{!! $swatch($item['color_code']) !!}{{ $item['meta'] ?: $item['sku'] }}</p>
                                    <p class="text-[11px]" :class="q > av ? 'font-semibold text-rose-600' : 'text-slate-400'">
                                        {{ __('Available at source') }}: <b>{{ $num($av) }}</b>
                                        <span x-show="q > av" x-cloak>· {{ __('reduce the quantity') }}</span>
                                    </p>
                                </div>
                                <button type="button" @click="step(-1)" class="{{ $plain }} h-10 w-10">−</button>
                                <input type="number" min="1" inputmode="numeric" wire:model.blur="items.{{ $id }}.qty" @focus="$el.select()" @keydown.enter.prevent="$el.blur()"
                                    aria-label="{{ __('Qty') }}" class="{{ $input }} !w-20 text-center font-bold">
                                <button type="button" @click="step(1)" class="{{ $plain }} h-10 w-10">+</button>
                                <button type="button" wire:click="removeVariant('{{ $id }}')" class="{{ $plain }} h-10 w-10 hover:!text-rose-600" aria-label="{{ __('Remove') }}"><i class="bi bi-x-lg"></i></button>
                            </div>
                            @foreach ($errors->get("items.$id.*") as $messages) <p class="{{ $err }}">{{ $messages[0] }}</p> @endforeach
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="rounded-2xl border-2 border-dashed border-slate-200 py-10 text-center text-xs text-slate-400 dark:border-white/10">
                    <i class="bi bi-box-seam text-2xl"></i>
                    <p class="mt-2">{{ __('No products added yet.') }}</p>
                </div>
            @endforelse
        </div>

        <footer class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-3 dark:border-white/10 dark:bg-slate-900">
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ count($items) }} {{ __('items') }} · {{ __('Total units') }} <b class="{{ $strong }}">{{ $num($totalUnits) }}</b></p>
            <div class="flex gap-2">
                <button type="button" wire:click="closeForm" class="{{ $plain }}">{{ __('Close') }}</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="{{ $primary }}">
                    <i class="bi bi-check2-circle"></i> {{ $editingId ? __('Save changes') : __('Create transfer') }}
                </button>
            </div>
        </footer>
    </form>
</div>
@endteleport
