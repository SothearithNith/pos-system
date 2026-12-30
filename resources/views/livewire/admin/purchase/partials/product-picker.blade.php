@php
    $colors = $this->pickerVariants->groupBy(fn($v) => $v->color_id ?? 0);
@endphp

<x-sheet wire:key="picker-{{ $pickerId }}" close="closePicker" width="42rem" icon="bi-bag-plus" :title="$this->pickerProduct->name_en"
    :subtitle="__('Type how many of each you are buying.')">
    <form wire:submit="applyPicker" class="flex min-h-0 flex-1 flex-col text-slate-900 dark:text-white"
        x-data="{
            color: '{{ $colors->keys()->first() }}',
            count(ids) { return ids.reduce((sum, id) => sum + (parseInt($wire.pickerQty[id]) || 0), 0) },
            add(id, n) { $wire.pickerQty[id] = Math.max(0, (parseInt($wire.pickerQty[id]) || 0) + n) || '' },
            fill(ids, value) { ids.forEach(id => $wire.pickerQty[id] = Math.max(0, parseInt(value) || 0) || '') },
        }">
        @if ($colors->count() > 1)
            <div role="tablist" class="flex overflow-x-auto"
                style="flex-shrink: 0; gap: .75rem; padding: .25rem 1.5rem 1rem">
                @foreach ($colors as $colorId => $same)
                    @php $photo = $this->image($same->first()) ?: $this->image($this->pickerProduct); @endphp
                    <button type="button" role="tab" wire:key="tab-{{ $colorId }}"
                        @click="color = '{{ $colorId }}'" :aria-selected="color === '{{ $colorId }}'"
                        class="pk-tab pk-soft text-sm font-semibold">
                        @if ($photo)
                            <img src="{{ $photo }}" alt=""
                                style="width: 2rem; height: 2rem; border-radius: 999px; object-fit: cover">
                        @endif
                        <span>{{ $same->first()->color?->name_en ?? __('Standard') }}</span>
                        <span x-show="count(@js($same->pluck('id'))) > 0"
                            x-text="count(@js($same->pluck('id')))" style="background: #6366f1"
                            class="rounded-full px-2 text-xs font-bold text-white"></span>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            @foreach ($colors as $colorId => $same)
                <div wire:key="c-{{ $colorId }}" x-show="color === '{{ $colorId }}'" class="pk-list">
                    @if ($same->count() > 1)
                        <label class="pk-row pk-all pk-soft">
                            <span class="flex-1 text-sm font-semibold">{{ __('All sizes') }}</span>
                            <span class="pk-step"><input type="number" min="0" inputmode="numeric"
                                    placeholder="0" style="width: 8rem"
                                    @input="fill(@js($same->pluck('id')), $el.value)"
                                    @keydown.enter.prevent></span>
                        </label>
                    @endif

                    @foreach ($same as $v)
                        <div wire:key="q-{{ $v->id }}" class="pk-tile"
                            :style="parseInt($wire.pickerQty[@js($v->id)]) > 0 ?
                                'background: rgba(99, 102, 241, .14); border-color: #6366f1' : ''">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="truncate text-base font-bold">{{ $v->size?->name_en ?? __('Qty') }}</span>
                                <span class="truncate text-xs text-slate-500">{{ __('In stock') }}
                                    {{ $this->pickerStock[$v->id] ?? 0 }}</span>
                            </div>
                            <div class="pk-step">
                                <button type="button" @click="add(@js($v->id), -1)"
                                    aria-label="-">−</button>
                                <input type="number" min="0" inputmode="numeric"
                                    wire:model="pickerQty.{{ $v->id }}" @focus="$el.select()" placeholder="0"
                                    aria-label="{{ __('Qty') }} {{ $v->size?->name_en }}">
                                <button type="button" @click="add(@js($v->id), 1)"
                                    aria-label="+">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="pk-line flex items-center gap-3 border-t" style="flex-shrink: 0; padding: 1.25rem 1.5rem">
            <p class="mr-auto text-sm text-slate-500"><b class="text-xl tabular-nums text-slate-900 dark:text-white"
                    x-text="count(Object.keys($wire.pickerQty))"></b> {{ __('units') }}</p>
            <button type="submit" wire:loading.attr="disabled" wire:target="applyPicker" class="pf-btn"><i
                    class="bi bi-check2" wire:loading.remove wire:target="applyPicker"></i><span wire:loading
                    wire:target="applyPicker" class="{{ $spinner }}"></span> {{ __('Add to order') }}</button>
        </div>
    </form>
</x-sheet>
