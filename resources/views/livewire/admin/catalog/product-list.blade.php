@php
    $img = app(\App\Services\ImageUploadService::class);
    $imgUrl = fn($path) => $path ? $img->url($path) : null;
    $productImg = fn($p) => $p->image_url ? $img->url($p->image_url) : ($p->image_link ?: null);
    $variantImg = fn($v) => $v->image_url ? $img->url($v->image_url) : ($v->image_link ?: null);
    $isPlatform = !$this->scopedClientId;
    $cols = 7;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($p) => mb_strtoupper(mb_substr($p->name_en, 0, 2));
    $money = fn($v) => number_format((float) $v, 2);
    $typeMeta = fn($type) => match ((int) $type) {
        1 => [
            'label' => __('Service'),
            'icon' => 'bi-stars',
            'class' =>
                'bg-sky-50 text-sky-700 ring-sky-200/60 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/20',
        ],
        2 => [
            'label' => __('Combo'),
            'icon' => 'bi-boxes',
            'class' =>
                'bg-violet-50 text-violet-700 ring-violet-200/60 dark:bg-violet-500/15 dark:text-violet-300 dark:ring-violet-500/20',
        ],
        default => null,
    };

    $typeOptions = [
        ['id' => '0', 'name_en' => __('Standard')],
        ['id' => '1', 'name_en' => __('Service')],
        ['id' => '2', 'name_en' => __('Combo')],
    ];
@endphp

