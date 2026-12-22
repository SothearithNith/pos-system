@php
    $img = app(\App\Services\ImageUploadService::class);
    $productImg = fn($p) => $p->image_url ? $img->url($p->image_url) : ($p->image_link ?: null);
    $isPlatform = !$this->scopedClientId;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $card = 'rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';

    $comboValue = collect($comboItems)->sum(fn($i) => (float) $i['price'] * (int) $i['quantity']);
    $selectedQty = collect($comboItems)->pluck('quantity', 'variant_id')->all();
    $isHex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c);

    $productTypes = [
        0 => ['label' => __('Standard'), 'desc' => __('Tracks stock & variants'), 'icon' => 'bi-box-seam'],
        1 => ['label' => __('Service'), 'desc' => __('No stock tracking'), 'icon' => 'bi-stars'],
        2 => ['label' => __('Combo'), 'desc' => __('Bundle of existing items'), 'icon' => 'bi-boxes'],
    ];
@endphp

<form wire:submit="save" class="mx-auto max-w-5xl space-y-6 pb-10">

    {{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.products') }}" wire:navigate aria-label="{{ __('Back to products') }}"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-500 ring-1 ring-slate-200/70 transition hover:text-indigo-600 dark:bg-slate-900 dark:ring-white/10">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ $editingId ? __('Edit product') : __('New product') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $editingId ? __('Update product details and configuration.') : __('Add a standard item, service, or combo set to your catalog.') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.products') }}" wire:navigate
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                {{ __('Cancel') }}
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save,image"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:opacity-60">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                {{ $editingId ? __('Save changes') : __('Create product') }}
            </button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">

        {{-- LEFT COLUMN --}}
        <div class="space-y-6">

            {{-- Product Type Selector --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Product type') }}</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($productTypes as $val => $meta)
                        <label wire:key="ptype-{{ $val }}" class="cursor-pointer">
                            <input type="radio" wire:model.live="type" value="{{ $val }}"
                                class="peer sr-only">
                            <span
                                class="flex h-full flex-col gap-1.5 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200 transition peer-checked:bg-indigo-50/70 peer-checked:ring-2 peer-checked:ring-indigo-500 dark:bg-slate-800/50 dark:ring-white/10 dark:peer-checked:bg-indigo-500/15">
                                <span class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                                    <i class="bi {{ $meta['icon'] }} text-indigo-500"></i> {{ $meta['label'] }}
                                </span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $meta['desc'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- Basic Info --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Basic info') }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                            placeholder="{{ __('e.g. Classic T-Shirt') }}" autofocus>
                        @error('name_en')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                        <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}">
                        @error('name_kh')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                    <textarea id="description" rows="3" wire:model="description" class="{{ $input }} resize-none"
                        placeholder="{{ __('Short description (optional)') }}"></textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </div>
            </section>

            {{-- Combo Items Builder (only when type === 2) --}}
            @if ($type === 2)
                <section class="{{ $card }} space-y-4 ring-indigo-500/30">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-500">
                                {{ __('Combo items') }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Stock will be deducted from these items when this combo is sold.') }}
                            </p>
                        </div>
                        @if ($comboItems)
                            <span
                                class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold tabular-nums text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ __('Items value:') }} ${{ number_format($comboValue, 2) }}
                            </span>
                        @endif
                    </div>

                    {{-- Search input --}}
                    <div class="relative">
                        <i
                            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" wire:model.live.debounce.300ms="variantSearch" id=""
                            placeholder="{{ __('Search product name or SKU to add…') }}"
                            class="{{ $input }} pl-10" @disabled($isPlatform && $client_id === '')>
                    </div>

                    {{-- Scrollable Product-Grouped Variant Picker --}}
                    @if ($isPlatform && $client_id === '')
                        <p
                            class="rounded-xl bg-slate-50 px-4 py-3 text-center text-xs text-slate-400 dark:bg-slate-800/60">
                            {{ __('Select a client first to load available products.') }}
                        </p>
                    @elseif ($comboProducts->isEmpty())
                        <p
                            class="rounded-xl bg-slate-50 px-4 py-3 text-center text-xs text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            {{ __('No active products with variants found.') }}
                        </p>
                    @else
                        <div x-data="{ open: {} }"
                            class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-xl bg-slate-50/50 ring-1 ring-slate-200/80 dark:divide-white/5 dark:bg-slate-800/30 dark:ring-white/10">
                            @foreach ($comboProducts as $cp)
                                @php
                                    $cpImg = $productImg($cp);
                                    $defaultOpen =
                                        trim($variantSearch) !== '' || $comboProducts->count() <= 3 ? 'true' : 'false';
                                @endphp
                                <div wire:key="cp-{{ $cp->id }}" class="bg-white/60 dark:bg-slate-900/40">
                                    {{-- Product Group Header --}}
                                    <button type="button"
                                        @click="open['{{ $cp->id }}'] = !(open['{{ $cp->id }}'] ?? {{ $defaultOpen }})"
                                        class="flex w-full items-center gap-3 px-3.5 py-2.5 text-left transition hover:bg-slate-50 dark:hover:bg-white/[0.04]">
                                        <i class="bi bi-chevron-down text-[11px] text-slate-400 transition-transform duration-150"
                                            :class="(open['{{ $cp->id }}'] ?? {{ $defaultOpen }}) ? '' : '-rotate-90'"></i>

                                        @if ($cpImg)
                                            <img src="{{ $cpImg }}" alt=""
                                                class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                        @else
                                            <span
                                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-[11px] font-bold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ mb_strtoupper(mb_substr($cp->name_en, 0, 2)) }}
                                            </span>
                                        @endif

                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ $cp->name_en }}</p>
                                            @if ($cp->name_kh)
                                                <p class="truncate text-[11px] text-slate-400">{{ $cp->name_kh }}</p>
                                            @endif
                                        </div>

                                        <span
                                            class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500 dark:bg-white/10 dark:text-slate-300">
                                            {{ $cp->variants->count() }} {{ __('variants') }}
                                        </span>
                                    </button>

                                    {{-- Compact Clickable Variant Chips --}}
                                    <div x-show="open['{{ $cp->id }}'] ?? {{ $defaultOpen }}"
                                        class="flex flex-wrap gap-2 border-t border-slate-100/80 px-3.5 py-3 dark:border-white/5">
                                        @foreach ($cp->variants as $v)
                                            @php
                                                $qty = $selectedQty[$v->id] ?? 0;
                                                $hex = $isHex($v->color?->code) ? $v->color->code : null;
                                            @endphp
                                            <button type="button" wire:key="pick-{{ $v->id }}"
                                                wire:click="addComboItem('{{ $v->id }}')"
                                                title="{{ $v->sku }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-medium ring-1 transition active:scale-95
                                                       {{ $qty > 0
                                                           ? 'bg-indigo-50 text-indigo-700 ring-indigo-300 dark:bg-indigo-500/20 dark:text-indigo-200 dark:ring-indigo-500/40'
                                                           : 'bg-white text-slate-700 ring-slate-200/80 hover:bg-indigo-50/50 hover:ring-indigo-300 dark:bg-slate-800/80 dark:text-slate-200 dark:ring-white/10 dark:hover:bg-white/10' }}">
                                                @if ($hex)
                                                    <span
                                                        class="h-2.5 w-2.5 shrink-0 rounded-full ring-1 ring-black/15"
                                                        style="background-color: {{ $hex }}"></span>
                                                @endif

                                                <span class="font-semibold">{{ $v->name_en }}</span>

                                                @if ($v->size)
                                                    <span
                                                        class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                                        {{ $v->size->name_en }}
                                                    </span>
                                                @endif

                                                <span
                                                    class="tabular-nums text-slate-400">${{ number_format((float) $v->price, 2) }}</span>

                                                @if ($qty > 0)
                                                    <span
                                                        class="ml-0.5 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                        ×{{ $qty }}
                                                    </span>
                                                @else
                                                    <i class="bi bi-plus text-indigo-500"></i>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Selected Combo Items List --}}
                    @if ($comboItems)
                        <div class="space-y-2 pt-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                {{ __('Selected items') }} ({{ count($comboItems) }})
                            </p>
                            <div
                                class="max-h-60 divide-y divide-slate-100 overflow-y-auto rounded-xl ring-1 ring-slate-200/80 dark:divide-white/5 dark:ring-white/10">
                                @foreach ($comboItems as $index => $item)
                                    <div wire:key="combo-row-{{ $item['variant_id'] }}"
                                        class="flex items-center justify-between gap-3 bg-white p-3 dark:bg-slate-900">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $item['product'] }}</p>
                                                <span class="text-xs text-slate-400">· {{ $item['variant'] }}</span>
                                                @if (!empty($item['size']))
                                                    <span
                                                        class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $item['size'] }}</span>
                                                @endif
                                                @if (!empty($item['color']))
                                                    <span
                                                        class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $item['color'] }}</span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 font-mono text-[11px] text-slate-400">
                                                {{ $item['sku'] }} · ${{ number_format((float) $item['price'], 2) }}
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="number" min="1"
                                                wire:model.live="comboItems.{{ $index }}.quantity"
                                                aria-label="{{ __('Quantity') }}"
                                                class="w-16 rounded-lg border-0 bg-slate-50 px-2 py-1.5 text-center text-sm font-bold tabular-nums ring-1 ring-slate-200 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                                            <button type="button" wire:click="removeComboItem({{ $index }})"
                                                aria-label="{{ __('Remove') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p
                            class="rounded-xl border border-dashed border-slate-200 py-5 text-center text-xs text-slate-400 dark:border-white/10">
                            {{ __('Click any variant chip above to add it to this combo.') }}
                        </p>
                    @endif

                    @error('comboItems')
                        <p class="text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </section>
            @endif
        </div>

        {{-- RIGHT COLUMN --}}
        <div class="space-y-6">

            {{-- Image (File or URL) --}}
            <section class="{{ $card }} space-y-3" x-data="{ drag: false }">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Product image') }}
                    </h2>

                    <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold dark:bg-white/10">
                        <button type="button" wire:click="$set('imageMode', 'upload')"
                            class="rounded-md px-2.5 py-1 transition {{ $imageMode === 'upload' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                            <i class="bi bi-upload mr-1"></i>{{ __('File') }}
                        </button>
                        <button type="button" wire:click="$set('imageMode', 'url')"
                            class="rounded-md px-2.5 py-1 transition {{ $imageMode === 'url' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                            <i class="bi bi-link-45deg mr-1"></i>{{ __('URL') }}
                        </button>
                    </div>
                </div>

                @if ($imageMode === 'upload')
                    <div class="relative aspect-square overflow-hidden rounded-2xl ring-1 transition"
                        :class="drag ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/10' :
                            'bg-slate-50 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10'"
                        @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop="drag = false">

                        @if ($image && method_exists($image, 'temporaryUrl'))
                            <img src="{{ $image->temporaryUrl() }}" class="h-full w-full object-cover"
                                alt="">
                        @elseif ($existingImage)
                            <img src="{{ $existingImage }}" class="h-full w-full object-cover" alt="">
                        @else
                            <div
                                class="flex h-full w-full flex-col items-center justify-center gap-2 border-2 border-dashed border-slate-300 p-4 text-center dark:border-white/15">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-lg text-indigo-500 shadow-sm dark:bg-slate-800">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                </span>
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ __('Drop an image or click') }}</p>
                                <p class="text-[11px] text-slate-400">{{ __('JPG, PNG, WebP · 5 MB') }}</p>
                            </div>
                        @endif

                        <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp"
                            class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                        <div wire:loading.flex wire:target="image"
                            class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                            <i class="bi bi-arrow-repeat animate-spin text-2xl text-indigo-500"></i>
                        </div>
                    </div>
                    @error('image')
                        <p class="text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                @else
                    <div class="space-y-3">
                        <div
                            class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                            @if (trim($image_link) !== '')
                                <img src="{{ $image_link }}" class="h-full w-full object-cover" alt=""
                                    onerror="this.style.display='none'">
                            @else
                                <div
                                    class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-center text-slate-400">
                                    <i class="bi bi-image text-3xl"></i>
                                    <p class="text-xs">{{ __('Paste an image URL below to preview') }}</p>
                                </div>
                            @endif
                        </div>

                        <div>
                            <input type="url" wire:model.live.debounce.400ms="image_link"
                                placeholder="https://example.com/product.jpg" aria-label="{{ __('Image URL') }}"
                                class="{{ $input }}">
                            @error('image_link')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    </div>
                @endif

                @if ($existingImage || $image || trim($image_link) !== '')
                    <button type="button" wire:click="clearImage"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                        <i class="bi bi-trash3"></i> {{ __('Remove image') }}
                    </button>
                @endif
            </section>

            {{-- Classification & Pricing --}}
            <section class="{{ $card }} space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                    {{ __('Classification & price') }}</h2>

                @if ($isPlatform)
                    <div>
                        <label class="{{ $label }}">{{ __('Client') }} <span
                                class="text-rose-500">*</span></label>
                        <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions" subLabelKey="name_kh"
                            :placeholder="__('Select client')" :disabled="(bool) $editingId" />
                        @error('client_id')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>
                @endif

                <div>
                    <label class="{{ $label }}">{{ __('Category') }}</label>
                    <x-searchable-select wire:model="category_id" :options="$formCategories" :placeholder="__('None')"
                        :disabled="$isPlatform && $client_id === ''" />
                    @error('category_id')
                        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </div>

                <div>
                    <label class="{{ $label }}">{{ __('Brand') }}</label>
                    <x-searchable-select wire:model="brand_id" :options="$formBrands" :placeholder="__('None')" :disabled="$isPlatform && $client_id === ''" />
                    @error('brand_id')
                        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </div>

                <div>
                    <label for="base_price" class="{{ $label }}">{{ __('Base price') }} <span
                            class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">$</span>
                        <input id="base_price" type="number" step="0.01" min="0" wire:model="base_price"
                            class="{{ $input }} pl-8 tabular-nums" placeholder="0.00">
                    </div>
                    @error('base_price')
                        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </div>

                <label
                    class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ $is_active ? __('Active') : __('Inactive') }}</span>
                    <input type="checkbox" wire:model.live="is_active" class="peer sr-only">
                    <span
                        class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                </label>
            </section>
        </div>
    </div>
</form>
