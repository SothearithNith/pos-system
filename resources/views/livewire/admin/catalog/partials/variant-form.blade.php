<form wire:submit="saveVariant">
    <div class="space-y-5 p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="{{ $label }}">{{ __('Color') }}</label>
                <x-searchable-select wire:model="v_color_id" :options="$this->colors" :placeholder="__('None')" />
            </div>
            <div>
                <label for="v_size" class="{{ $label }}">{{ __('Size') }}</label>
                <select id="v_size" wire:model.live="v_size_ids.0" class="{{ $input }}">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($this->sizes as $s)
                        <option value="{{ $s->id }}">{{ $s->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="v_price" class="{{ $label }}">{{ __('Selling price ($)') }} <span
                        class="text-rose-500">*</span></label>
                <input id="v_price" type="number" step="0.01" min="0" wire:model="v_price"
                    class="{{ $input }}">
                @error('v_price')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </div>
            <div>
                <label for="v_cost" class="{{ $label }}">{{ __('Buy price ($)') }}</label>
                <input id="v_cost" type="number" step="0.01" min="0" wire:model="v_cost_price"
                    class="{{ $input }}">
                @error('v_cost_price')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </div>
            <x-price-margin class="sm:col-span-2" price="$wire.v_price" cost="$wire.v_cost_price" set="v_price" />
        </div>
        @error('v_name_en')
            <p class="text-xs text-rose-500">{{ __($message) }}</p>
        @enderror

        @php $moreError = $errors->hasAny(['v_name_en', 'v_sku', 'v_barcode', 'v_image', 'v_image_link']); @endphp
        <div wire:key="vmore-{{ $moreError ? 'error' : 'ok' }}" x-data="{ open: {{ $moreError ? 'true' : 'false' }} }">
            <button type="button" @click="open = !open" :aria-expanded="open"
                class="text-sm font-semibold text-slate-600 dark:text-slate-300">
                <i class="bi" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                {{ __('Photo, barcode, SKU, name') }}
            </button>
            <div x-show="open" x-cloak class="mt-4 space-y-4">
                @include('livewire.admin.catalog.partials.variant-image')
                <label class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200">
                    <input type="checkbox" wire:model="v_imageForColor" class="pf-check">
                    {{ __('Use this photo for all sizes of this color') }}
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['v_name_en' => __('Name (English)'), 'v_name_kh' => __('Name (Khmer)'), 'v_sku' => __('SKU'), 'v_barcode' => __('Barcode')] as $field => $title)
                        <div>
                            <label for="{{ $field }}" class="{{ $label }}">{{ $title }}</label>
                            <input id="{{ $field }}" type="text" wire:model="{{ $field }}"
                                class="{{ $input }}">
                            @error($field)
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <label
            class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 dark:bg-slate-800/60 dark:ring-white/10">
            <span
                class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Active (can be sold)') }}</span>
            <input type="checkbox" wire:model="v_is_active" class="pf-check">
        </label>
    </div>
    <div class="pf-foot">
        <button type="button" wire:click="resetVariantForm" class="pf-btn-soft">{{ __('Cancel') }}</button>
        <button type="submit" wire:loading.attr="disabled" wire:target="saveVariant,v_image"
            class="pf-btn">{{ __('Save variant') }}</button>
    </div>
</form>