<div class="space-y-6" x-data="{ preview: null }">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $isPlatform
                    ? __('Manage standard items, services, and combos across all clients.')
                    : __('Manage your catalog, variants, services, and combo sets.') }}
            </p>
        </div>

        <a href="{{ route('admin.products.create') }}" wire:navigate
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 active:scale-[.99]">
            <i class="bi bi-plus-lg"></i> {{ __('New product') }}
        </a>
    </div>

    {{-- Summary KPI tiles --}}
    @php
        $tiles = [
            [
                'click' => "\$set('status', '')",
                'selected' => $status === '',
                'label' => __('All products'),
                'value' => $stats['total'],
                'icon' => 'bi-box-seam',
                'tone' => 'indigo',
            ],
            [
                'click' => "\$set('status', '1')",
                'selected' => $status === '1',
                'label' => __('Active'),
                'value' => $stats['active'],
                'icon' => 'bi-check2-circle',
                'tone' => 'emerald',
            ],
            [
                'click' => "\$set('status', '0')",
                'selected' => $status === '0',
                'label' => __('Inactive'),
                'value' => $stats['inactive'],
                'icon' => 'bi-pause-circle',
                'tone' => 'slate',
            ],
            [
                'click' => null,
                'selected' => false,
                'label' => __('Total variants'),
                'value' => $stats['variants'],
                'icon' => 'bi-layers',
                'tone' => 'amber',
            ],
        ];
        $tones = [
            'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
            'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
            'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
            'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ];
    @endphp
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <button type="button"
                @if ($tile['click']) wire:click="{{ $tile['click'] }}" @else disabled @endif
                class="group flex items-center gap-3.5 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $tile['click'] ? 'hover:-translate-y-0.5 hover:shadow-md hover:shadow-slate-900/5' : 'cursor-default' }}
                       {{ $tile['selected'] ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}">
                    <i class="bi {{ $tile['icon'] }}"></i>
                </span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tabular-nums tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                    <span
                        class="mt-1 block truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Main Table Card --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Filters Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" id=""
                    placeholder="{{ __('Search product name (EN / KH)…') }}" class="{{ $input }} pl-10">
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap sm:items-center">
                @if ($isPlatform)
                    <div class="sm:w-48">
                        <x-searchable-select wire:model.live="clientFilter" :options="$this->filterClients" subLabelKey="name_kh"
                            :placeholder="__('All clients')" />
                    </div>
                @endif

                <div class="sm:w-48">
                    <x-searchable-select wire:model.live="categoryFilter" :options="$filterCategories" :placeholder="__('All categories')" />
                </div>

                <div class="col-span-2 sm:w-40">
                    <x-searchable-select wire:model.live="typeFilter" :options="$typeOptions" :placeholder="__('All types')" />
                </div>

                @if (
                    $status !== '' ||
                        $typeFilter !== '' ||
                        $categoryFilter !== '' ||
                        $search !== '' ||
                        ($isPlatform && $clientFilter !== ''))
                    <button type="button"
                        wire:click="$set('status', ''); $set('typeFilter', ''); $set('categoryFilter', ''); $set('search', ''); $set('clientFilter', '')"
                        class="col-span-2 inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300 sm:col-span-1">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,typeFilter,clientFilter,categoryFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-box-seam"></i>
                </span>
                <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('No products found') }}
                </p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try adjusting your search or filters, or create a new product.') }}
                </p>
                <a href="{{ route('admin.products.create') }}" wire:navigate
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500">
                    <i class="bi bi-plus-lg"></i> {{ __('New product') }}
                </a>
            </div>
        @else
            @php $n = $products->firstItem() - 1; @endphp

            {{-- Desktop Table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                            <th class="w-12 py-3.5 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Product') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Category / Brand') }}</th>
                            <th class="px-3 py-3.5 text-right font-semibold">{{ __('Base price') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Variants / Items') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3.5 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>

                    @foreach ($groups as $groupId => $items)
                        @php $client = $items->first()->client; @endphp

                        @if ($isGrouped)
                            <tbody wire:key="gh-{{ $groupId }}">
                                <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 transition hover:bg-slate-100/70 dark:border-white/5 dark:bg-white/[0.04] dark:hover:bg-white/[0.07]"
                                    @click="closed['{{ $groupId }}'] = ! closed['{{ $groupId }}']">
                                    <td colspan="{{ $cols }}" class="px-5 py-2.5">
                                        <div class="flex items-center gap-3">
                                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                                :class="closed['{{ $groupId }}'] ? '-rotate-90' : ''"></i>
                                            @php $clientLogo = $imgUrl($client?->logo); @endphp
                                            @if ($clientLogo)
                                                <img src="{{ $clientLogo }}" alt="" loading="lazy"
                                                    class="h-7 w-7 shrink-0 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                            @else
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                                    {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                                                </span>
                                            @endif
                                            <span
                                                class="font-semibold text-slate-900 dark:text-white">{{ $client?->name_en ?? __('Unknown client') }}</span>
                                            @if ($client?->name_kh)
                                                <span
                                                    class="text-xs text-slate-500 dark:text-slate-400">{{ $client->name_kh }}</span>
                                            @endif
                                            <span
                                                class="ml-auto rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ trans_choice('{1} :count product|[2,*] :count products', $items->count()) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endif

                        <tbody wire:key="gb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            @if ($isGrouped) x-show="! closed['{{ $groupId }}']" @endif>
                            @foreach ($items as $product)
                                @php
                                    $n++;
                                    $pImg = $productImg($product);
                                    $badge = $typeMeta($product->type);
                                @endphp
                                <tr wire:key="product-{{ $product->id }}"
                                    class="group transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if ($pImg)
                                                <button type="button" title="{{ __('Preview image') }}"
                                                    @click="preview = { src: @js($pImg), name: @js($product->name_en) }"
                                                    class="relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $pImg }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500/90 to-violet-600/90 text-xs font-bold text-white">
                                                    {{ $letters($product) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $product->name_en }}</p>
                                                    @if ($badge)
                                                        <span
                                                            class="inline-flex shrink-0 items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase ring-1 {{ $badge['class'] }}">
                                                            <i class="bi {{ $badge['icon'] }}"></i>
                                                            {{ $badge['label'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $product->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <p class="font-medium text-slate-700 dark:text-slate-200">
                                            {{ $product->category?->name_en ?? '—' }}</p>
                                        <p class="text-xs text-slate-400">{{ $product->brand?->name_en ?? '—' }}</p>
                                    </td>

                                    <td
                                        class="px-3 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        ${{ $money($product->base_price) }}
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" wire:click="openVariants('{{ $product->id }}')"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200/60 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20">
                                                <i class="bi bi-layers"></i> {{ $product->variants_count }}
                                            </button>
                                            @if ((int) $product->type === 2)
                                                <span title="{{ __('Combo items') }}"
                                                    class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200/60 dark:bg-violet-500/15 dark:text-violet-300 dark:ring-violet-500/20">
                                                    <i class="bi bi-boxes"></i> {{ $product->combo_items_count }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                            role="switch"
                                            aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                            class="inline-flex items-center gap-2">
                                            <span
                                                class="relative h-5 w-9 shrink-0 rounded-full transition {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $product->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="text-xs font-semibold {{ $product->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                                {{ $product->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            <a href="{{ route('admin.products.edit', $product->id) }}" wire:navigate
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <button type="button" wire:click="confirmDelete('{{ $product->id }}')"
                                                title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($groups as $groupId => $items)
                    @php $client = $items->first()->client; @endphp

                    @if ($isGrouped)
                        <button type="button" wire:key="mgh-{{ $groupId }}"
                            @click="closed['{{ $groupId }}'] = ! closed['{{ $groupId }}']"
                            class="flex w-full items-center gap-2.5 bg-slate-50/80 px-4 py-2.5 text-left dark:bg-white/[0.04]">
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                :class="closed['{{ $groupId }}'] ? '-rotate-90' : ''"></i>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $client?->name_en ?? __('Unknown client') }}
                            </span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ $items->count() }}
                            </span>
                        </button>
                    @endif

                    <div wire:key="mgb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        @if ($isGrouped) x-show="! closed['{{ $groupId }}']" @endif>
                        @foreach ($items as $product)
                            @php
                                $pImg = $productImg($product);
                                $badge = $typeMeta($product->type);
                            @endphp
                            <div wire:key="product-m-{{ $product->id }}" class="space-y-3 p-4">
                                <div class="flex items-start gap-3">
                                    @if ($pImg)
                                        <button type="button"
                                            @click="preview = { src: @js($pImg), name: @js($product->name_en) }"
                                            class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                            <img src="{{ $pImg }}" alt="" loading="lazy"
                                                class="h-full w-full object-cover">
                                        </button>
                                    @else
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                            {{ $letters($product) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $product->name_en }}</p>
                                            @if ($badge)
                                                <span
                                                    class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase ring-1 {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                            @endif
                                        </div>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $product->category?->name_en ?? '—' }} ·
                                            {{ $product->brand?->name_en ?? '—' }}
                                        </p>
                                        <p
                                            class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                            ${{ $money($product->base_price) }}
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $product->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>

                                <div class="flex gap-2">
                                    <button type="button" wire:click="openVariants('{{ $product->id }}')"
                                        class="flex-1 rounded-xl bg-amber-50 py-2 text-xs font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                        {{ __('Variants') }} ({{ $product->variants_count }})
                                    </button>
                                    <a href="{{ route('admin.products.edit', $product->id) }}" wire:navigate
                                        class="flex-1 rounded-xl bg-slate-100 py-2 text-center text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                        {{ __('Edit') }}
                                    </a>
                                    <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                        aria-label="{{ __('Toggle status') }}"
                                        class="rounded-xl bg-slate-100 px-3 py-2 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                        <i
                                            class="bi {{ $product->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    </button>
                                    <button type="button" wire:click="confirmDelete('{{ $product->id }}')"
                                        aria-label="{{ __('Delete') }}"
                                        class="rounded-xl bg-rose-50 px-3 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Pill Pagination Footer --}}
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$products" />
            </div>
        @endif
    </div>

    {{-- Variants Modal --}}
    @if ($variantProduct)
        @php
            $vActive = $variants->where('is_active', true)->count();
            $vMin = $variants->min('price');
            $vMax = $variants->max('price');
            $vpImg = $productImg($variantProduct);
            $isHex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c);
        @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" x-data="{ show: false }"
            x-init="$nextTick(() => show = true)">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <div role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-3xl bg-slate-50 shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-950 dark:ring-white/10 sm:rounded-3xl">

                {{-- Modal Header --}}
                <div
                    class="flex flex-wrap items-center gap-4 border-b border-slate-100 bg-white px-6 py-5 dark:border-white/10 dark:bg-slate-900">
                    @if ($vpImg)
                        <img src="{{ $vpImg }}" alt=""
                            class="h-14 w-14 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                    @else
                        <span
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">
                            {{ $letters($variantProduct) }}
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-500">{{ __('Variants') }}
                        </p>
                        <h2 class="truncate text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $variantProduct->name_en }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Base price') }} <span
                                class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">${{ $money($variantProduct->base_price) }}</span>
                        </p>
                    </div>

                    <div class="hidden items-center gap-2 sm:flex">
                        <span class="rounded-xl bg-slate-100 px-3 py-1.5 text-center dark:bg-white/10">
                            <span
                                class="block text-sm font-bold leading-none text-slate-900 dark:text-white">{{ $variants->count() }}</span>
                            <span
                                class="text-[10px] font-medium text-slate-500 dark:text-slate-400">{{ __('Total') }}</span>
                        </span>
                        <span class="rounded-xl bg-emerald-50 px-3 py-1.5 text-center dark:bg-emerald-500/10">
                            <span
                                class="block text-sm font-bold leading-none text-emerald-700 dark:text-emerald-300">{{ $vActive }}</span>
                            <span
                                class="text-[10px] font-medium text-emerald-600/80 dark:text-emerald-300/70">{{ __('Active') }}</span>
                        </span>
                        @if ($variants->isNotEmpty())
                            <span class="rounded-xl bg-amber-50 px-3 py-1.5 text-center dark:bg-amber-500/10">
                                <span
                                    class="block text-sm font-bold leading-none tabular-nums text-amber-700 dark:text-amber-300">
                                    {{ $vMin == $vMax ? '$' . $money($vMin) : '$' . $money($vMin) . ' – $' . $money($vMax) }}
                                </span>
                                <span
                                    class="text-[10px] font-medium text-amber-600/80 dark:text-amber-300/70">{{ __('Price range') }}</span>
                            </span>
                        @endif
                    </div>

                    <button type="button" wire:click="closeVariants" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ trans_choice('{0} No variants|{1} :count variant|[2,*] :count variants', $variants->count()) }}
                        </p>
                        @unless ($showVariantForm)
                            <button type="button" wire:click="newVariant"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110">
                                <i class="bi bi-plus-lg"></i> {{ __('Add variant') }}
                            </button>
                        @endunless
                    </div>

                    {{-- Variant Create / Edit Form --}}
                    @if ($showVariantForm)
                        <form wire:submit="saveVariant"
                            class="space-y-4 rounded-2xl bg-white p-5 ring-2 ring-indigo-500/30 dark:bg-slate-900">
                            <div class="flex items-center justify-between">
                                <p class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                        <i class="bi {{ $variantId ? 'bi-pencil' : 'bi-plus-lg' }}"></i>
                                    </span>
                                    {{ $variantId ? __('Edit variant') : __('New variant') }}
                                </p>
                                <button type="button" wire:click="resetVariantForm"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>

                            <div class="grid gap-5 lg:grid-cols-[10rem_minmax(0,1fr)]">
                                {{-- Variant Image (File or URL) --}}
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span
                                            class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Image') }}</span>
                                        <div
                                            class="inline-flex rounded-lg bg-slate-100 p-0.5 text-[11px] font-semibold dark:bg-white/10">
                                            <button type="button" wire:click="$set('v_imageMode', 'upload')"
                                                class="rounded-md px-2 py-0.5 transition {{ $v_imageMode === 'upload' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ __('File') }}
                                            </button>
                                            <button type="button" wire:click="$set('v_imageMode', 'url')"
                                                class="rounded-md px-2 py-0.5 transition {{ $v_imageMode === 'url' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ __('URL') }}
                                            </button>
                                        </div>
                                    </div>

                                    @if ($v_imageMode === 'upload')
                                        <div
                                            class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                                            @if ($v_image && method_exists($v_image, 'temporaryUrl'))
                                                <img src="{{ $v_image->temporaryUrl() }}"
                                                    class="h-full w-full object-cover" alt="">
                                            @elseif ($v_existingImage)
                                                <img src="{{ $v_existingImage }}" class="h-full w-full object-cover"
                                                    alt="">
                                            @else
                                                <div
                                                    class="flex h-full w-full flex-col items-center justify-center gap-1 border-2 border-dashed border-slate-300 p-3 text-center dark:border-white/15">
                                                    <i class="bi bi-cloud-arrow-up text-lg text-indigo-500"></i>
                                                    <p class="text-[11px] font-semibold text-slate-500">
                                                        {{ __('Upload') }}</p>
                                                </div>
                                            @endif
                                            <input type="file" wire:model="v_image"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                            <div wire:loading.flex wire:target="v_image"
                                                class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                                                <i class="bi bi-arrow-repeat animate-spin text-xl text-indigo-500"></i>
                                            </div>
                                        </div>
                                        @error('v_image')
                                            <p class="text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    @else
                                        <div
                                            class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                                            @if (trim($v_image_link) !== '')
                                                <img src="{{ $v_image_link }}" class="h-full w-full object-cover"
                                                    alt="" onerror="this.style.display='none'">
                                            @else
                                                <div
                                                    class="flex h-full w-full flex-col items-center justify-center gap-1 p-3 text-center text-slate-400">
                                                    <i class="bi bi-image text-xl"></i>
                                                    <p class="text-[10px]">{{ __('Paste URL') }}</p>
                                                </div>
                                            @endif
                                        </div>
                                        <input type="url" wire:model.live.debounce.400ms="v_image_link"
                                            placeholder="https://..." aria-label="{{ __('Variant image URL') }}"
                                            class="{{ $input }} py-1.5 text-xs">
                                        @error('v_image_link')
                                            <p class="text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    @endif

                                    @if ($v_existingImage || $v_image || trim($v_image_link) !== '')
                                        <button type="button" wire:click="clearVariantImage"
                                            class="w-full rounded-lg py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                            <i class="bi bi-trash3 mr-1"></i>{{ __('Remove') }}
                                        </button>
                                    @endif
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div>
                                        <label
                                            class="{{ $label }}">{{ !$variantId && $v_size_ids ? __('SKU prefix') : __('SKU') }}</label>
                                        <input type="text" wire:model.live.debounce.300ms="v_sku"
                                            class="{{ $input }} font-mono" placeholder="sku-01">
                                        @error('v_sku')
                                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Barcode') }}</label>
                                        <input type="text" wire:model="v_barcode" @disabled(!$variantId && count($v_size_ids) > 1)
                                            class="{{ $input }} font-mono">
                                        @error('v_barcode')
                                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Name (English)') }} <span
                                                class="text-rose-500">*</span></label>
                                        <input type="text" wire:model.live.debounce.300ms="v_name_en"
                                            class="{{ $input }}">
                                        @error('v_name_en')
                                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                                        <input type="text" wire:model="v_name_kh" class="{{ $input }}">
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Color') }}</label>
                                        <x-searchable-select wire:model="v_color_id" :options="$this->colors"
                                            :placeholder="__('None')" />
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Selling price') }} <span
                                                class="text-rose-500">*</span></label>
                                        <input type="number" step="0.01" min="0"
                                            wire:model.live.debounce.300ms="v_price"
                                            class="{{ $input }} tabular-nums">
                                        @error('v_price')
                                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Cost price') }}</label>
                                        <input type="number" step="0.01" min="0"
                                            wire:model.live.debounce.300ms="v_cost_price"
                                            class="{{ $input }} tabular-nums">
                                    </div>
                                </div>
                            </div>

                            <div>
                                <span class="{{ $label }}">{{ __('Sizes') }}</span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($this->sizes as $s)
                                        <label wire:key="size-chip-{{ $s->id }}" class="cursor-pointer">
                                            <input type="checkbox" value="{{ $s->id }}"
                                                wire:model.live="v_size_ids" class="peer sr-only">
                                            <span
                                                class="block min-w-10 rounded-xl bg-slate-50 px-3 py-1.5 text-center text-xs font-semibold text-slate-600 ring-1 ring-slate-200 transition peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                                                {{ $s->name_en }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($this->skuPreview)
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs text-slate-400">{{ __('SKUs:') }}</span>
                                        @foreach ($this->skuPreview as $sku)
                                            <span
                                                class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $sku }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div
                                class="flex items-center justify-between border-t border-slate-100 pt-4 dark:border-white/10">
                                <label class="inline-flex cursor-pointer items-center gap-3">
                                    <input type="checkbox" wire:model="v_is_active" class="peer sr-only">

                                    <div
                                        class="relative h-6 w-11 rounded-full bg-slate-300 transition-colors after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:bg-indigo-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/20 dark:bg-slate-600 dark:peer-checked:bg-indigo-500">
                                    </div>

                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">
                                        {{ __('Active') }}
                                    </span>
                                </label>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="resetVariantForm"
                                        class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="saveVariant"
                                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60">
                                        {{ $variantId ? __('Update variant') : __('Save variant') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif

                    {{-- Variant Cards --}}
                    @if ($variants->isEmpty())
                        @unless ($showVariantForm)
                            <div
                                class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-white px-6 py-12 text-center dark:border-white/10 dark:bg-slate-900">
                                <i class="bi bi-layers text-3xl text-amber-500"></i>
                                <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ __('No variants yet') }}</p>
                                <button type="button" wire:click="newVariant"
                                    class="mt-3 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white dark:bg-white dark:text-slate-900">
                                    <i class="bi bi-plus-lg"></i> {{ __('Add first variant') }}
                                </button>
                            </div>
                        @endunless
                    @else
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($variants as $v)
                                @php
                                    $hex = $isHex($v->color?->code) ? $v->color->code : null;
                                    $vImg = $variantImg($v);
                                @endphp
                                <div wire:key="variant-{{ $v->id }}"
                                    class="flex flex-col justify-between rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 transition hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10 {{ $v->is_active ? '' : 'opacity-65' }}">
                                    <div class="flex items-start gap-3">
                                        @if ($vImg)
                                            <button type="button"
                                                @click="preview = { src: @js($vImg), name: @js($v->name_en) }"
                                                class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $vImg }}" alt=""
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <span
                                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl ring-1 ring-black/10 {{ $hex ? '' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}"
                                                @if ($hex) style="background-color: {{ $hex }}" @endif>
                                                @unless ($hex)
                                                    <i class="bi bi-palette"></i>
                                                @endunless
                                            </span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ $v->name_en }}</p>
                                            <p class="truncate font-mono text-[11px] text-slate-400">
                                                {{ $v->sku }}</p>
                                        </div>
                                        <div class="flex gap-0.5">
                                            <button type="button" wire:click="editVariant('{{ $v->id }}')"
                                                class="rounded-lg p-1.5 text-slate-400 hover:bg-indigo-50 hover:text-indigo-600"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            <button type="button"
                                                wire:click="confirmDeleteVariant('{{ $v->id }}')"
                                                class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><i
                                                    class="bi bi-trash3"></i></button>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @if ($v->size)
                                            <span
                                                class="rounded-md bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $v->size->name_en }}</span>
                                        @endif
                                        @if ($v->color)
                                            <span
                                                class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $v->color->name_en }}</span>
                                        @endif
                                    </div>

                                    <div
                                        class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-white/10">
                                        <div>
                                            <p class="text-base font-bold tabular-nums text-slate-900 dark:text-white">
                                                ${{ $money($v->price) }}</p>
                                            <p class="text-[11px] text-slate-400">{{ __('Cost') }}
                                                ${{ $money($v->cost_price) }}</p>
                                        </div>
                                        <button type="button" wire:click="toggleVariant('{{ $v->id }}')"
                                            role="switch" aria-checked="{{ $v->is_active ? 'true' : 'false' }}">
                                            <span
                                                class="relative block h-5 w-9 rounded-full transition {{ $v->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $v->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div
                    class="flex justify-end border-t border-slate-100 bg-white px-6 py-4 dark:border-white/10 dark:bg-slate-900">
                    <button type="button" wire:click="closeVariants"
                        class="rounded-xl bg-slate-100 px-5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200">
                        {{ __('Close') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Image Lightbox --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl ring-1 ring-white/20">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </figure>
    </div>
</div>
