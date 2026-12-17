@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => !$path
        ? null
        : (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : $img->url($path));
    $isPlatform = !$this->scopedClientId;
    $canManage = fn($s) => $isPlatform || (int) $s->client_id === $this->scopedClientId;
    $cols = 4;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($s) => mb_strtoupper(mb_substr($s->name_en, 0, 2));

    $scopeOptions = collect([['id' => 'default', 'name_en' => __('Default brands')]]);
    if ($isPlatform) {
        $scopeOptions = $scopeOptions->merge(
            $this->filterClients->map(fn($c) => ['id' => (string) $c->id, 'name_en' => $c->name_en]),
        );
    } else {
        $scopeOptions->push(['id' => 'mine', 'name_en' => __('My brands')]);
    }

    $tiles = [
        [
            'click' => "\$set('status', '')",
            'selected' => $status === '',
            'label' => __('All brands'),
            'value' => $stats['total'],
            'icon' => 'bi-award',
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
            'click' => "\$set('scopeFilter', '" . ($scopeFilter === 'default' ? '' : 'default') . "')",
            'selected' => $scopeFilter === 'default',
            'label' => __('Default brands'),
            'value' => $stats['default'],
            'icon' => 'bi-globe2',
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

<div class="space-y-6" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Brands') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $isPlatform
                    ? __('Manage default brands shared with every client, and client-specific brands.')
                    : __('Default brands are shared with you. Add your own brands for anything missing.') }}
            </p>
        </div>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 active:scale-[.99]">
            <i class="bi bi-plus-lg"></i> {{ $isPlatform ? __('New brand') : __('New own brand') }}
        </button>
    </div>

    {{-- Summary KPI tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <button type="button" wire:click="{{ $tile['click'] }}"
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 text-left ring-1 transition hover:-translate-y-0.5 hover:shadow-md hover:shadow-slate-900/5 dark:bg-slate-900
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

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search brand…') }}"
                    class="{{ $input }} pl-10">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="w-full sm:w-56">
                    <x-searchable-select wire:model.live="scopeFilter" :options="$scopeOptions" :placeholder="__('All brands')" />
                </div>

                @if ($status !== '' || $scopeFilter !== '' || $search !== '')
                    <button type="button" wire:click="$set('status', ''); $set('scopeFilter', ''); $set('search', '')"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short wire:target="search,status,scopeFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($brands->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-award"></i>
                </span>
                <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('No brands found') }}</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $brands->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                            <th class="w-12 py-3.5 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Brand') }}</th>
                            <th class="px-3 py-3.5 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3.5 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>

                    @foreach ($groups as $groupId => $items)
                        @php $client = $items->first()->client; @endphp

                        @if ($isGrouped)
                            <tbody wire:key="gh-{{ $groupId }}">
                                <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 transition hover:bg-slate-100/70 dark:border-white/5 dark:bg-white/[0.04] dark:hover:bg-white/[0.07]"
                                    @click="closed[{{ $groupId }}] = ! closed[{{ $groupId }}]">
                                    <td colspan="{{ $cols }}" class="px-5 py-2.5">
                                        <div class="flex items-center gap-3">
                                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                                :class="closed[{{ $groupId }}] ? '-rotate-90' : ''"></i>
                                            @if ($groupId === 0)
                                                <span
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                                                    <i class="bi bi-globe2"></i>
                                                </span>
                                                <span
                                                    class="font-semibold text-slate-900 dark:text-white">{{ __('Default brands') }}</span>
                                                <span
                                                    class="text-xs text-slate-400">{{ __('Shared with every client') }}</span>
                                            @else
                                                @php $clientLogo = $logoUrl($client?->logo); @endphp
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
                                            @endif
                                            <span
                                                class="ml-auto rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ trans_choice('{1} :count brand|[2,*] :count brands', $items->count()) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endif

                        <tbody wire:key="gb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                            @foreach ($items as $brand)
                                @php
                                    $n++;
                                    $manage = $canManage($brand);
                                    $isDefault = $brand->client_id === null;
                                    $bLogo = $logoUrl($brand->logo);
                                @endphp
                                <tr wire:key="brand-{{ $brand->id }}"
                                    class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if ($bLogo)
                                                <button type="button"
                                                    @click="preview = { src: @js($bLogo), name: @js($brand->name_en) }"
                                                    class="h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $bLogo }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $isDefault ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">
                                                    {{ $letters($brand) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $brand->name_en }}
                                                    @if ($isDefault && !$isGrouped)
                                                        <span
                                                            class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default') }}</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-slate-400">{{ $brand->name_kh ?: '—' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($manage)
                                            <button type="button" wire:click="toggleStatus({{ $brand->id }})"
                                                role="switch"
                                                aria-checked="{{ $brand->is_active ? 'true' : 'false' }}"
                                                class="inline-flex items-center gap-2">
                                                <span
                                                    class="relative h-5 w-9 shrink-0 rounded-full transition {{ $brand->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $brand->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $brand->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                                    {{ $brand->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $brand->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $brand->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $brand->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            @if ($manage)
                                                <button type="button" wire:click="edit({{ $brand->id }})"
                                                    title="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $brand->id }})"
                                                    title="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1.5 p-2 text-xs text-slate-400">
                                                    <i class="bi bi-lock"></i> {{ __('Read only') }}
                                                </span>
                                            @endif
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
                            @click="closed[{{ $groupId }}] = ! closed[{{ $groupId }}]"
                            class="flex w-full items-center gap-2.5 bg-slate-50/80 px-4 py-2.5 text-left dark:bg-white/[0.04]">
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                :class="closed[{{ $groupId }}] ? '-rotate-90' : ''"></i>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $groupId === 0 ? __('Default brands') : $client?->name_en ?? __('Unknown client') }}
                            </span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                        </button>
                    @endif

                    <div wire:key="mgb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                        @foreach ($items as $brand)
                            @php
                                $manage = $canManage($brand);
                                $isDefault = $brand->client_id === null;
                                $bLogo = $logoUrl($brand->logo);
                            @endphp
                            <div wire:key="brand-m-{{ $brand->id }}" class="space-y-3 p-4">
                                <div class="flex items-center gap-3">
                                    @if ($bLogo)
                                        <button type="button"
                                            @click="preview = { src: @js($bLogo), name: @js($brand->name_en) }"
                                            class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                            <img src="{{ $bLogo }}" alt="" loading="lazy"
                                                class="h-full w-full object-cover">
                                        </button>
                                    @else
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $isDefault ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">
                                            {{ $letters($brand) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $brand->name_en }}</p>
                                        <p class="truncate text-xs text-slate-400">{{ $brand->name_kh ?: '—' }}</p>
                                    </div>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $brand->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400' }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $brand->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $brand->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                                @if ($manage)
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $brand->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="toggleStatus({{ $brand->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $brand->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        <button type="button" wire:click="confirmDelete({{ $brand->id }})"
                                            class="rounded-xl bg-rose-50 px-3.5 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Pill Pagination Footer --}}
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$brands" />
            </div>
        @endif
    </div>

    {{-- Create / Edit Modal (closes ONLY when clicking Close / Cancel) --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            x-data="{ show: false }" x-init="$nextTick(() => show = true)">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-base text-white shadow-md shadow-indigo-500/25">
                            <i class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-award' }}"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $editingId ? __('Edit brand') : __('New brand') }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $editingId ? __('Update brand details and logo.') : __('Add a new brand to your catalog.') }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    {{-- Logo (File or URL) --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Logo') }}</span>
                            <div
                                class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold dark:bg-white/10">
                                <button type="button" wire:click="$set('logoMode', 'upload')"
                                    class="rounded-md px-2.5 py-1 transition {{ $logoMode === 'upload' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                    <i class="bi bi-upload mr-1"></i>{{ __('File') }}
                                </button>
                                <button type="button" wire:click="$set('logoMode', 'url')"
                                    class="rounded-md px-2.5 py-1 transition {{ $logoMode === 'url' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                    <i class="bi bi-link-45deg mr-1"></i>{{ __('URL') }}
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                @if ($logoMode === 'upload')
                                    @if ($logo && method_exists($logo, 'temporaryUrl'))
                                        <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-cover"
                                            alt="">
                                    @elseif ($existingLogo)
                                        <img src="{{ $existingLogo }}" class="h-full w-full object-cover"
                                            alt="">
                                    @else
                                        <i class="bi bi-image text-xl text-slate-400"></i>
                                    @endif
                                @else
                                    @if (trim($logo_link) !== '')
                                        <img src="{{ $logo_link }}" class="h-full w-full object-cover"
                                            alt="" onerror="this.style.display='none'">
                                    @else
                                        <i class="bi bi-link-45deg text-xl text-slate-400"></i>
                                    @endif
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-2">
                                @if ($logoMode === 'upload')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label
                                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200">
                                            <i class="bi bi-upload"></i> {{ __('Choose image') }}
                                            <input type="file" wire:model="logo"
                                                accept="image/jpeg,image/png,image/webp" class="sr-only">
                                        </label>
                                        @if ($existingLogo || $logo)
                                            <button type="button" wire:click="clearLogo"
                                                class="inline-flex items-center gap-1 rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                <i class="bi bi-trash3"></i> {{ __('Remove') }}
                                            </button>
                                        @endif
                                    </div>
                                    <div wire:loading wire:target="logo" class="text-xs text-indigo-500">
                                        {{ __('Uploading…') }}</div>
                                    @error('logo')
                                        <p class="text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                @else
                                    <div class="flex items-center gap-2">
                                        <input type="url" wire:model.live.debounce.400ms="logo_link"
                                            placeholder="https://example.com/logo.png" class="{{ $input }}">
                                        @if (trim($logo_link) !== '')
                                            <button type="button" wire:click="clearLogo"
                                                title="{{ __('Remove') }}"
                                                class="rounded-xl p-2.5 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        @endif
                                    </div>
                                    @error('logo_link')
                                        <p class="text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($isPlatform)
                        <div>
                            <label class="{{ $label }}">{{ __('Available to') }}</label>
                            <x-searchable-select wire:model="client_id" :options="$this->clientOptions" subLabelKey="name_kh"
                                :placeholder="__('Default brand (every client)')" :disabled="(bool) $editingId" />
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $editingId ? __('This cannot be changed after creation.') : __('Leave empty to share with all clients.') }}
                            </p>
                            @error('client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                                autofocus>
                            @error('name_en')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                            <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}">
                            @error('name_kh')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <label
                        class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 dark:bg-slate-800/60 dark:ring-white/10">
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Brand is active') }}</span>
                        <input type="checkbox" wire:model.live="is_active" class="peer sr-only">
                        <span
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                    </label>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                        {{ __('Close') }}
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,logo"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create brand') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete Confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                    <i class="bi bi-exclamation-triangle"></i>
                </span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this brand?') }}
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

    {{-- Full Logo Preview (Lightbox) --}}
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
