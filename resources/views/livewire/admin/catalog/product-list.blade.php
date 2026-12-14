@php
    $img = app(\App\Services\ImageUploadService::class);
    $imgUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $cols = 7;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($p) => mb_strtoupper(mb_substr($p->name_en, 0, 2));
    $money = fn($v) => number_format((float) $v, 2);
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform
                ? __('Manage the products of every client, with their variants.')
                : __('Manage your products and their variants.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New product') }}
        </button>
    </div>

    {{-- Summary tiles (status tiles double as filters) --}}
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
                'label' => __('Variants'),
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
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $tile['click'] ? 'hover:shadow-md hover:shadow-slate-900/5' : 'cursor-default' }}
                       {{ $tile['selected'] ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}">
                    <i class="bi {{ $tile['icon'] }}"></i>
                </span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search product…') }}"
                    class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-52">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($this->filterClients as $c)
                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="categoryFilter" aria-label="{{ __('Filter by category') }}"
                class="{{ $input }} lg:w-52">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($filterCategories as $c)
                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                @endforeach
            </select>

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,clientFilter,categoryFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-box-seam"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No products found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $products->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Product') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Category / Brand') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Base price') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Variants') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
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
                                                <button type="button" aria-label="{{ __('Preview logo') }}"
                                                    @click.stop="preview = { src: @js($clientLogo), name: @js($client->name_en) }"
                                                    class="h-8 w-8 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $clientLogo }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                                    {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <span
                                                    class="font-semibold text-slate-900 dark:text-white">{{ $client?->name_en ?? __('Unknown client') }}</span>
                                                @if ($client?->name_kh)
                                                    <span
                                                        class="ml-1.5 text-xs text-slate-500 dark:text-slate-400">{{ $client->name_kh }}</span>
                                                @endif
                                            </div>
                                            @if ($client && !$client->is_active)
                                                <span
                                                    class="rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ __('Client inactive') }}</span>
                                            @endif
                                            <span
                                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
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
                                    $pImg = $imgUrl($product->image_url);
                                @endphp
                                <tr wire:key="product-{{ $product->id }}"
                                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if ($pImg)
                                                <button type="button" title="{{ __('Preview image') }}"
                                                    aria-label="{{ __('Preview image') }}"
                                                    @click="preview = { src: @js($pImg), name: @js($product->name_en) }"
                                                    class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $pImg }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                    <span
                                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                            class="bi bi-arrows-fullscreen text-xs"></i></span>
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($product) }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $product->name_en }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $product->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <p class="text-slate-700 dark:text-slate-200">
                                            {{ $product->category?->name_en ?? '—' }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ $product->brand?->name_en ?? '—' }}</p>
                                    </td>

                                    <td
                                        class="px-3 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ $money($product->base_price) }}</td>

                                    <td class="px-3 py-3.5">
                                        <button type="button" wire:click="openVariants('{{ $product->id }}')"
                                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:hover:bg-amber-500/25">
                                            <i class="bi bi-layers"></i> {{ $product->variants_count }}
                                        </button>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                            role="switch"
                                            aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                            title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $product->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="text-xs font-semibold {{ $product->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ $product->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" wire:click="edit('{{ $product->id }}')"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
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

            {{-- Mobile: compact rows, same grouping --}}
            <div class="md:hidden">
                @foreach ($groups as $groupId => $items)
                    @php $client = $items->first()->client; @endphp

                    @if ($isGrouped)
                        <button type="button" wire:key="mgh-{{ $groupId }}"
                            @click="closed['{{ $groupId }}'] = ! closed['{{ $groupId }}']"
                            class="flex w-full items-center gap-2.5 border-y border-slate-100 bg-slate-50/70 px-4 py-2.5 text-left dark:border-white/5 dark:bg-white/[0.04]">
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                :class="closed['{{ $groupId }}'] ? '-rotate-90' : ''"></i>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $client?->name_en ?? __('Unknown client') }}
                            </span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                        </button>
                    @endif

                    <div wire:key="mgb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        @if ($isGrouped) x-show="! closed['{{ $groupId }}']" @endif>
                        @foreach ($items as $product)
                            @php $pImg = $imgUrl($product->image_url); @endphp
                            <div wire:key="product-m-{{ $product->id }}" class="space-y-3 p-4">
                                <div class="flex items-center gap-3">
                                    @if ($pImg)
                                        <button type="button" aria-label="{{ __('Preview image') }}"
                                            @click="preview = { src: @js($pImg), name: @js($product->name_en) }"
                                            class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                            <img src="{{ $pImg }}" alt="" loading="lazy"
                                                class="h-full w-full object-cover">
                                        </button>
                                    @else
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($product) }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $product->name_en }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $product->category?->name_en ?? '—' }} ·
                                            {{ $product->brand?->name_en ?? '—' }}</p>
                                        <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                            {{ $money($product->base_price) }}</p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $product->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="openVariants('{{ $product->id }}')"
                                        class="flex-1 rounded-xl bg-amber-50 py-2 text-sm font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                        {{ __('Variants') }} ({{ $product->variants_count }})</button>
                                    <button type="button" wire:click="edit('{{ $product->id }}')"
                                        class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                    <button type="button" wire:click="toggleStatus('{{ $product->id }}')"
                                        aria-label="{{ __('Toggle status') }}"
                                        class="rounded-xl bg-slate-100 px-3.5 py-2 text-slate-700 dark:bg-white/10 dark:text-slate-200"><i
                                            class="bi {{ $product->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i></button>
                                    <button type="button" wire:click="confirmDelete('{{ $product->id }}')"
                                        aria-label="{{ __('Delete') }}"
                                        class="rounded-xl bg-rose-50 px-3.5 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                            class="bi bi-trash3"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $products->firstItem(), 'to' => $products->lastItem(), 'total' => $products->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($products->hasPages())
                        <div>{{ $products->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}">{{ $pageSize }} / {{ __('page') }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    {{-- Create / edit modal (closes only with the close buttons) --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" x-data="{ show: false, drag: false }"
            x-init="$nextTick(() => show = true)">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                {{-- Header --}}
                <div
                    class="relative flex items-center gap-4 overflow-hidden border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-box-seam' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit product') : __('New product') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $editingId ? __('Update the details of this product.') : __('Fill in the details to add a product to the catalog.') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 hover:ring-rose-200 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                {{-- Body --}}
                <div class="grid gap-6 overflow-y-auto px-6 py-6 lg:grid-cols-[13rem_minmax(0,1fr)]">

                    {{-- Image column --}}
                    <div>
                        <span class="{{ $label }}">{{ __('Product image') }}</span>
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
                                        class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-lg text-indigo-500 shadow-sm dark:bg-slate-800"><i
                                            class="bi bi-cloud-arrow-up"></i></span>
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ __('Drop an image or click') }}</p>
                                    <p class="text-[11px] text-slate-400">{{ __('JPG, PNG, WebP · 5 MB') }}</p>
                                </div>
                            @endif

                            <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp"
                                class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                title="{{ __('Choose image') }}">

                            <div wire:loading.flex wire:target="image"
                                class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                                <i class="bi bi-arrow-repeat animate-spin text-2xl text-indigo-500"></i>
                            </div>
                        </div>

                        @if ($existingImage || $image)
                            <button type="button" wire:click="clearImage"
                                class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                <i class="bi bi-trash3"></i> {{ __('Remove image') }}
                            </button>
                        @endif
                        @if ($remove_image && !$image)
                            <p class="mt-1 text-center text-[11px] text-amber-600 dark:text-amber-300">
                                {{ __('Image will be removed on save.') }}</p>
                        @endif
                        @error('image')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Fields column --}}
                    <div class="space-y-6">

                        {{-- Basic info --}}
                        <section class="space-y-4">
                            <h3
                                class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <i class="bi bi-type"></i> {{ __('Basic info') }}
                                <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }}
                                        <span class="text-rose-500">*</span></label>
                                    <input id="name_en" type="text" wire:model="name_en"
                                        class="{{ $input }}" placeholder="{{ __('e.g. Classic T-Shirt') }}"
                                        autofocus>
                                    @error('name_en')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="name_kh"
                                        class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                                    <input id="name_kh" type="text" wire:model="name_kh"
                                        class="{{ $input }}">
                                    @error('name_kh')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="description"
                                    class="{{ $label }}">{{ __('Description') }}</label>
                                <textarea id="description" rows="3" wire:model="description" class="{{ $input }} resize-none"
                                    placeholder="{{ __('Short description (optional)') }}"></textarea>
                                @error('description')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </section>

                        {{-- Classification --}}
                        <section class="space-y-4">
                            <h3
                                class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <i class="bi bi-diagram-3"></i> {{ __('Classification') }}
                                <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>

                            @if ($isPlatform)
                                <div>
                                    <label for="client_id" class="{{ $label }}">{{ __('Client') }} <span
                                            class="text-rose-500">*</span></label>
                                    <select id="client_id" wire:model.live="client_id" class="{{ $input }}"
                                        @disabled($editingId)>
                                        <option value="">{{ __('Select client') }}</option>
                                        @foreach ($this->clientOptions as $c)
                                            <option value="{{ $c->id }}">
                                                {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($editingId)
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ __('This cannot be changed after creation.') }}</p>
                                    @endif
                                    @error('client_id')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="category_id"
                                        class="{{ $label }}">{{ __('Category') }}</label>
                                    <select id="category_id" wire:model="category_id" class="{{ $input }}"
                                        @disabled($isPlatform && $client_id === '')>
                                        <option value="">{{ __('None') }}</option>
                                        @foreach ($formCategories as $c)
                                            <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                        @endforeach
                                    </select>
                                    @error('category_id')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="brand_id" class="{{ $label }}">{{ __('Brand') }}</label>
                                    <select id="brand_id" wire:model="brand_id" class="{{ $input }}"
                                        @disabled($isPlatform && $client_id === '')>
                                        <option value="">{{ __('None') }}</option>
                                        @foreach ($formBrands as $b)
                                            <option value="{{ $b->id }}">{{ $b->name_en }}</option>
                                        @endforeach
                                    </select>
                                    @error('brand_id')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            @if ($isPlatform && $client_id === '')
                                <p class="flex items-center gap-1.5 text-xs text-slate-400"><i
                                        class="bi bi-info-circle"></i>
                                    {{ __('Select a client to load its categories and brands.') }}</p>
                            @endif
                        </section>

                        {{-- Pricing & status --}}
                        <section class="space-y-4">
                            <h3
                                class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <i class="bi bi-tag"></i> {{ __('Pricing & status') }}
                                <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                            </h3>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="base_price" class="{{ $label }}">{{ __('Base price') }}
                                        <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span
                                            class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">$</span>
                                        <input id="base_price" type="number" step="0.01" min="0"
                                            wire:model="base_price" class="{{ $input }} pl-8 tabular-nums"
                                            placeholder="0.00">
                                    </div>
                                    @error('base_price')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <span class="{{ $label }}">{{ __('Visibility') }}</span>
                                    <label
                                        class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 ring-1 ring-slate-200 transition hover:ring-indigo-300 dark:bg-slate-800/60 dark:ring-white/10">
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">
                                            {{ $is_active ? __('Active') : __('Inactive') }}</span>
                                        <input type="checkbox" wire:model.live="is_active" class="peer sr-only">
                                        <span
                                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                                    </label>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Footer --}}
                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,image"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create product') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Variants modal (closes only with the close buttons) --}}
    @if ($variantProduct)
        @php
            $vActive = $variants->where('is_active', true)->count();
            $vMin = $variants->min('price');
            $vMax = $variants->max('price');
            $vpImg = $imgUrl($variantProduct->image_url);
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

                {{-- Header --}}
                <div
                    class="flex flex-wrap items-center gap-4 border-b border-slate-100 bg-white px-6 py-5 dark:border-white/10 dark:bg-slate-900">
                    @if ($vpImg)
                        <img src="{{ $vpImg }}" alt=""
                            class="h-14 w-14 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                    @else
                        <span
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">{{ $letters($variantProduct) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-500">
                            {{ __('Variants') }}</p>
                        <h2 class="truncate text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $variantProduct->name_en }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Base price') }}
                            <span
                                class="font-semibold tabular-nums text-slate-700 dark:text-slate-200">{{ $money($variantProduct->base_price) }}</span>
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
                                    {{ $vMin == $vMax ? $money($vMin) : $money($vMin) . ' – ' . $money($vMax) }}</span>
                                <span
                                    class="text-[10px] font-medium text-amber-600/80 dark:text-amber-300/70">{{ __('Price range') }}</span>
                            </span>
                        @endif
                    </div>

                    <button type="button" wire:click="closeVariants" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-rose-500/15">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">

                    {{-- Toolbar --}}
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ trans_choice('{0} No variants|{1} :count variant|[2,*] :count variants', $variants->count()) }}
                        </p>
                        @unless ($showVariantForm)
                            <button type="button" wire:click="newVariant"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110">
                                <i class="bi bi-plus-lg"></i> {{ __('Add variant') }}
                            </button>
                        @endunless
                    </div>

                    {{-- Variant form --}}
                    @if ($showVariantForm)
                        <form wire:submit="saveVariant" x-data="{ drag: false }" x-init="$nextTick(() => $el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }))"
                            class="space-y-4 rounded-2xl bg-white p-5 ring-2 ring-indigo-500/30 dark:bg-slate-900">
                            <div class="flex items-center justify-between">
                                <p class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                                            class="bi {{ $variantId ? 'bi-pencil' : 'bi-plus-lg' }}"></i></span>
                                    {{ $variantId ? __('Edit variant') : __('New variant') }}
                                </p>
                                <button type="button" wire:click="resetVariantForm"
                                    aria-label="{{ __('Cancel') }}"
                                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10"><i
                                        class="bi bi-x-lg"></i></button>
                            </div>

                            <div class="grid gap-5 lg:grid-cols-[9rem_minmax(0,1fr)]">
                                {{-- Variant image --}}
                                <div>
                                    <span class="{{ $label }}">{{ __('Variant image') }}</span>
                                    <div class="relative aspect-square overflow-hidden rounded-2xl ring-1 transition"
                                        :class="drag ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/10' :
                                            'bg-slate-50 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10'"
                                        @dragover.prevent="drag = true" @dragleave.prevent="drag = false"
                                        @drop="drag = false">

                                        @if ($v_image && method_exists($v_image, 'temporaryUrl'))
                                            <img src="{{ $v_image->temporaryUrl() }}"
                                                class="h-full w-full object-cover" alt="">
                                        @elseif ($v_existingImage)
                                            <img src="{{ $v_existingImage }}" class="h-full w-full object-cover"
                                                alt="">
                                        @else
                                            <div
                                                class="flex h-full w-full flex-col items-center justify-center gap-1.5 border-2 border-dashed border-slate-300 p-3 text-center dark:border-white/15">
                                                <span
                                                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-base text-indigo-500 shadow-sm dark:bg-slate-800"><i
                                                        class="bi bi-cloud-arrow-up"></i></span>
                                                <p
                                                    class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                                    {{ __('Drop an image or click') }}</p>
                                                <p class="text-[10px] text-slate-400">
                                                    {{ __('JPG, PNG, WebP · 5 MB') }}</p>
                                            </div>
                                        @endif

                                        <input type="file" wire:model="v_image"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                            title="{{ __('Choose image') }}">

                                        <div wire:loading.flex wire:target="v_image"
                                            class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                                            <i class="bi bi-arrow-repeat animate-spin text-2xl text-indigo-500"></i>
                                        </div>
                                    </div>

                                    @if ($v_existingImage || $v_image)
                                        <button type="button" wire:click="clearVariantImage"
                                            class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                            <i class="bi bi-trash3"></i> {{ __('Remove image') }}
                                        </button>
                                    @endif
                                    @if ($v_remove_image && !$v_image)
                                        <p class="mt-1 text-center text-[11px] text-amber-600 dark:text-amber-300">
                                            {{ __('Image will be removed on save.') }}</p>
                                    @endif
                                    @error('v_image')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div>
                                        <label class="{{ $label }}">
                                            {{ !$variantId && $v_size_ids ? __('SKU prefix (optional)') : __('SKU') }}
                                            @if ($variantId || !$v_size_ids)
                                                <span class="text-rose-500">*</span>
                                            @endif
                                        </label>
                                        <input type="text" wire:model.live.debounce.300ms="v_sku"
                                            class="{{ $input }} font-mono" placeholder="isi-tri-26">
                                        @error('v_sku')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Barcode') }}</label>
                                        <div class="relative">
                                            <i
                                                class="bi bi-upc-scan pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                            <input type="text" wire:model="v_barcode" @disabled(!$variantId && count($v_size_ids) > 1)
                                                class="{{ $input }} pl-10 font-mono">
                                        </div>
                                        @error('v_barcode')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Name (English)') }} <span
                                                class="text-rose-500">*</span></label>
                                        <input type="text" wire:model.live.debounce.300ms="v_name_en"
                                            class="{{ $input }}">
                                        @error('v_name_en')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                                        <input type="text" wire:model="v_name_kh" class="{{ $input }}">
                                        @error('v_name_kh')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Color') }}</label>
                                        <select wire:model="v_color_id" class="{{ $input }}">
                                            <option value="">{{ __('None') }}</option>
                                            @foreach ($this->colors as $c)
                                                <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                            @endforeach
                                        </select>
                                        @error('v_color_id')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Selling price') }} <span
                                                class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <span
                                                class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">$</span>
                                            <input type="number" step="0.01" min="0"
                                                wire:model.live.debounce.300ms="v_price"
                                                class="{{ $input }} pl-8 tabular-nums">
                                        </div>
                                        @error('v_price')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">{{ __('Cost price') }}</label>
                                        <div class="relative">
                                            <span
                                                class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">$</span>
                                            <input type="number" step="0.01" min="0"
                                                wire:model.live.debounce.300ms="v_cost_price"
                                                class="{{ $input }} pl-8 tabular-nums">
                                        </div>
                                        @error('v_cost_price')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div>
                                <span class="{{ $label }}">{{ __('Sizes (tick one or more)') }}</span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($this->sizes as $s)
                                        <label wire:key="size-chip-{{ $s->id }}" class="cursor-pointer">
                                            <input type="checkbox" value="{{ $s->id }}"
                                                wire:model.live="v_size_ids" class="peer sr-only">
                                            <span
                                                class="block min-w-11 rounded-xl bg-slate-50 px-3.5 py-2 text-center text-sm font-semibold text-slate-600 ring-1 ring-slate-200 transition peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">{{ $s->name_en }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                @if ($this->skuPreview)
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="text-xs text-slate-500 dark:text-slate-400">{{ $variantId ? __('Will save:') : __('Will create:') }}</span>
                                        @foreach ($this->skuPreview as $sku)
                                            <span
                                                class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $sku }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @php
                                $liveMargin =
                                    is_numeric($v_price) && is_numeric($v_cost_price) && (float) $v_price > 0
                                        ? (((float) $v_price - (float) $v_cost_price) / (float) $v_price) * 100
                                        : null;
                            @endphp

                            <div
                                class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-white/10">
                                <div class="flex flex-wrap items-center gap-4">
                                    <label class="flex cursor-pointer items-center gap-2.5">
                                        <input type="checkbox" wire:model="v_is_active"
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span
                                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Active') }}</span>
                                    </label>
                                    @if ($liveMargin !== null)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $liveMargin >= 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' }}">
                                            <i
                                                class="bi {{ $liveMargin >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' }}"></i>
                                            {{ __('Margin') }} {{ number_format($liveMargin, 1) }}%
                                        </span>
                                    @endif
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="resetVariantForm"
                                        class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="saveVariant"
                                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                                        <i class="bi bi-arrow-repeat animate-spin" wire:loading
                                            wire:target="saveVariant"></i>
                                        {{ $variantId ? __('Update variant') : __('Save variant') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif

                    {{-- Variant cards --}}
                    @if ($variants->isEmpty())
                        @unless ($showVariantForm)
                            <div
                                class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-white px-6 py-14 text-center dark:border-white/10 dark:bg-slate-900">
                                <span
                                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-2xl text-amber-500 dark:bg-amber-500/15"><i
                                        class="bi bi-layers"></i></span>
                                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ __('No variants yet') }}</p>
                                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('Add colors, sizes and SKUs so this product can be sold.') }}</p>
                                <button type="button" wire:click="newVariant"
                                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-white dark:text-slate-900">
                                    <i class="bi bi-plus-lg"></i> {{ __('Add first variant') }}
                                </button>
                            </div>
                        @endunless
                    @else
                        @php
                            $variantGroups = $variants
                                ->groupBy(fn($v) => mb_strtolower(trim($v->name_en)))
                                ->sortKeys(SORT_NATURAL);
                        @endphp
                        <div class="space-y-3" x-data="{ open: {} }">
                            @foreach ($variantGroups as $name => $items)
                                @php
                                    $key = md5($name);
                                    // A single group starts open, many groups start closed.
                                    $openByDefault = $variantGroups->count() === 1 ? 'true' : 'false';
                                    $items = $items->sortBy([['color_id', 'asc'], ['size_id', 'asc']]);
                                    $gMin = $items->min('price');
                                    $gMax = $items->max('price');
                                @endphp
                                <section wire:key="vgroup-{{ $key }}" class="space-y-3">
                                    <button type="button"
                                        @click="open['{{ $key }}'] = ! (open['{{ $key }}'] ?? {{ $openByDefault }})"
                                        :aria-expanded="open['{{ $key }}'] ?? {{ $openByDefault }}"
                                        class="flex w-full flex-wrap items-center gap-2.5 rounded-xl bg-white px-4 py-3 text-left ring-1 ring-slate-200/70 transition hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10">
                                        <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                            :class="(open['{{ $key }}'] ?? {{ $openByDefault }}) ? '' :
                                            '-rotate-90'"></i>
                                        <span
                                            class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 dark:text-white">
                                            {{ $items->first()->name_en }}
                                        </span>
                                        <span class="flex flex-wrap gap-1">
                                            @foreach ($items->pluck('size')->filter()->unique('id')->sortBy('id') as $size)
                                                <span
                                                    class="rounded-md bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $size->name_en }}</span>
                                            @endforeach
                                        </span>
                                        <span
                                            class="text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                                            {{ $gMin == $gMax ? $money($gMin) : $money($gMin) . ' – ' . $money($gMax) }}
                                        </span>
                                        <span
                                            class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ $items->where('is_active', true)->count() }}/{{ $items->count() }}
                                            {{ __('active') }}
                                        </span>
                                    </button>

                                    <div x-show="open['{{ $key }}'] ?? {{ $openByDefault }}"
                                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($items as $v)
                                            @php
                                                $hex = $isHex($v->color?->code) ? $v->color->code : null;
                                                $vImg = $imgUrl($v->image_url);
                                                $margin =
                                                    $v->cost_price !== null && (float) $v->price > 0
                                                        ? (((float) $v->price - (float) $v->cost_price) /
                                                                (float) $v->price) *
                                                            100
                                                        : null;
                                            @endphp
                                            <div wire:key="variant-{{ $v->id }}"
                                                class="group flex flex-col rounded-2xl bg-white p-4 ring-1 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 dark:bg-slate-900
                                               {{ $variantId === $v->id ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 hover:ring-indigo-300 dark:ring-white/10' }}
                                               {{ $v->is_active ? '' : 'opacity-70' }}">
                                                <div class="flex items-start gap-3">
                                                    @if ($vImg)
                                                        <span class="relative mt-0.5 shrink-0">
                                                            <button type="button" title="{{ __('Preview image') }}"
                                                                aria-label="{{ __('Preview image') }}"
                                                                @click="preview = { src: @js($vImg), name: @js($v->name_en) }"
                                                                class="group relative block h-14 w-14 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                                <img src="{{ $vImg }}" alt=""
                                                                    loading="lazy" class="h-full w-full object-cover">
                                                                <span
                                                                    class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                                        class="bi bi-arrows-fullscreen text-xs"></i></span>
                                                            </button>
                                                            @if ($hex)
                                                                <span title="{{ $v->color?->name_en }}"
                                                                    class="absolute -bottom-1 -right-1 h-4 w-4 rounded-full ring-2 ring-white dark:ring-slate-900"
                                                                    style="background-color: {{ $hex }}"></span>
                                                            @endif
                                                        </span>
                                                    @else
                                                        <span
                                                            class="mt-0.5 flex h-14 w-14 shrink-0 items-center justify-center rounded-xl ring-1 ring-black/10 dark:ring-white/20 {{ $hex ? '' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}"
                                                            @if ($hex) style="background-color: {{ $hex }}" @endif
                                                            title="{{ $v->color?->name_en }}">
                                                            @unless ($hex)
                                                                <i class="bi bi-palette"></i>
                                                            @endunless
                                                        </span>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <p
                                                            class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                            {{ $v->name_en }}</p>
                                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                            {{ $v->name_kh ?: $v->color?->name_en ?? '—' }}</p>
                                                    </div>
                                                    <div
                                                        class="flex shrink-0 gap-0.5 opacity-100 transition sm:opacity-0 sm:group-hover:opacity-100">
                                                        <button type="button"
                                                            wire:click="editVariant('{{ $v->id }}')"
                                                            aria-label="{{ __('Edit') }}"
                                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                                class="bi bi-pencil-square"></i></button>
                                                        <button type="button"
                                                            wire:click="deleteVariant('{{ $v->id }}')"
                                                            wire:confirm="{{ __('Delete this variant?') }}"
                                                            aria-label="{{ __('Delete') }}"
                                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                                class="bi bi-trash3"></i></button>
                                                    </div>
                                                </div>

                                                <div class="mt-3 flex flex-wrap gap-1.5">
                                                    <span
                                                        class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $v->sku }}</span>
                                                    @if ($v->size)
                                                        <span
                                                            class="rounded-md bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">{{ $v->size->name_en }}</span>
                                                    @endif
                                                    @if ($v->color)
                                                        <span
                                                            class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $v->color->name_en }}</span>
                                                    @endif
                                                    @if ($v->barcode)
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-0.5 font-mono text-[11px] text-slate-500 ring-1 ring-slate-200 dark:bg-transparent dark:text-slate-400 dark:ring-white/10"><i
                                                                class="bi bi-upc"></i>{{ $v->barcode }}</span>
                                                    @endif
                                                </div>

                                                <div
                                                    class="mt-4 flex items-end justify-between gap-2 border-t border-slate-100 pt-3 dark:border-white/10">
                                                    <div>
                                                        <p
                                                            class="text-lg font-bold leading-none tabular-nums text-slate-900 dark:text-white">
                                                            {{ $money($v->price) }}</p>
                                                        <p
                                                            class="mt-1 flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                            {{ __('Cost') }}
                                                            {{ $v->cost_price !== null ? $money($v->cost_price) : '—' }}
                                                            @if ($margin !== null)
                                                                <span
                                                                    class="rounded px-1 font-semibold {{ $margin >= 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' }}">{{ number_format($margin, 0) }}%</span>
                                                            @endif
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="toggleVariant('{{ $v->id }}')"
                                                        role="switch"
                                                        aria-checked="{{ $v->is_active ? 'true' : 'false' }}"
                                                        title="{{ __('Toggle status') }}"
                                                        class="flex items-center gap-2">
                                                        <span
                                                            class="relative h-5 w-9 shrink-0 rounded-full transition {{ $v->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                            <span
                                                                class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $v->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div
                    class="flex justify-end border-t border-slate-100 bg-white px-6 py-4 dark:border-white/10 dark:bg-slate-900">
                    <button type="button" wire:click="closeVariants"
                        class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-[55] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i
                        class="bi bi-exclamation-triangle"></i></span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this product?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('This action cannot be undone.') }}
                </p>
                <div class="mt-5 flex gap-2">
                    <button type="button" wire:click="$set('confirmingDeleteId', null)"
                        class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Full image preview (lightbox) --}}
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

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
