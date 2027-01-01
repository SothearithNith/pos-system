@php
    $img = app(\App\Services\ImageUploadService::class);
    $productImg = fn($p) => $p->image_url ? $img->url($p->image_url) : ($p->image_link ?: null);
    $isPlatform = !$this->scopedClientId;

    $input = 'pf-input';
    $label = 'pf-label';
    $card = 'pf-card';

    $isHex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c);

    $productTypes = [
        0 => ['label' => __('Product'), 'desc' => __('A physical item you keep in stock'), 'icon' => 'bi-box-seam'],
        1 => ['label' => __('Service'), 'desc' => __('Work you do, no stock'), 'icon' => 'bi-stars'],
        2 => ['label' => __('Combo'), 'desc' => __('Several items sold together'), 'icon' => 'bi-boxes'],
    ];
@endphp

@php
    $input = 'pf-input';
    $label = 'pf-label';
    $card = 'pf-card';
    $title = 'pf-title';
    $icon = 'hidden';
    $choice =
        'flex h-full items-center gap-3 rounded-xl p-3.5 ring-1 ring-slate-200 transition peer-checked:bg-indigo-50/70 peer-checked:ring-2 peer-checked:ring-indigo-500 peer-focus-visible:ring-2 dark:ring-white/10 dark:peer-checked:bg-indigo-500/15';
    $chip =
        'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600 peer-focus-visible:ring-2 dark:text-slate-200 dark:ring-white/10';
    $switch =
        "relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem]";
    $error = 'mt-1 text-xs text-rose-600';
    $noClient = $isPlatform && $client_id === '';
    $showBuilder = $editingId || $hasVariants;
@endphp

