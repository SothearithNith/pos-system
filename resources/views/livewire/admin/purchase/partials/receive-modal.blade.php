@php
    $items = $this->filteredReceiveItems();
    $ids = $items->pluck('id')->values()->all();
    $groups = $items->groupBy(fn($i) => ($i->variant?->product_id ?? 0) . '-' . ($i->variant?->color_id ?? 0));
    $manyProducts = $c->items->pluck('variant.product_id')->unique()->count() > 1;
    $ordered = (int) $c->items->sum('quantity');
    $got = (int) $c->items->sum('received_qty');
    $searching = trim($receiveItemSearch) !== '';
@endphp

<x-sheet wire:key="modal-receive" width="56rem" icon="bi-box-arrow-in-down" :title="__('Receive stock') . ' ' . $c->purchase_no" :subtitle="$c->supplier?->name_en . ', ' . $c->location?->name_en">
    <div style="flex-shrink: 0; padding: 0 1.5rem 1rem">
        <p class="mb-2 text-sm text-slate-500">{{ __('Enter how many arrived, then press Receive.') }}</p>
        <div class="mb-3 flex items-center gap-3 text-xs text-slate-500">
            <div class="pk-soft h-2 flex-1 overflow-hidden rounded-full">
                <div class="h-full rounded-full bg-emerald-500"
                    style="width: {{ $ordered ? min(100, round(($got / $ordered) * 100)) : 0 }}%"></div>
            </div>
            <span class="tabular-nums">{{ __('Received') }} {{ $got }} / {{ $ordered }},
                <b class="text-amber-500">{{ max(0, $ordered - $got) }} {{ __('still to come') }}</b></span>
        </div>
        <div class="flex flex-wrap gap-2">
            <input type="search" wire:model.live.debounce.200ms="receiveItemSearch"
                placeholder="{{ __('Search name, SKU or barcode…') }}" class="pf-input !w-auto min-w-[10rem] flex-1">
            <button type="button" wire:click="fillRemainingForMatching" class="pf-btn-soft">
                <i class="bi bi-check2-all" wire:loading.remove wire:target="fillRemainingForMatching"></i>
                <span wire:loading wire:target="fillRemainingForMatching" class="{{ $spinner }}"></span>
                {{ __('Everything arrived') }}</button>
            <button type="button" wire:click="clearReceiveQuantities" class="pf-btn-soft">
                <i class="bi bi-arrow-counterclockwise"></i> {{ __('Clear') }}</button>
        </div>
        @if ($searching)
            <p class="mt-2 text-xs font-semibold text-amber-500"><i class="bi bi-info-circle"></i>
                {{ __('Only the items shown below will be received. Clear the search to see all.') }}</p>
        @endif
        {{-- errors can be on a tab that is not open, so list them here too --}}
        @if ($errors->any())
            <div role="alert" class="mt-2 rounded-xl bg-rose-500/10 p-3 text-xs text-rose-500">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif
    </div>

    {{-- re-created when the search changes which rows are on screen --}}
    <div wire:key="rc-{{ md5(implode(',', $ids)) }}"
        class="flex min-h-0 flex-1 flex-col text-slate-900 dark:text-white" x-data="{
            tab: '{{ $groups->keys()->first() }}',
            count(ids) { return ids.reduce((sum, id) => sum + (parseInt($wire.receiveQty[id]) || 0), 0) },
            add(id, n, max) { $wire.receiveQty[id] = Math.min(max, Math.max(0, (parseInt($wire.receiveQty[id]) || 0) + n)) },
        }">
        @if ($groups->count() > 1)
            <div role="tablist" class="flex overflow-x-auto"
                style="flex-shrink: 0; gap: .75rem; padding: 0 1.5rem 1rem">
                @foreach ($groups as $key => $rows)
                    @php
                        $variant = $rows->first()->variant;
                        $photo = $this->variantImage($variant);
                        $complete = $rows->every(fn($i) => $i->received_qty >= $i->quantity);
                    @endphp
                    <button type="button" role="tab" wire:key="rtab-{{ $key }}"
                        @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                        class="pk-tab pk-soft text-sm font-semibold">
                        @if ($photo)
                            <img src="{{ $photo }}" alt=""
                                style="width: 2rem; height: 2rem; border-radius: 999px; object-fit: cover">
                        @endif
                        <span>{{ collect([$manyProducts ? $variant?->product?->name_en : null, $variant?->color?->name_en])->filter()->implode(', ') ?:__('Standard') }}</span>
                        @if ($complete)
                            <i class="bi bi-check-circle-fill text-emerald-500"></i>
                        @endif
                        <span x-show="count(@js($rows->pluck('id'))) > 0"
                            x-text="count(@js($rows->pluck('id')))" style="background: #6366f1"
                            class="rounded-full px-2 text-xs font-bold text-white"></span>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            @forelse ($groups as $key => $rows)
                <div wire:key="rg-{{ $key }}" x-show="tab === '{{ $key }}'" class="pk-list">
                    @foreach ($rows as $item)
                        @php
                            $left = max(0, (int) $item->quantity - (int) $item->received_qty);
                            $serial = (bool) $item->variant?->product?->has_serial;
                        @endphp
                        <div wire:key="receive-{{ $item->id }}"
                            class="pk-tile {{ $serial && $left > 0 ? 'pk-all' : '' }}"
                            :style="parseInt($wire.receiveQty[@js($item->id)]) > 0 ?
                                'background: rgba(99, 102, 241, .14); border-color: #6366f1' : ''">
                            <div>
                                <p class="truncate text-base font-bold">
                                    {{ $item->variant?->size?->name_en ?? __('Standard') }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $item->variant?->sku }}</p>
                                <p class="text-xs text-slate-500">{{ __('Ordered') }} {{ $item->quantity }},
                                    {{ __('received') }} {{ $item->received_qty }}</p>
                            </div>
                            @if ($left > 0 && $serial)
                                <p class="text-xs font-semibold text-amber-500"><i class="bi bi-upc-scan"></i>
                                    {{ __('Scan each serial number, one per line') }}</p>
                                <textarea rows="4" wire:model="receiveSerials.{{ $item->id }}" aria-label="{{ __('Serial numbers') }}"
                                    class="pf-input font-mono text-sm"
                                    @input="$wire.receiveQty[@js($item->id)] = $el.value.split('\n').filter(line => line.trim()).length"></textarea>
                                <p class="text-xs font-semibold"
                                    :class="(parseInt($wire.receiveQty[@js($item->id)]) || 0) >
                                    {{ $left }} ? 'text-rose-500' : 'text-slate-500'">
                                    <span x-text="parseInt($wire.receiveQty[@js($item->id)]) || 0"></span>
                                    / {{ $left }} {{ __('scanned') }}
                                </p>
                                @error("receiveSerials.{$item->id}")
                                    <p class="{{ $err }}">{{ $message }}</p>
                                @enderror
                            @elseif ($left > 0)
                                <div class="pk-step">
                                    <button type="button"
                                        @click="add(@js($item->id), -1, {{ $left }})"
                                        aria-label="-">−</button>
                                    <input type="number" min="0" max="{{ $left }}" inputmode="numeric"
                                        wire:model="receiveQty.{{ $item->id }}" @focus="$el.select()"
                                        @blur="if ($el.value === '') $wire.receiveQty[@js($item->id)] = 0"
                                        aria-label="{{ __('Qty') }} {{ $item->variant?->size?->name_en }}">
                                    <button type="button"
                                        @click="add(@js($item->id), 1, {{ $left }})"
                                        aria-label="+">+</button>
                                </div>
                                <button type="button"
                                    @click="$wire.receiveQty[@js($item->id)] = {{ $left }}"
                                    class="rounded-lg border border-indigo-500/40 py-1.5 text-xs font-bold text-indigo-500 hover:bg-indigo-500/10">
                                    {{ __('All') }} {{ $left }} {{ __('arrived') }}</button>
                            @else
                                <p class="py-2 text-center text-sm font-semibold text-emerald-500">
                                    <i class="bi bi-check-circle-fill"></i> {{ __('Complete') }}
                                </p>
                            @endif
                            @error("receiveQty.{$item->id}")
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @empty
                <p class="py-12 text-center text-sm text-slate-400">{{ __('No products found.') }}</p>
            @endforelse
        </div>

        <div class="pk-line flex items-center gap-3 border-t" style="flex-shrink: 0; padding: 1.25rem 1.5rem">
            <p class="mr-auto text-sm text-slate-500">{{ __('Receiving now') }}:
                <b class="text-xl tabular-nums text-slate-900 dark:text-white"
                    x-text="count(@js($ids))"></b>
                {{ __('units') }}
            </p>
            <button type="button" wire:click="closeModal" class="pf-btn-soft">{{ __('Cancel') }}</button>
            <button type="button" wire:click="receive" :disabled="count(@js($ids)) === 0"
                wire:loading.attr="disabled" wire:target="receive" class="pf-btn disabled:opacity-50">
                <i class="bi bi-check2-circle" wire:loading.remove wire:target="receive"></i>
                <span wire:loading wire:target="receive" class="{{ $spinner }}"></span>
                {{ __('Receive') }}</button>
        </div>
    </div>
</x-sheet>
