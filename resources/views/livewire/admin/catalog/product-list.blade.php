@php
    $img = app(\App\Services\ImageUploadService::class);
    $productImg = fn($p) => $p->image_url ? $img->url($p->image_url) : ($p->image_link ?: null);
    $variantImg = fn($v) => $v->image_url ? $img->url($v->image_url) : ($v->image_link ?: null);
    $isPlatform = !$this->scopedClientId;
    $isHex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c);
    $letters = fn($p) => mb_strtoupper(mb_substr($p->name_en, 0, 2));
    $money = fn($v) => number_format((float) $v, 2);
    $name = fn($p) => app()->getLocale() === 'km' && $p->name_kh ? $p->name_kh : $p->name_en;
    $input = 'pf-input';
    $label = 'pf-label';

    $used = $focusClient ? $stats['total'] : 0;
    $full = $maxProducts !== null && $used >= $maxProducts;
    $percent = $maxProducts ? min(100, (int) round(($used / $maxProducts) * 100)) : ($maxProducts === 0 ? 100 : 0);

    $hasFilter = collect([
        $search,
        $status,
        $stockFilter,
        $typeFilter,
        (string) $categoryFilter,
        (string) $clientFilter,
    ])->contains(fn($f) => $f !== '');
    $typeNames = [1 => __('Service'), 2 => __('Combo')];
    $typeOptions = [
        ['id' => '0', 'name_en' => __('Standard')],
        ['id' => '1', 'name_en' => __('Service')],
        ['id' => '2', 'name_en' => __('Combo')],
    ];
    $tiles = [
        [
            '',
            __('All products'),
            $stats['total'],
            'bi-box-seam',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
            $status === '' && $stockFilter === '',
        ],
        [
            'active',
            __('Active'),
            $stats['active'],
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
            $status === '1',
        ],
        [
            'inactive',
            __('Inactive'),
            $stats['inactive'],
            'bi-pause-circle',
            'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
            $status === '0',
        ],
        [
            'low',
            __('Low stock'),
            $stats['low'],
            'bi-exclamation-triangle',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
            $stockFilter === 'low',
        ],
        [
            'out',
            __('Out of stock'),
            $stats['out'],
            'bi-x-octagon',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
            $stockFilter === 'out',
        ],
    ];

    // Everything a row or card needs, worked out once per product.
    $info = [];
    foreach ($products as $p) {
        $mine = $variantsByProduct->get($p->id, collect());
        $stockRows = $mine->flatMap(fn($v) => $variantStocks->get($v->id, collect()));
        $qty = (int) $stockRows->sum('quantity');
        $min = (float) ($mine->min('price') ?? $p->base_price);
        $max = (float) ($mine->max('price') ?? $p->base_price);
        $isStock = (int) $p->type === 0;
        $low = $stockRows->contains(fn($s) => $s->min_quantity > 0 && $s->quantity <= $s->min_quantity);
        $unit = $units[$p->unit_id] ?? null;

        $info[$p->id] = [
            'mine' => $mine,
            'img' => $productImg($p),
            'unit' => $unit,
            'price' => '$' . $money($min) . ($max > $min ? ' – $' . $money($max) : ''),
            'stock' => !$isStock
                ? __('No stock')
                : ($qty <= 0
                    ? __('Out of stock')
                    : $qty . ' ' . $unit?->short_name . ' ' . __('left')),
            'tone' => !$isStock
                ? 'text-slate-400'
                : ($qty <= 0
                    ? 'text-rose-600 dark:text-rose-400'
                    : ($low
                        ? 'text-amber-600 dark:text-amber-400'
                        : 'text-slate-700 dark:text-slate-200')),
        ];
    }
    $pageIds = $products->pluck('id')->values()->all();
    $allSelected = $pageIds && !array_diff($pageIds, $selected);
    $check = 'pf-check';
    $newClass = 'pf-btn';
@endphp