<form wire:submit="save" class="mx-auto max-w-6xl space-y-5">
    {{-- Header: sits under the app header, which already shows the page title --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ $editingId ? __('Change the details, then save.') : __('Add a name and a price. The rest can wait.') }}
            </p>
            @if (!$editingId && $maxProducts !== null)
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $limitReached ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' }}">
                    {{ __(':used of :max products used', ['used' => $productCount, 'max' => $maxProducts]) }}
                </span>
            @endif
        </div>
        <a href="{{ route('admin.products') }}" wire:navigate
            class="pf-btn-soft ring-1 ring-slate-200 dark:ring-white/10">
            <i class="bi bi-arrow-left"></i> {{ __('Back to products') }}
        </a>
    </div>

    @if ($limitReached)
        <div role="alert"
            class="flex items-center gap-3 rounded-2xl bg-rose-50 p-4 text-sm font-medium text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="bi bi-exclamation-octagon text-lg"></i>
            {{ __('Product limit reached (:max). Upgrade the plan or delete a product.', ['max' => $maxProducts]) }}
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="min-w-0 space-y-5">
            <section class="{{ $card }} space-y-4">
                <h2 class="{{ $title }}">{{ __('What are you adding?') }}</h2>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($productTypes as $val => $meta)
                        <label wire:key="ptype-{{ $val }}" class="cursor-pointer">
                            <input type="radio" wire:model.live="type" value="{{ $val }}"
                                class="peer sr-only" @checked($type === $val)>
                            <span class="{{ $choice }}">
                                <i class="bi {{ $meta['icon'] }} text-xl text-indigo-500"></i>
                                <span>
                                    <span
                                        class="block text-sm font-bold text-slate-900 dark:text-white">{{ $meta['label'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ $meta['desc'] }}</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="{{ $card }} space-y-4">
                <h2 class="{{ $title }}">{{ __('Name and group') }}</h2>
                @if ($isPlatform)
                    <div>
                        <label class="{{ $label }}">{{ __('Client') }} <span
                                class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions" subLabelKey="name_kh"
                            :placeholder="__('Select client')" :disabled="(bool) $editingId" />
                        @error('client_id')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                            placeholder="{{ __('e.g. Classic T-Shirt') }}">
                        @error('name_en')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                        <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}">
                        @error('name_kh')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Category') }}</label>
                        <x-searchable-select wire:model="category_id" :options="$formCategories" :placeholder="__('None')"
                            :disabled="$noClient" />
                        @error('category_id')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">{{ __('Unit') }} <span
                                class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model.live="unit_id" :options="$unitOptions" :placeholder="__('Piece, Box, Kg…')"
                            :disabled="$noClient" />
                        @error('unit_id')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="{{ $card }} space-y-4">
                <h2 class="{{ $title }}">{{ __('Price') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="base_price" class="{{ $label }}">{{ __('Selling price ($)') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="base_price" type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model.live.debounce.500ms="base_price" class="{{ $input }} !text-lg font-bold"
                            placeholder="0.00">
                        @error('base_price')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="cost_price" class="{{ $label }}">{{ __('Buy price ($)') }}</label>
                        <input id="cost_price" type="number" step="0.01" min="0" inputmode="decimal"
                            wire:model="cost_price" class="{{ $input }} !text-lg" placeholder="0.00">
                        @error('cost_price')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <x-price-margin price="$wire.base_price" cost="$wire.cost_price" set="base_price" />
            </section>

            @if ($type === 0)
                <section class="{{ $card }} space-y-5">
                    <h2 class="{{ $title }}">{{ __('Colors and sizes') }}</h2>

                    @if ($editingId)
                        <div>
                            <p class="mb-2 text-xs text-slate-500">
                                {{ __('Already created (edit them in the product list)') }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($existingVariants as $v)
                                    <span
                                        class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                        <i class="bi bi-check2 text-emerald-500"></i>
                                        {{ collect([$v->color?->name_en, $v->size?->name_en])->filter()->implode(' / ') ?:__('Standard') }}</span>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ([0 => [__('One version'), __('No color or size'), 'bi-box'], 1 => [__('Colors or sizes'), __('Many versions of one product'), 'bi-palette']] as $value => [$name, $desc, $glyph])
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="hasVariants" value="{{ $value }}"
                                        class="peer sr-only" @checked($hasVariants === (bool) $value)>
                                    <span class="{{ $choice }}">
                                        <i class="bi {{ $glyph }} text-xl text-indigo-500"></i>
                                        <span>
                                            <span
                                                class="block text-sm font-bold text-slate-900 dark:text-white">{{ $name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $desc }}</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if ($showBuilder && $noClient)
                        <p
                            class="rounded-xl bg-amber-50 p-3 text-sm text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                            {{ __('Select a client first.') }}</p>
                    @elseif ($showBuilder)
                        {{-- Steps 1 and 2: pick --}}
                        @foreach ([['colorIds', __('Colors'), $this->colors], ['sizeIds', __('Sizes'), $this->sizes]] as [$field, $heading, $options])
                            @php $picked = array_map('strval', ${$field}); @endphp
                            <div wire:key="pick-{{ $field }}" x-data="{ find: '' }" class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="pf-step">{{ $loop->iteration }}</span>
                                    <p class="pf-title">{{ $heading }}</p>
                                    <span class="text-xs text-slate-500">{{ count($picked) }}
                                        {{ __('selected') }}</span>
                                    @if ($options->count())
                                        @php $all = count($picked) >= $options->count(); @endphp
                                        <label class="pf-label !mb-0 ml-auto flex cursor-pointer items-center gap-2">
                                            <input type="checkbox" class="pf-check"
                                                wire:key="all-{{ $field }}-{{ count($picked) }}"
                                                @checked($all)
                                                data-some="{{ $picked && !$all ? 'true' : 'false' }}"
                                                @change="$wire.set('{{ $field }}', $el.checked ? @js($options->map(fn($o) => (string) $o->id)->values()) : [])">
                                            {{ __('Select all') }}
                                        </label>
                                    @endif
                                </div>

                                @if ($options->count() > 10)
                                    <input type="search" x-model="find" @keydown.enter.prevent
                                        placeholder="{{ __('Search…') }}"
                                        class="{{ $input }} !py-1.5 !text-xs">
                                @endif

                                <div class="flex flex-wrap gap-2">
                                    @forelse ($options as $o)
                                        @php $code = $o->getAttributes()['code'] ?? null; @endphp
                                        <label wire:key="{{ $field }}-{{ $o->id }}"
                                            class="cursor-pointer"
                                            x-show="@js(mb_strtolower($o->name_en)).includes(find.toLowerCase())">
                                            <input type="checkbox" value="{{ $o->id }}"
                                                wire:model.live="{{ $field }}" class="peer sr-only">
                                            <span class="pf-chip">
                                                @if ($isHex($code))
                                                    <span class="h-4 w-4 rounded-full ring-1 ring-black/20"
                                                        style="background-color: {{ $code }}"></span>
                                                @endif
                                                {{ $o->name_en }}
                                                @if (in_array((string) $o->id, $picked))
                                                    <i class="bi bi-check-lg"></i>
                                                @endif
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-xs text-slate-400">{{ __('Nothing added yet.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach

                        {{-- Live result --}}
                        <p class="pf-note {{ $combos ? 'pf-note-on' : '' }}">
                            @if ($combos)
                                <i class="bi bi-magic"></i>
                                {{ __(':count new version(s) will be created', ['count' => count($combos)]) }}
                            @else
                                <i class="bi bi-hand-index"></i> {{ __('Pick a color or a size to continue.') }}
                            @endif
                        </p>
                    @endif

                    @if ($showBuilder && !$noClient && $colorIds)
                        <div>
                            <p class="{{ $label }}">{{ __('Photo for each color (all its sizes)') }}</p>
                            <div class="flex flex-wrap gap-3">
                                @foreach ($this->colors->whereIn('id', $colorIds) as $color)
                                    @php
                                        $file = $colorImages[$color->id] ?? null;
                                        $link = trim($colorLinks[$color->id] ?? '');
                                    @endphp
                                    <div wire:key="cimg-{{ $color->id }}" class="w-44 space-y-2">
                                        <label class="block cursor-pointer text-center">
                                            <span
                                                class="mx-auto flex h-24 w-24 items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 text-slate-400 hover:border-indigo-500 dark:border-white/20">
                                                @if ($file && method_exists($file, 'temporaryUrl') && !$errors->has('colorImages.' . $color->id))
                                                    <img src="{{ $file->temporaryUrl() }}" alt=""
                                                        class="h-full w-full object-cover">
                                                @elseif (preg_match('#^https?://#i', $link))
                                                    <img wire:key="link-{{ md5($link) }}"
                                                        src="{{ $link }}" alt=""
                                                        class="h-full w-full object-cover"
                                                        onerror="this.style.display='none'">
                                                @else
                                                    <i class="bi bi-camera text-xl" wire:loading.remove
                                                        wire:target="colorImages.{{ $color->id }}"></i>
                                                    <i class="bi bi-arrow-repeat animate-spin text-xl" wire:loading
                                                        wire:target="colorImages.{{ $color->id }}"></i>
                                                @endif
                                            </span>
                                            <span
                                                class="mt-1 block truncate text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $color->name_en }}</span>
                                            <input type="file" wire:model="colorImages.{{ $color->id }}"
                                                accept="image/jpeg,image/png,image/webp" class="sr-only">
                                            @error('colorImages.' . $color->id)
                                                <span class="{{ $error }} block">{{ $message }}</span>
                                            @enderror
                                        </label>
                                        <input type="url"
                                            wire:model.live.debounce.500ms="colorLinks.{{ $color->id }}"
                                            placeholder="{{ __('or paste a link') }}"
                                            aria-label="{{ __('Image URL') }} {{ $color->name_en }}"
                                            class="{{ $input }} !text-xs">
                                        @error('colorLinks.' . $color->id)
                                            <p class="{{ $error }}">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @error('hasVariants')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror

                    @if ($showBuilder && $combos)
                        <p class="text-xs text-slate-500">
                            {{ __('Empty price uses the selling price. Empty SKU is made for you. Add stock after saving.') }}
                        </p>

                        {{-- Fill one price into every version --}}
                        @if (count($combos) > 1)
                            <div wire:key="bulk-{{ md5(implode(',', array_column($combos, 'key'))) }}"
                                x-data="{ price: '', cost: '', keys: @js(array_column($combos, 'key')) }" class="pf-box flex flex-wrap items-end gap-2">
                                <label><span class="{{ $label }}">{{ __('Price ($)') }}</span>
                                    <input type="number" step="0.01" min="0" x-model="price"
                                        @keydown.enter.prevent class="{{ $input }}"
                                        style="width: 8rem"></label>
                                <label><span class="{{ $label }}">{{ __('Buy ($)') }}</span>
                                    <input type="number" step="0.01" min="0" x-model="cost"
                                        @keydown.enter.prevent class="{{ $input }}"
                                        style="width: 8rem"></label>
                                <button type="button" class="pf-btn"
                                    @click="keys.forEach(k => {
                                        if (price !== '') $wire.set('variantData.' + k + '.price', price, false);
                                        if (cost !== '') $wire.set('variantData.' + k + '.cost', cost, false);
                                    })">{{ __('Apply to all') }}</button>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @foreach ($combos as $combo)
                                @php
                                    $key = $combo['key'];
                                    $swatch = $combo['color']?->code;
                                @endphp
                                <div wire:key="combo-{{ $key }}" class="pf-box">
                                    <p
                                        class="mb-2 flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                                        @if ($isHex($swatch))
                                            <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/20"
                                                style="background-color: {{ $swatch }}"></span>
                                        @endif
                                        {{ collect([$combo['color']?->name_en, $combo['size']?->name_en])->filter()->implode(' / ') }}
                                    </p>
                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                        @foreach (['price' => [__('Price ($)'), $base_price ?: '0.00'], 'cost' => [__('Buy ($)'), $cost_price ?: '0.00'], 'sku' => [__('SKU'), __('Automatic')], 'barcode' => [__('Barcode'), __('Optional')]] as $col => [$text, $hint])
                                            <label>
                                                <span class="{{ $label }}">{{ $text }}</span>
                                                <input
                                                    type="{{ in_array($col, ['price', 'cost']) ? 'number' : 'text' }}"
                                                    step="0.01" min="0"
                                                    wire:model="variantData.{{ $key }}.{{ $col }}"
                                                    placeholder="{{ $hint }}" class="{{ $input }}">
                                                @error("variantData.$key.$col")
                                                    <span class="{{ $error }} block">{{ $message }}</span>
                                                @enderror
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            @if ($type === 2)
                @include('livewire.admin.catalog.partials.combo-builder')
            @endif

            {{-- Optional fields, closed until needed; opens by itself when one has an error --}}
            @php $moreError = $errors->hasAny(['brand_id', 'description', 'has_serial', 'variantData.c0_s0.sku', 'variantData.c0_s0.barcode']); @endphp
            <section wire:key="more-{{ $moreError ? 'error' : 'ok' }}" x-data="{ open: {{ $moreError ? 'true' : 'false' }} }"
                class="{{ $card }}">
                <button type="button" @click="open = ! open" :aria-expanded="open"
                    class="flex w-full items-center justify-between gap-3 text-left">
                    <span>
                        <span class="{{ $title }} block">{{ __('More options') }}</span>
                        <span
                            class="text-xs text-slate-500">{{ __('Brand, description, barcode, serial numbers') }}</span>
                    </span>
                    <i class="bi bi-chevron-down text-slate-400 transition-transform"
                        :class="open && 'rotate-180'"></i>
                </button>
                <div x-show="open" x-cloak class="mt-4 space-y-4">
                    <div>
                        <label class="{{ $label }}">{{ __('Brand') }}</label>
                        <x-searchable-select wire:model="brand_id" :options="$formBrands" :placeholder="__('None')"
                            :disabled="$noClient" />
                        @error('brand_id')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                        <textarea id="description" rows="3" wire:model="description" class="{{ $input }}"></textarea>
                        @error('description')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    </div>
                    @if (!$editingId && $type === 0 && !$hasVariants)
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach (['sku' => [__('SKU'), __('Automatic')], 'barcode' => [__('Barcode'), __('Optional')]] as $col => [$text, $hint])
                                <div wire:key="single-{{ $col }}">
                                    <label for="single_{{ $col }}"
                                        class="{{ $label }}">{{ $text }}</label>
                                    <input id="single_{{ $col }}" type="text"
                                        wire:model="variantData.c0_s0.{{ $col }}"
                                        placeholder="{{ $hint }}" class="{{ $input }}">
                                    @error("variantData.c0_s0.$col")
                                        <p class="{{ $error }}">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if ($type === 0)
                        <label class="flex cursor-pointer items-center justify-between gap-3">
                            <span>
                                <span
                                    class="block text-sm font-bold text-slate-900 dark:text-white">{{ __('Serial numbers') }}</span>
                                <span
                                    class="block text-xs text-slate-500">{{ $unitAllowsDecimal ? __('Not for a unit with decimals') : __('Each piece has its own number') }}</span>
                            </span>
                            <input type="checkbox" wire:model="has_serial" class="peer sr-only"
                                @disabled($unitAllowsDecimal)>
                            <span class="{{ $switch }}"></span>
                        </label>
                        @error('has_serial')
                            <p class="{{ $error }}">{{ __($message) }}</p>
                        @enderror
                    @endif
                </div>
            </section>
        </div>

        <aside class="min-w-0 space-y-5">
            @include('livewire.admin.catalog.partials.product-image')

            <section class="{{ $card }}">
                <label class="flex cursor-pointer items-center justify-between gap-3">
                    <span>
                        <span
                            class="block text-sm font-bold text-slate-900 dark:text-white">{{ __('Active') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('Can be sold') }}</span>
                    </span>
                    <input type="checkbox" wire:model="is_active" class="peer sr-only">
                    <span class="{{ $switch }}"></span>
                </label>
            </section>
        </aside>
    </div>

    {{-- Save stays in reach while scrolling --}}
    <div
        class="sticky bottom-3 z-20 flex items-center justify-end gap-2 rounded-2xl bg-white/95 p-3 shadow-lg ring-1 ring-slate-200/70 backdrop-blur dark:bg-slate-900/95 dark:ring-white/10">
        <a href="{{ route('admin.products') }}" wire:navigate class="pf-btn-soft">{{ __('Cancel') }}</a>
        <button type="submit" wire:loading.attr="disabled" wire:target="save,image,colorImages"
            @disabled($limitReached) class="pf-btn flex-1 !px-8 sm:flex-none">
            <i class="bi bi-check2-circle"></i> {{ $editingId ? __('Save changes') : __('Save product') }}
        </button>
    </div>
</form>
