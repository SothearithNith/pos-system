@php $newRows = $this->quickRows(); @endphp
<form wire:submit="createVariants">
    <div class="space-y-6 p-5">
        @foreach ([['q_color_ids', __('1. Tap the colors'), $this->colors], ['q_size_ids', __('2. Tap the sizes'), $this->sizes]] as [$field, $title, $options])
            <fieldset class="">
                <legend class="sr-only">{{ $title }}</legend>
                <p class="mb-3 text-sm font-bold text-slate-900 dark:text-white">{{ $title }} <span
                        class="text-xs font-normal text-slate-400">{{ __('(skip if none)') }}</span></p>
                <div class="flex flex-wrap gap-2">
                    @forelse ($options as $o)
                        @php $code = $o->getAttributes()['code'] ?? null; @endphp
                        <label wire:key="{{ $field }}-{{ $o->id }}" class="cursor-pointer">
                            <input type="checkbox" value="{{ $o->id }}" wire:model.live="{{ $field }}"
                                class="peer sr-only">
                            <span
                                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 peer-checked:bg-indigo-600 peer-checked:text-white peer-focus-visible:ring-2 dark:text-slate-200 dark:ring-white/10">
                                @if ($isHex($code))
                                    <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/20"
                                        style="background-color: {{ $code }}"></span>
                                @endif
                                {{ $o->name_en }}
                            </span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400">{{ __('Nothing added yet.') }}</p>
                    @endforelse
                </div>
            </fieldset>
        @endforeach

        <div class="">
            <p class="mb-3 text-sm font-bold text-slate-900 dark:text-white">3. {{ __('Price') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="q_price" class="{{ $label }}">{{ __('Selling price ($)') }} <span
                            class="text-rose-500">*</span></label>
                    <input id="q_price" type="number" step="0.01" min="0" wire:model="q_price"
                        class="{{ $input }}">
                    @error('q_price')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="q_cost" class="{{ $label }}">{{ __('Buy price ($)') }}</label>
                    <input id="q_cost" type="number" step="0.01" min="0" wire:model="q_cost"
                        class="{{ $input }}">
                    @error('q_cost')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <x-price-margin class="sm:col-span-2" price="$wire.q_price" cost="$wire.q_cost" set="q_price" />
            </div>
        </div>

        @if ($newRows)
            <div class="rounded-xl bg-indigo-50 p-4 dark:bg-indigo-500/10">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($newRows as $row)
                        <span
                            class="rounded-md bg-white px-2 py-1 text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ collect([$row['color']?->name_en, $row['size']?->name_en])->filter()->implode(' / ') ?:__('One version') }}</span>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">
                    {{ __('SKU is made automatically. Add a photo or barcode later with the edit button.') }}</p>
            </div>
        @else
            <p class="text-sm font-medium text-amber-600">
                {{ __('These variants already exist. Choose another color or size.') }}</p>
        @endif
    </div>
    <div class="pf-foot">
        <button type="button" wire:click="resetVariantForm" class="pf-btn-soft">{{ __('Cancel') }}</button>
        <button type="submit" wire:loading.attr="disabled" wire:target="createVariants,q_color_ids,q_size_ids"
            @disabled(!$newRows)
            class="pf-btn">{{ __('Create :count variant(s)', ['count' => count($newRows)]) }}</button>
    </div>
</form>
