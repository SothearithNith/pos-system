@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60';
    $soft =
        'rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200';
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ';
    $money = fn($v) => number_format((float) $v, 2);
    $initials = fn($v) => mb_strtoupper(mb_substr($v?->product?->name_en ?? ($v?->name_en ?? '?'), 0, 2));
    $qty = fn($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $canWrite = (bool) $this->clientId;
    $state = fn($s) => $s->quantity <= 0
        ? ['out', __('Out of stock'), 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300', 'bg-rose-500']
        : ($s->quantity <= $s->min_quantity
            ? [
                'low',
                __('Low stock'),
                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                'bg-amber-500',
            ]
            : [
                'ok',
                __('In stock'),
                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                'bg-emerald-500',
            ]);
    $tiles = [
        [
            '',
            __('Products in stock'),
            $stats['items'],
            'bi-boxes',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            '',
            __('Total units'),
            number_format($stats['units']),
            'bi-stack',
            'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
        ],
        [
            'low',
            __('Low stock'),
            $stats['low'],
            'bi-exclamation-triangle',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        [
            'out',
            __('Out of stock'),
            $stats['out'],
            'bi-x-octagon',
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
        ],
    ];
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $canWrite ? __('Stock on hand by location. Received purchases add stock here automatically.') : __('Stock of every client.') }}
        </p>
        @if ($canWrite)
            <button type="button" wire:click="openOpening" class="{{ $primary }}">
                <i class="bi bi-plus-lg"></i> {{ __('Opening stock') }}
            </button>
        @endif
    </div>

    {{-- Tiles: low / out tiles double as filters --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $k => [$key, $text, $value, $icon, $tone])
            <button type="button" wire:key="tile-{{ $k }}"
                @if ($k >= 2) wire:click="$set('level', '{{ $level === $key ? '' : $key }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900 {{ $k >= 2 ? 'hover:shadow-md' : 'cursor-default' }} {{ $key && $level === $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tabular-nums text-slate-900 dark:text-white">{{ $value }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }} pl-10"
                    placeholder="{{ __('Search name, SKU or barcode…') }}">
            </div>
            <select wire:model.live="locationFilter" aria-label="{{ __('Location') }}"
                class="{{ $input }} lg:w-52">
                <option value="">{{ __('All locations') }}</option>
                @foreach ($this->locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                @endforeach
            </select>
            <select wire:model.live="level" aria-label="{{ __('Stock level') }}" class="{{ $input }} lg:w-44">
                <option value="">{{ __('All levels') }}</option>
                <option value="low">{{ __('Low stock') }}</option>
                <option value="out">{{ __('Out of stock') }}</option>
            </select>
        </div>

        <div wire:loading.delay.short wire:target="search,locationFilter,level,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($stocks->isEmpty())
            <div class="flex flex-col items-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-boxes"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No stock found') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Receive a purchase or add opening stock to start.') }}
                </p>
            </div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead
                        class="bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('Product') }}</th>
                            <th class="px-3 py-3">{{ __('Location') }}</th>
                            <th class="px-3 py-3">{{ __('On hand') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Avg cost') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Value') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($stocks as $s)
                            @php [$key, $text, $tone, $dot] = $state($s); @endphp
                            <tr wire:key="stock-{{ $s->id }}"
                                class="text-slate-700 transition hover:bg-indigo-50/40 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @php $thumbUrl = $this->variantImage($s->variant); @endphp
                                        @if ($thumbUrl)
                                            <button type="button" title="{{ __('Preview image') }}"
                                                aria-label="{{ __('Preview image') }}"
                                                @click="preview = { src: @js($thumbUrl), name: @js($s->variant?->product?->name_en ?? $s->variant?->name_en) }"
                                                class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                                <span
                                                    class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                        class="bi bi-arrows-fullscreen text-xs"></i></span>
                                            </button>
                                        @else
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($s->variant) }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 dark:text-white">
                                                {{ $s->variant?->product?->name_en ?? $s->variant?->name_en }}</p>
                                            <p class="text-xs text-slate-400">
                                                @if ($s->variant?->product && $s->variant?->name_en)
                                                    {{ $s->variant->name_en }} ·
                                                @endif
                                                <span class="font-mono">{{ $s->variant?->sku ?? '—' }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5"><i class="bi bi-geo-alt text-slate-400"></i>
                                    {{ $s->location?->name_en ?? '—' }}</td>
                                <td class="px-3 py-3.5">
                                    <p class="text-base font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $qty($s->quantity) }}</p>
                                    <span class="{{ $badge . $tone }}"><span
                                            class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                                    <p class="mt-1 text-[11px] text-slate-400">{{ __('Alert at') }}
                                        {{ $qty($s->min_quantity) }}</p>
                                </td>
                                <td class="px-3 py-3.5 text-right tabular-nums">{{ $money($s->avg_cost) }}</td>
                                <td
                                    class="px-3 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $money($s->quantity * $s->avg_cost) }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end">
                                        @if ($canWrite)
                                            <button type="button" wire:click="openMin({{ $s->id }})"
                                                title="{{ __('Set low stock level') }}"
                                                aria-label="{{ __('Set low stock level') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10"><i
                                                    class="bi bi-bell"></i></button>
                                        @else
                                            <span class="p-2 text-xs text-slate-400"><i class="bi bi-lock"></i>
                                                {{ __('Read only') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($stocks as $s)
                    @php [$key, $text, $tone, $dot] = $state($s); @endphp
                    <div wire:key="stock-m-{{ $s->id }}"
                        class="space-y-2 p-4 text-slate-700 dark:text-slate-200">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @php $thumbUrl = $this->variantImage($s->variant); @endphp
                                @if ($thumbUrl)
                                    <button type="button" title="{{ __('Preview image') }}"
                                        aria-label="{{ __('Preview image') }}"
                                        @click="preview = { src: @js($thumbUrl), name: @js($s->variant?->product?->name_en ?? $s->variant?->name_en) }"
                                        class="group relative h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                        <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                            class="h-full w-full object-cover">
                                        <span
                                            class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                class="bi bi-arrows-fullscreen text-xs"></i></span>
                                    </button>
                                @else
                                    <span
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($s->variant) }}</span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                        {{ $s->variant?->product?->name_en ?? $s->variant?->name_en }}</p>
                                    <p class="truncate text-xs text-slate-400">{{ $s->variant?->sku ?? '—' }} ·
                                        {{ $s->location?->name_en }}</p>
                                </div>
                            </div>
                            <p class="text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {{ $qty($s->quantity) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="{{ $badge . $tone }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}</span>
                            <span class="text-xs text-slate-400">{{ __('Value') }}
                                {{ $money($s->quantity * $s->avg_cost) }}</span>
                        </div>
                        @if ($canWrite)
                            <button type="button" wire:click="openMin({{ $s->id }})"
                                class="{{ $soft }} w-full"><i class="bi bi-bell"></i>
                                {{ __('Set low stock level') }}</button>
                        @endif
                    </div>
                @endforeach
            </div>

            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500">
                    {{ __('Showing :from–:to of :total', ['from' => $stocks->firstItem(), 'to' => $stocks->lastItem(), 'total' => $stocks->total()]) }}
                    · {{ __('Stock value') }} <b
                        class="text-slate-700 dark:text-slate-200">{{ $money($stats['value']) }}</b></p>
                <div class="flex items-center gap-3">
                    @if ($stocks->hasPages())
                        <div>{{ $stocks->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}">{{ $size }} / {{ __('page') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm sm:items-center sm:p-4"
            wire:key="modal-{{ $modal }}">
            <div role="dialog" aria-modal="true"
                class="relative flex max-h-[94vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl dark:bg-slate-900 sm:rounded-3xl {{ $modal === 'min' ? 'max-w-md' : 'max-w-3xl' }}">

                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $modal === 'min' ? 'bi-bell' : 'bi-box-arrow-in-down' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $modal === 'min' ? __('Low stock level') : __('Opening stock') }}</h2>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            @if ($modal === 'min')
                                {{ $this->variantLabel($this->current->variant) }} ·
                                {{ $this->current->location?->name_en }}
                            @else
                                {{ __('Add the first stock of products to a location.') }}
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div
                    class="relative min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5 text-sm text-slate-700 dark:text-slate-200">
                    @if ($modal === 'min')
                        <p>{{ __('On hand') }}: <b>{{ $qty($this->current->quantity) }}</b></p>
                        <div>
                            <label for="min_quantity"
                                class="{{ $label }}">{{ __('Alert when stock is at or below') }}</label>
                            <input id="min_quantity" type="number" min="0" step="1"
                                wire:model="min_quantity" wire:keydown.enter="saveMin" class="{{ $input }}"
                                autofocus>
                            @error('min_quantity')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $label }}">{{ __('Stock location') }} <span
                                        class="text-rose-500">*</span></label>
                                <select wire:model.live="location_id" class="{{ $input }}">
                                    <option value="">{{ __('Select location') }}</option>
                                    @foreach ($this->locations as $l)
                                        <option value="{{ $l->id }}">{{ $l->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('location_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">{{ __('Supplier') }}</label>
                                <select wire:model="supplier_id" class="{{ $input }}">
                                    <option value="">{{ __('General supplier (default)') }}</option>
                                    @foreach ($this->suppliers as $sp)
                                        <option value="{{ $sp->id }}">{{ $sp->name_en }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div wire:key="variant-picker" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape="open = false">
                            <label class="{{ $label }}">{{ __('Add products') }} <span
                                    class="text-rose-500">*</span></label>
                            <button type="button"
                                @click="open = ! open; if (open) $nextTick(() => $refs.search.focus())"
                                :aria-expanded="open"
                                class="{{ $input }} flex items-center justify-between text-left">
                                <span class="text-slate-400">{{ __('Select product variant…') }}</span>
                                <i class="bi bi-chevron-down text-xs transition-transform"
                                    :class="open && 'rotate-180'"></i>
                            </button>
                            <div x-show="open" x-cloak
                                class="mt-2 rounded-xl p-2 ring-1 ring-slate-200 dark:ring-white/10">
                                <input type="search" x-ref="search" wire:model.live.debounce.300ms="variantSearch"
                                    @keydown.enter.prevent class="{{ $input }}"
                                    placeholder="{{ __('Search name, SKU or barcode…') }}">
                                <div class="mt-2 max-h-56 overflow-y-auto">
                                    @forelse ($this->variantResults as $v)
                                        @php $added = collect($items)->firstWhere('variant_id', (string) $v->getKey()); @endphp
                                        <button type="button" wire:key="v-{{ $v->getKey() }}"
                                            wire:click="addItem('{{ $v->getKey() }}')"
                                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left hover:bg-indigo-50 dark:hover:bg-white/5">
                                            <span class="flex min-w-0 items-center gap-3">
                                                @php $thumbUrl = $this->variantImage($v); @endphp
                                                @if ($thumbUrl)
                                                    <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                                        class="h-10 w-10 shrink-0 overflow-hidden rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                                @else
                                                    <span
                                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $initials($v) }}</span>
                                                @endif
                                                <span class="truncate">{{ $this->variantLabel($v) }}</span>
                                            </span>
                                            @if ($added)
                                                <span
                                                    class="shrink-0 text-xs font-semibold text-emerald-600 dark:text-emerald-400"><i
                                                        class="bi bi-check2"></i> × {{ $added['quantity'] }}</span>
                                            @else
                                                <i class="bi bi-plus-lg text-slate-400"></i>
                                            @endif
                                        </button>
                                    @empty
                                        <p class="px-3 py-4 text-center text-xs text-slate-400">
                                            {{ $location_id === '' ? __('Select a location first.') : __('No products found') }}
                                        </p>
                                    @endforelse
                                </div>
                                <div class="mt-2 flex justify-end"><button type="button" @click="open = false"
                                        class="{{ $soft }}">{{ __('Done') }}</button></div>
                            </div>
                            @error('items')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <p class="{{ $label }}">{{ __('Items') }} ({{ count($items) }})</p>
                        @if (!$items)
                            <p
                                class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs text-slate-400 dark:border-white/10">
                                {{ __('No products added yet.') }}</p>
                        @endif
                        @foreach ($items as $i => $item)
                            <div wire:key="item-{{ $item['variant_id'] }}"
                                class="grid grid-cols-2 items-end gap-2 rounded-xl bg-slate-50 p-3 dark:bg-white/5 sm:grid-cols-[1fr_7rem_8rem_auto]">
                                <div class="col-span-2 flex min-w-0 items-center gap-3 self-center sm:col-span-1">
                                    @if (!empty($item['image']))
                                        <img src="{{ $item['image'] }}" alt="" loading="lazy"
                                            class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                                    @else
                                        <span
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white"><i
                                                class="bi bi-image"></i></span>
                                    @endif
                                    <p class="min-w-0 font-medium">{{ $item['label'] }}</p>
                                </div>
                                <div>
                                    <label class="{{ $label }}">{{ __('Qty') }}</label>
                                    <input type="number" min="1" step="1"
                                        wire:model.blur="items.{{ $i }}.quantity"
                                        class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="{{ $label }}">{{ __('Unit cost') }}</label>
                                    <input type="number" min="0" step="any"
                                        wire:model.blur="items.{{ $i }}.unit_cost"
                                        class="{{ $input }}" placeholder="0.00">
                                </div>
                                <button type="button" wire:click="removeItem({{ $i }})"
                                    aria-label="{{ __('Remove') }}" class="{{ $soft }} text-rose-600"><i
                                        class="bi bi-trash3"></i></button>
                                @foreach ($errors->get("items.$i.*") as $messages)
                                    <p class="col-span-full text-xs text-rose-500">{{ $messages[0] }}</p>
                                @endforeach
                            </div>
                        @endforeach
                    @endif
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="{{ $soft }} px-4 py-2.5">{{ __('Close') }}</button>
                    <button type="button" wire:click="{{ $modal === 'min' ? 'saveMin' : 'saveOpening' }}"
                        wire:loading.attr="disabled" class="{{ $primary }}">
                        {{ $modal === 'min' ? __('Save changes') : __('Save opening stock') }}
                    </button>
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

    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