<div class="space-y-6" x-data="{ preview: null, closed: {} }">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Products') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $isPlatform ? __('Manage products across every client.') : __('Add, price and track what you sell.') }}
            </p>
        </div>
        @if ($full)
            <button type="button" disabled class="{{ $newClass }}"><i class="bi bi-lock"></i>
                {{ __('New product') }}</button>
        @else
            <a href="{{ route('admin.products.create') }}" wire:navigate class="{{ $newClass }}"><i
                    class="bi bi-plus-lg"></i> {{ __('New product') }}</a>
        @endif
    </div>

    {{-- Plan usage (when one client is in view) --}}
    @if ($focusClient)
        <div class="pf-card !py-3.5">
            <p
                class="text-sm font-semibold {{ $full ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200' }}">
                @if ($maxProducts === null)
                    {{ __(':used products, no limit', ['used' => $used]) }}
                @elseif ($full)
                    {{ __('Product limit reached (:max). Upgrade the plan or delete a product.', ['max' => $maxProducts]) }}
                @else
                    {{ __(':used of :max products used', ['used' => $used, 'max' => $maxProducts]) }}
                @endif
            </p>
            @if ($maxProducts !== null)
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10" role="progressbar"
                    aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full {{ $full ? 'bg-rose-500' : ($percent >= 80 ? 'bg-amber-500' : 'bg-indigo-500') }}"
                        style="width: {{ $percent }}%"></div>
                </div>
            @endif
        </div>
    @endif

    {{-- Summary tiles (tap to filter) --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($tiles as [$key, $text, $value, $icon, $tone, $on])
            <button type="button" wire:key="tile-{{ $key ?: 'all' }}" wire:click="quickFilter('{{ $key }}')"
                aria-pressed="{{ $on ? 'true' : 'false' }}"
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 text-left ring-1 transition hover:-translate-y-0.5 hover:shadow-md hover:shadow-slate-900/5 dark:bg-slate-900 {{ $on ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tabular-nums text-slate-900 dark:text-white">{{ $value }}</span>
                    <span
                        class="mt-1 block truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Toolbar: one row on desktop --}}
        <div x-data="{ filters: false }"
            class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3 dark:border-white/10 lg:flex-nowrap">
            <div class="relative min-w-0 flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search name, SKU or barcode…') }}" class="{{ $input }} pl-10">
            </div>

            <button type="button" @click="filters = ! filters" :aria-expanded="filters"
                aria-label="{{ __('Filters') }}"
                class="pf-icon-btn ring-1 ring-slate-200 dark:ring-white/10 lg:!hidden">
                <i class="bi bi-sliders"></i>
            </button>

            <div class="order-last w-full gap-2 sm:grid-cols-3 lg:order-none lg:flex lg:w-auto"
                :class="filters ? 'grid' : 'hidden'">
                @if ($isPlatform)
                    <div class="lg:w-36 xl:w-44">
                        <x-searchable-select wire:model.live="clientFilter" :options="$this->filterClients" subLabelKey="name_kh"
                            :placeholder="__('All clients')" />
                    </div>
                @endif
                <div class="lg:w-36 xl:w-44">
                    <x-searchable-select wire:model.live="categoryFilter" :options="$filterCategories" :placeholder="__('All categories')" />
                </div>
                <div class="lg:w-32 xl:w-36">
                    <x-searchable-select wire:model.live="typeFilter" :options="$typeOptions" :placeholder="__('All types')" />
                </div>
            </div>

            @if ($hasFilter)
                <button type="button" wire:click="clearFilters" title="{{ __('Reset') }}"
                    aria-label="{{ __('Reset') }}" class="pf-icon-btn"><i
                        class="bi bi-arrow-counterclockwise"></i></button>
            @endif

            <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1 dark:bg-white/10" role="group"
                aria-label="{{ __('View') }}">
                @foreach (['table' => ['bi-list-ul', __('Table')], 'grid' => ['bi-grid', __('Grid')]] as $key => [$icon, $text])
                    <button type="button" wire:click="$set('display', '{{ $key }}')"
                        title="{{ $text }}" aria-label="{{ $text }}"
                        aria-pressed="{{ $display === $key ? 'true' : 'false' }}"
                        class="rounded-lg px-2.5 py-1.5 {{ $display === $key ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi {{ $icon }}"></i>
                    </button>
                @endforeach
            </div>
        </div>

        <div wire:loading.delay.short
            wire:target="search,clientFilter,categoryFilter,typeFilter,quickFilter,clearFilters,display,sortBy,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($selected)
            <div
                class="flex flex-wrap items-center gap-2 bg-indigo-50 px-4 py-2.5 text-sm text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-200">
                <span class="mr-2 font-semibold">{{ __(':count selected', ['count' => count($selected)]) }}</span>
                <button type="button" wire:click="setSelectedStatus(true)"
                    class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold dark:bg-slate-800">{{ __('Set active') }}</button>
                <button type="button" wire:click="setSelectedStatus(false)"
                    class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold dark:bg-slate-800">{{ __('Set inactive') }}</button>
                <button type="button" wire:click="$set('selected', [])"
                    class="ml-auto text-xs font-semibold">{{ __('Cancel') }}</button>
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="flex flex-col items-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-box-seam"></i></span>
                <p class="mt-4 font-semibold text-slate-900 dark:text-white">{{ __('No products found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Try another search, or create a new product.') }}</p>
                @unless ($full)
                    <a href="{{ route('admin.products.create') }}" wire:navigate class="{{ $newClass }} mt-5"><i
                            class="bi bi-plus-lg"></i> {{ __('New product') }}</a>
                @endunless
            </div>
        @else
            {{-- ============ TABLE (desktop) ============ --}}
            @if ($display === 'table')
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500 dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                                <th class="w-10 py-3.5 pl-5"><input type="checkbox" class="{{ $check }}"
                                        wire:key="all-{{ $allSelected ? 2 : (array_intersect($pageIds, $selected) ? 1 : 0) }}"
                                        data-some="{{ !$allSelected && array_intersect($pageIds, $selected) ? 'true' : 'false' }}"
                                        wire:click="toggleSelectPage(@js($pageIds))"
                                        @checked($allSelected) aria-label="{{ __('Select all') }}"></th>
                                <th class="px-3 py-3.5"><button type="button"
                                        wire:click="sortBy('name_en')">{{ __('Product') }} <i
                                            class="bi {{ $sort === 'name_en' ? ($dir === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down') : 'bi-arrow-down-up' }}"></i></button>
                                </th>
                                <th class="px-3 py-3.5">{{ __('Category') }}</th>
                                <th class="px-3 py-3.5"><button type="button"
                                        wire:click="sortBy('base_price')">{{ __('Price') }} <i
                                            class="bi {{ $sort === 'base_price' ? ($dir === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down') : 'bi-arrow-down-up' }}"></i></button>
                                </th>
                                <th class="px-3 py-3.5">{{ __('Stock') }}</th>
                                <th class="px-3 py-3.5">{{ __('Status') }}</th>
                                <th class="py-3.5 pl-3 pr-5 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        @foreach ($groups as $clientId => $items)
                            @if ($isGrouped)
                                @php $owner = $clientUsage->get($clientId); @endphp
                                <tbody wire:key="gh-{{ $clientId }}">
                                    <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 dark:border-white/5 dark:bg-white/[0.04]"
                                        @click="closed[{{ (int) $clientId }}] = ! closed[{{ (int) $clientId }}]">
                                        <td colspan="7" class="px-5 py-2.5">
                                            <div class="flex items-center gap-3">
                                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                                    :class="closed[{{ (int) $clientId }}] && '-rotate-90'"></i>
                                                <span
                                                    class="font-semibold text-slate-900 dark:text-white">{{ $owner?->name_en ?? __('Unknown client') }}</span>
                                                <span class="text-xs text-slate-400">{{ $owner?->name_kh }}</span>
                                                @if ($owner)
                                                    <span
                                                        class="ml-auto rounded-full px-2.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $owner->maxProducts() !== null && $owner->products_count >= $owner->maxProducts() ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' }}">{{ $owner->products_count }}
                                                        / {{ $owner->maxProducts() ?? '∞' }}</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            @endif
                            @foreach ($items as $product)
                                @php
                                    $d = $info[$product->id];
                                    $type = (int) $product->type;
                                @endphp
                                <tbody wire:key="product-{{ $product->id }}" x-data="{ open: false }"
                                    class="border-b border-slate-100 dark:border-white/5"
                                    @if ($isGrouped) x-show="! closed[{{ (int) $clientId }}]" @endif>
                                    <tr
                                        class="transition {{ in_array($product->id, $selected) ? 'bg-indigo-50/60 dark:bg-indigo-500/10' : 'hover:bg-slate-50/80 dark:hover:bg-white/[0.03]' }}">
                                        <td class="py-3.5 pl-5"><input type="checkbox" class="{{ $check }}"
                                                wire:model.live="selected" value="{{ $product->id }}"
                                                aria-label="{{ $product->name_en }}"></td>
                                        <td class="px-3 py-3.5">
                                            <div class="flex items-center gap-3">
                                                @if ($d['img'])
                                                    <button type="button" aria-label="{{ __('Preview image') }}"
                                                        @click="preview = { src: @js($d['img']), name: @js($product->name_en) }"
                                                        class="h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 hover:ring-2 hover:ring-indigo-500 dark:ring-white/10"><img
                                                            src="{{ $d['img'] }}" alt="" loading="lazy"
                                                            class="h-full w-full object-cover"></button>
                                                @else
                                                    <span
                                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($product) }}</span>
                                                @endif
                                                <button type="button" @click="open = ! open" :aria-expanded="open"
                                                    title="{{ __('Show versions') }}"
                                                    class="min-w-0 max-w-[18rem] text-left">
                                                    <span
                                                        class="block truncate font-semibold text-slate-900 dark:text-white">{{ $name($product) }}</span>
                                                    <span class="block truncate text-xs text-slate-400">
                                                        {{ $typeNames[$type] ?? trans_choice('{1} :count version|[2,*] :count versions', $d['mine']->count()) }}
                                                        <i class="bi bi-chevron-down inline-block transition-transform"
                                                            :class="open && 'rotate-180'"></i>
                                                    </span>
                                                </button>
                                            </div>
                                        </td>
                                        <td
                                            class="max-w-[10rem] truncate px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                            {{ $product->category?->name_en ?? '—' }}</td>
                                        <td
                                            class="whitespace-nowrap px-3 py-3.5 font-semibold tabular-nums text-slate-900 dark:text-white">
                                            {{ $d['price'] }}</td>
                                        <td class="whitespace-nowrap px-3 py-3.5 tabular-nums {{ $d['tone'] }}">
                                            {{ $d['stock'] }}</td>
                                        <td class="px-3 py-3.5">
                                            <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                                role="switch"
                                                aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                                class="inline-flex items-center gap-2">
                                                <span
                                                    class="relative h-5 w-9 shrink-0 rounded-full transition {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}"><span
                                                        class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $product->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span></span>
                                                <span
                                                    class="hidden text-xs font-semibold lg:inline {{ $product->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">{{ $product->is_active ? __('Active') : __('Inactive') }}</span>
                                            </button>
                                        </td>
                                        <td class="py-3.5 pl-3 pr-5">
                                            <div class="flex justify-end gap-1">
                                                @if ($type === 0)
                                                    <button type="button"
                                                        wire:click="openVariants('{{ $product->id }}')"
                                                        title="{{ __('Manage versions') }}" class="pf-icon-btn"><i
                                                            class="bi bi-layers"></i></button>
                                                @endif
                                                <a href="{{ route('admin.products.edit', $product->id) }}"
                                                    wire:navigate title="{{ __('Edit') }}" class="pf-icon-btn"><i
                                                        class="bi bi-pencil-square"></i></a>
                                                <button type="button"
                                                    wire:click="confirmDelete('{{ $product->id }}')"
                                                    title="{{ __('Delete') }}"
                                                    class="pf-icon-btn hover:!bg-rose-50 hover:!text-rose-600"><i
                                                        class="bi bi-trash3"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr x-show="open" x-cloak class="bg-slate-50/70 dark:bg-slate-950/40">
                                        <td colspan="7" class="py-2 pl-16 pr-5">
                                            @foreach ($d['mine'] as $v)
                                                @php
                                                    $qty = (int) $variantStocks
                                                        ->get($v->id, collect())
                                                        ->sum('quantity');
                                                    $margin =
                                                        $v->cost_price > 0 && $v->price > 0
                                                            ? (($v->price - $v->cost_price) / $v->price) * 100
                                                            : null;
                                                @endphp
                                                <div wire:key="row-{{ $v->id }}"
                                                    class="flex flex-wrap items-center gap-x-6 gap-y-1 py-2 text-xs text-slate-600 dark:text-slate-300">
                                                    <span class="min-w-[10rem] flex-1">
                                                        <b
                                                            class="text-slate-900 dark:text-white">{{ collect([$v->color?->name_en, $v->size?->name_en])->filter()->implode(' / ') ?:__('One version') }}</b>
                                                        <span class="ml-2 text-slate-400">{{ $v->sku }}</span>
                                                    </span>
                                                    <span class="tabular-nums">${{ $money($v->price) }} <span
                                                            class="text-slate-400">({{ __('Buy') }}
                                                            ${{ $money($v->cost_price) }})</span></span>
                                                    <span
                                                        class="tabular-nums {{ $margin !== null && $margin < 0 ? 'text-rose-600' : '' }}">{{ __('Margin') }}
                                                        {{ $margin === null ? '—' : number_format($margin, 1) . '%' }}</span>
                                                    @if ($type === 0)
                                                        <span class="tabular-nums">{{ $qty }}
                                                            {{ $d['unit']?->short_name }}</span>
                                                        @if ($product->has_serial)
                                                            <button type="button"
                                                                wire:click="variantAction('{{ $product->id }}', 'serials', '{{ $v->id }}')"
                                                                class="font-semibold text-indigo-600 dark:text-indigo-300">{{ __('Serials') }}
                                                                {{ $serialCounts[$v->id] ?? 0 }}/{{ $qty }}</button>
                                                        @endif
                                                        <button type="button"
                                                            wire:click="variantAction('{{ $product->id }}', 'toggle', '{{ $v->id }}')"
                                                            class="w-14 font-semibold {{ $v->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">{{ $v->is_active ? __('Active') : __('Inactive') }}</button>
                                                        <button type="button"
                                                            wire:click="variantAction('{{ $product->id }}', 'edit', '{{ $v->id }}')"
                                                            aria-label="{{ __('Edit') }}" class="pf-icon-btn"><i
                                                                class="bi bi-pencil"></i></button>
                                                        <button type="button"
                                                            wire:click="variantAction('{{ $product->id }}', 'delete', '{{ $v->id }}')"
                                                            aria-label="{{ __('Delete') }}" class="pf-icon-btn"><i
                                                                class="bi bi-trash3"></i></button>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @if ($type === 0)
                                                <button type="button"
                                                    wire:click="variantAction('{{ $product->id }}', 'add')"
                                                    class="py-2 text-xs font-semibold text-indigo-600 dark:text-indigo-300"><i
                                                        class="bi bi-plus-lg"></i>
                                                    {{ __('Add colors / sizes') }}</button>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            @endforeach
                        @endforeach
                    </table>
                </div>
            @endif

            {{-- ============ CARDS (grid view, and always on phones) ============ --}}
            <div class="space-y-5 p-4 {{ $display === 'table' ? 'md:hidden' : '' }}">
                @foreach ($groups as $clientId => $items)
                    <section wire:key="cards-{{ $clientId }}">
                        @if ($isGrouped)
                            <h2 class="mb-2 text-sm font-bold text-slate-900 dark:text-white">
                                {{ $clientUsage->get($clientId)?->name_en ?? __('Unknown client') }}</h2>
                        @endif
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($items as $product)
                                @php $d = $info[$product->id]; @endphp
                                <article wire:key="card-{{ $product->id }}"
                                    class="space-y-3 rounded-2xl p-3 ring-1 ring-slate-200/70 dark:ring-white/10">
                                    <div class="flex items-center gap-3">
                                        <input type="checkbox" class="pf-check" wire:model.live="selected"
                                            value="{{ $product->id }}" aria-label="{{ $product->name_en }}">
                                        @if ($d['img'])
                                            <button type="button" aria-label="{{ __('Preview image') }}"
                                                @click="preview = { src: @js($d['img']), name: @js($product->name_en) }"
                                                class="h-16 w-16 shrink-0 overflow-hidden rounded-xl"><img
                                                    src="{{ $d['img'] }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover"></button>
                                        @else
                                            <span
                                                class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">{{ $letters($product) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $name($product) }}</p>
                                            <p class="truncate text-xs text-slate-400">
                                                {{ $product->category?->name_en ?? '—' }}</p>
                                            <p
                                                class="text-sm font-bold tabular-nums text-indigo-600 dark:text-indigo-300">
                                                {{ $d['price'] }}</p>
                                            <p class="text-xs tabular-nums {{ $d['tone'] }}">{{ $d['stock'] }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                            class="mr-auto rounded-full px-3 py-1 text-xs font-semibold {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">{{ $product->is_active ? __('Active') : __('Inactive') }}</button>
                                        @if ((int) $product->type === 0)
                                            <button type="button" wire:click="openVariants('{{ $product->id }}')"
                                                aria-label="{{ __('Manage versions') }}" class="pf-icon-btn"><i
                                                    class="bi bi-layers"></i></button>
                                        @endif
                                        <a href="{{ route('admin.products.edit', $product->id) }}" wire:navigate
                                            aria-label="{{ __('Edit') }}" class="pf-icon-btn"><i
                                                class="bi bi-pencil-square"></i></a>
                                        <button type="button" wire:click="confirmDelete('{{ $product->id }}')"
                                            aria-label="{{ __('Delete') }}" class="pf-icon-btn"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div
                class="rounded-b-2xl border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$products" />
            </div>
        @endif
    </div>

    {{-- Variants / serials pop-up --}}
    @php $variantProduct = $variantProductId ? $products->getCollection()->firstWhere('id', $variantProductId) : null; @endphp
    @if ($variantProduct)
        @include('livewire.admin.catalog.partials.variant-modal', [
            'variants' => $variantsByProduct->get($variantProduct->id, collect()),
        ])
    @endif

    {{-- Image preview --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg"><i
                    class="bi bi-x-lg"></i></button>
        </figure>
    </div>
</div>
