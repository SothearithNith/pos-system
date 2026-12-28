@php
    $used = collect($comboItems)->flatMap(fn($l) => array_column($l['options'], 'variant_id'))->all();
    $value = collect($comboItems)->sum(fn($l) => max(array_column($l['options'], 'price')) * (int) $l['quantity']);
    $sellable = collect($comboItems)
        ->map(
            fn($l) => intdiv(
                (int) collect($l['options'])->sum(fn($o) => $setStock[$o['variant_id']] ?? 0),
                max(1, (int) $l['quantity']),
            ),
        )
        ->min();
@endphp

<section class="{{ $card }} space-y-5">
    <div>
        <h2 class="{{ $title }}">{{ __('What is in the set?') }}</h2>
        <p class="text-xs text-slate-500">
            {{ __('A line with one item is fixed. A line with several items lets the customer choose at the sale.') }}
        </p>
    </div>

    @foreach ($comboItems as $index => $line)
        @php
            $choose = count($line['options']) > 1;
            $adding = $choiceLine === $index;
        @endphp
        <div wire:key="line-{{ $index }}-{{ $line['options'][0]['variant_id'] }}"
            class="space-y-3 rounded-xl p-3 ring-1 {{ $adding ? 'ring-2 ring-indigo-500' : 'ring-slate-200 dark:ring-white/10' }}">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $choose ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">{{ $choose ? __('Customer chooses') : __('Fixed') }}</span>
                <label class="ml-auto flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    {{ __('Quantity') }}
                    <input type="number" min="1" wire:model.live="comboItems.{{ $index }}.quantity"
                        class="{{ $input }} !w-20 text-center">
                </label>
                <button type="button" wire:click="removeComboItem({{ $index }})"
                    aria-label="{{ __('Remove') }}" class="pf-icon-btn"><i class="bi bi-trash3"></i></button>
            </div>
            @if ($choose)
                <input type="text" wire:model="comboItems.{{ $index }}.name"
                    placeholder="{{ __('Name this choice, e.g. Drink or Green shirt') }}" class="{{ $input }}">
            @endif
            <div class="flex flex-wrap gap-2">
                @foreach ($line['options'] as $option)
                    <span wire:key="opt-{{ $option['variant_id'] }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 py-1 pl-2.5 pr-1 text-xs font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">
                        {{ $option['label'] }}
                        <button type="button"
                            wire:click="removeComboOption({{ $index }}, '{{ $option['variant_id'] }}')"
                            aria-label="{{ __('Remove') }}" class="px-1 text-slate-400 hover:text-rose-600"><i
                                class="bi bi-x-lg"></i></button>
                    </span>
                @endforeach
            </div>
            <button type="button" wire:click="chooseInto({{ $adding ? 'null' : $index }})"
                class="text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                <i class="bi {{ $adding ? 'bi-check-lg' : 'bi-plus-lg' }}"></i>
                {{ $adding ? __('Done adding choices') : __('Add another choice') }}
            </button>
        </div>
    @endforeach

    @if ($noClient)
        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
            {{ __('Select a client first.') }}</p>
    @else
        <div>
            <p class="{{ $label }}">
                {{ $choiceLine !== null ? __('Tap items to add as choices to the highlighted line') : __('Tap to add a new line') }}
            </p>
            <input type="search" wire:model.live.debounce.300ms="variantSearch"
                placeholder="{{ __('Search product name or SKU to add…') }}" class="{{ $input }}">
            <div
                class="mt-2 max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-xl ring-1 ring-slate-200 dark:divide-white/5 dark:ring-white/10">
                @forelse ($comboProducts as $cp)
                    <div wire:key="cp-{{ $cp->id }}" class="space-y-2 p-3">
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $cp->name_en }}</p>
                        @foreach ($cp->variants->groupBy(fn($v) => $v->color_id ?? 0) as $colorId => $same)
                            <div wire:key="cp-{{ $cp->id }}-{{ $colorId }}"
                                class="flex flex-wrap items-center gap-2">
                                @if ($same->count() > 1)
                                    <button type="button" wire:click="addComboSizes('{{ $same->first()->id }}')"
                                        class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                        {{ $same->first()->color?->name_en }} {{ __('any size') }}
                                    </button>
                                @endif
                                @foreach ($same as $v)
                                    <button type="button" wire:key="pick-{{ $v->id }}"
                                        wire:click="addComboItem('{{ $v->id }}')" @disabled(in_array($v->id, $used))
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 hover:ring-indigo-400 disabled:opacity-40 dark:text-slate-200 dark:ring-white/10">
                                        @if ($isHex($v->color?->code))
                                            <span class="h-3 w-3 rounded-full ring-1 ring-black/20"
                                                style="background-color: {{ $v->color->code }}"></span>
                                        @endif
                                        {{ collect([$v->color?->name_en, $v->size?->name_en])->filter()->implode(' / ') ?:__('Add') }}
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @empty
                    <p class="p-4 text-center text-xs text-slate-500">
                        {{ __('No active products with variants found.') }}</p>
                @endforelse
            </div>
        </div>
    @endif

    @if ($comboItems)
        <div
            class="flex flex-wrap justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 dark:bg-white/5 dark:text-slate-200">
            <span>{{ __('Items value:') }} ${{ number_format($value, 2) }}</span>
            <span
                class="{{ $sellable > 0 ? '' : 'text-rose-600' }}">{{ __(':count set(s) in stock', ['count' => $sellable]) }}</span>
        </div>
    @endif

    @error('comboItems')
        <p class="{{ $error }}">{{ __($message) }}</p>
    @enderror
    @error('comboItems.*')
        <p class="{{ $error }}">{{ $message }}</p>
    @enderror
</section>
