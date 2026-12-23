@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $cols = 6;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage stock locations across every client.') : __('Manage your company stock locations.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New location') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
    @php
        $tiles = [
            [
                'key' => '',
                'label' => __('All locations'),
                'value' => $stats['total'],
                'icon' => 'bi-geo-alt',
                'tone' => 'indigo',
            ],
            [
                'key' => '1',
                'label' => __('Active'),
                'value' => $stats['active'],
                'icon' => 'bi-check2-circle',
                'tone' => 'emerald',
            ],
            [
                'key' => '0',
                'label' => __('Inactive'),
                'value' => $stats['inactive'],
                'icon' => 'bi-pause-circle',
                'tone' => 'slate',
            ],
            [
                'key' => null,
                'label' => __('Clients'),
                'value' => $stats['clients'],
                'icon' => 'bi-buildings',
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
    <div class="grid grid-cols-2 gap-3 {{ $isPlatform ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
        @foreach ($tiles as $tile)
            @continue($tile['key'] === null && !$isPlatform)
            @php $selected = $tile['key'] !== null && $status === $tile['key']; @endphp
            <button type="button"
                @if ($tile['key'] !== null) wire:click="$set('status', '{{ $tile['key'] }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $selected ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}
                       {{ $tile['key'] === null ? 'cursor-default' : 'hover:shadow-md hover:shadow-slate-900/5' }}">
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

    {{-- Table card: search lives in the same card as the table --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search location, code, branch or client…') }}"
                    class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions" subLabelKey="name_kh"
                    :placeholder="__('Select a client…')" :disabled="(bool) $editingId" />
            @endif

            @if ($this->filterBranches->isNotEmpty())
                <div class="min-w-[200px]">
                    <x-searchable-select wire:model.live="branchFilter" :all-label="__('All branches')" :options="$this->filterBranches"
                        :placeholder="__('Filter by branch')" :clearable="false" />
                </div>
            @endif

            @if ($isPlatform)
                {{-- View: grouped table / indented list --}}
                <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1 dark:bg-white/10" role="group"
                    aria-label="{{ __('View') }}">
                    <button type="button" wire:click="$set('view', 'table')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition
                               {{ $mode === 'table' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi bi-table"></i> {{ __('Table') }}
                    </button>
                    <button type="button" wire:click="$set('view', 'list')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition
                               {{ $mode === 'list' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi bi-list-nested"></i> {{ __('List') }}
                    </button>
                </div>
            @endif

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,clientFilter,branchFilter,view,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($locations->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-geo-alt"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">
                    {{ __('No stock locations found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $locations->firstItem() - 1; @endphp

            {{-- List view: client heading, locations indented underneath --}}
            @if ($mode === 'list')
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($groups as $clientId => $items)
                        @php
                            $client = $items->first()->client;
                            $clientLogo = $logoUrl($client?->logo);
                        @endphp
                        <section wire:key="lg-{{ $clientId }}" class="px-4 py-4 sm:px-5">
                            {{-- Client heading --}}
                            <div class="flex w-full cursor-pointer select-none items-center gap-3" role="button"
                                tabindex="0" @click="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]"
                                @keydown.enter.prevent="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]">
                                <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform duration-200"
                                    :class="closed[{{ $clientId }}] ? '-rotate-90' : ''"></i>
                                @if ($clientLogo)
                                    <button type="button" aria-label="{{ __('Preview logo') }}"
                                        @click.stop="preview = { src: @js($clientLogo), name: @js($client->name_en) }"
                                        class="h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                        <img src="{{ $clientLogo }}" alt="" loading="lazy"
                                            class="h-full w-full object-cover">
                                    </button>
                                @else
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">
                                        {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-[15px] font-bold tracking-tight text-slate-900 dark:text-white">
                                        {{ $client?->name_en ?? __('Unknown client') }}</p>
                                    @if ($client?->name_kh)
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $client->name_kh }}</p>
                                    @endif
                                </div>
                                @if ($client && !$client->is_active)
                                    <span
                                        class="hidden rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300 sm:inline">{{ __('Client inactive') }}</span>
                                @endif
                                <span
                                    class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    {{ trans_choice('{1} :count location|[2,*] :count locations', $items->count()) }}
                                </span>
                            </div>

                            {{-- Locations (indented, with tree guide) --}}
                            <ul x-show="! closed[{{ $clientId }}]"
                                class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5">
                                @foreach ($items as $location)
                                    <li wire:key="ll-{{ $location->id }}"
                                        class="group/row relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
                                        <span
                                            class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

                                        <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $location->is_default ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300' }}">
                                                <i
                                                    class="bi {{ $location->is_default ? 'bi-star-fill' : 'bi-geo-alt' }}"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $location->name_en }}
                                                    @if ($location->is_default)
                                                        <span
                                                            class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 align-middle text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default') }}</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $location->name_kh ?: '—' }}
                                                    @if ($location->branch)
                                                        · {{ $location->branch->name_en }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        <span
                                            class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $location->code }}</span>

                                        <button type="button" wire:click="toggleStatus({{ $location->id }})"
                                            role="switch" aria-checked="{{ $location->is_active ? 'true' : 'false' }}"
                                            title="{{ $location->is_default && $location->is_active ? __('The default location cannot be deactivated.') : __('Toggle status') }}"
                                            class="flex items-center gap-2 {{ $location->is_default && $location->is_active ? 'cursor-not-allowed opacity-60' : '' }}">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $location->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $location->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="hidden w-14 text-xs font-semibold sm:inline {{ $location->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ $location->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>

                                        <div class="flex gap-1">
                                            @unless ($location->is_default)
                                                <button type="button" wire:click="setDefault({{ $location->id }})"
                                                    title="{{ __('Make default') }}"
                                                    aria-label="{{ __('Make default') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/10 dark:hover:text-amber-300"><i
                                                        class="bi bi-star"></i></button>
                                            @endunless
                                            <button type="button" wire:click="edit({{ $location->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            <button type="button" wire:click="confirmDelete({{ $location->id }})"
                                                title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                    class="bi bi-trash3"></i></button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @else
                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Location') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Code') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Branch') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                            </tr>
                        </thead>

                        @foreach ($groups as $clientId => $items)
                            @php
                                $client = $items->first()->client;
                                $clientLogo = $logoUrl($client?->logo);
                            @endphp

                            @if ($isGrouped)
                                {{-- Client group header --}}
                                <tbody wire:key="gh-{{ $clientId }}">
                                    <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 transition hover:bg-slate-100/70 dark:border-white/5 dark:bg-white/[0.04] dark:hover:bg-white/[0.07]"
                                        @click="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]">
                                        <td colspan="{{ $cols }}" class="px-5 py-2.5">
                                            <div class="flex items-center gap-3">
                                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                                    :class="closed[{{ $clientId }}] ? '-rotate-90' : ''"></i>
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
                                                    {{ trans_choice('{1} :count location|[2,*] :count locations', $items->count()) }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            @endif

                            <tbody wire:key="gb-{{ $clientId }}"
                                class="divide-y divide-slate-100 dark:divide-white/5"
                                @if ($isGrouped) x-show="! closed[{{ $clientId }}]" @endif>
                                @foreach ($items as $location)
                                    @php $n++; @endphp
                                    <tr wire:key="location-{{ $location->id }}"
                                        class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                        <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                            {{ $n }}</td>

                                        <td class="px-3 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $location->is_default ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">
                                                    <i
                                                        class="bi {{ $location->is_default ? 'bi-star-fill' : 'bi-geo-alt' }}"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $location->name_en }}
                                                        @if ($location->is_default)
                                                            <span
                                                                class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 align-middle text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default') }}</span>
                                                        @endif
                                                    </p>
                                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                        {{ $location->name_kh ?: '—' }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <span
                                                class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $location->code }}</span>
                                        </td>

                                        <td class="max-w-[14rem] px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                            @if ($location->branch)
                                                <span class="inline-flex max-w-full items-center gap-1.5">
                                                    <i class="bi bi-diagram-3 text-slate-400"></i>
                                                    <span class="truncate">{{ $location->branch->name_en }}</span>
                                                </span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <button type="button" wire:click="toggleStatus({{ $location->id }})"
                                                role="switch"
                                                aria-checked="{{ $location->is_active ? 'true' : 'false' }}"
                                                title="{{ $location->is_default && $location->is_active ? __('The default location cannot be deactivated.') : __('Toggle status') }}"
                                                class="flex items-center gap-2.5 {{ $location->is_default && $location->is_active ? 'cursor-not-allowed opacity-60' : '' }}">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $location->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $location->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $location->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                    {{ $location->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        </td>

                                        <td class="py-3.5 pl-3 pr-5">
                                            <div class="flex justify-end gap-1">
                                                @unless ($location->is_default)
                                                    <button type="button" wire:click="setDefault({{ $location->id }})"
                                                        title="{{ __('Make default') }}"
                                                        aria-label="{{ __('Make default') }}"
                                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/10 dark:hover:text-amber-300">
                                                        <i class="bi bi-star"></i>
                                                    </button>
                                                @endunless
                                                <button type="button" wire:click="edit({{ $location->id }})"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $location->id }})"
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
                    @foreach ($groups as $clientId => $items)
                        @php $client = $items->first()->client; @endphp

                        @if ($isGrouped)
                            <button type="button" wire:key="mgh-{{ $clientId }}"
                                @click="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]"
                                class="flex w-full items-center gap-2.5 border-y border-slate-100 bg-slate-50/70 px-4 py-2.5 text-left dark:border-white/5 dark:bg-white/[0.04]">
                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                    :class="closed[{{ $clientId }}] ? '-rotate-90' : ''"></i>
                                <span
                                    class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $client?->name_en ?? __('Unknown client') }}</span>
                                <span
                                    class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                            </button>
                        @endif

                        <div wire:key="mgb-{{ $clientId }}"
                            class="divide-y divide-slate-100 dark:divide-white/5"
                            @if ($isGrouped) x-show="! closed[{{ $clientId }}]" @endif>
                            @foreach ($items as $location)
                                <div wire:key="location-m-{{ $location->id }}" class="space-y-3 p-4">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg {{ $location->is_default ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">
                                            <i
                                                class="bi {{ $location->is_default ? 'bi-star-fill' : 'bi-geo-alt' }}"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $location->name_en }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                {{ $location->name_kh ?: '—' }}</p>
                                        </div>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $location->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $location->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $location->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                        <div>
                                            <dt class="text-slate-400">{{ __('Code') }}</dt>
                                            <dd class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                                                {{ $location->code }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-400">{{ __('Branch') }}</dt>
                                            <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                                {{ $location->branch?->name_en ?: '—' }}</dd>
                                        </div>
                                        @if ($location->is_default)
                                            <div class="col-span-2"><span
                                                    class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default') }}</span>
                                            </div>
                                        @endif
                                    </dl>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $location->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        @unless ($location->is_default && $location->is_active)
                                            <button type="button" wire:click="toggleStatus({{ $location->id }})"
                                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                                {{ $location->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        @endunless
                                        @unless ($location->is_default)
                                            <button type="button" wire:click="setDefault({{ $location->id }})"
                                                aria-label="{{ __('Make default') }}"
                                                class="rounded-xl bg-amber-50 px-4 py-2 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"><i
                                                    class="bi bi-star"></i></button>
                                        @endunless
                                        <button type="button" wire:click="confirmDelete({{ $location->id }})"
                                            aria-label="{{ __('Delete') }}"
                                            class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$locations" />
            </div>
        @endif
    </div>

    {{-- Create / edit modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            @keydown.escape.window="$wire.closeForm()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" wire:click="closeForm">
            </div>

            <form wire:submit="save" role="dialog" aria-modal="true"
                class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ $editingId ? __('Edit stock location') : __('New stock location') }}
                    </h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">
                                {{ __('Client') }} <span class="text-rose-500">*</span>
                            </label>

                            <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions" label-key="name_en"
                                sub-label-key="name_kh" :placeholder="__('Select a client…')" :disabled="(bool) $editingId" :clearable="!$editingId" />

                            @if ($editingId)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The client cannot be changed after creation.') }}
                                </p>
                            @endif

                            @error('client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="branch_id" class="{{ $label }}">
                            {{ __('Branch') }}
                        </label>

                        <x-searchable-select wire:model="branch_id" :options="$this->branchOptions" label-key="name_en"
                            sub-label-key="name_kh" :placeholder="$client_id === '' ? __('Select a client first') : __('No specific branch')" :disabled="$client_id === ''" />

                        @error('branch_id')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                                autofocus>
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
                        <div class="sm:col-span-2">
                            <label for="code" class="{{ $label }}">{{ __('Code') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="code" type="text" wire:model="code" placeholder="HO-MAIN"
                                maxlength="30" class="{{ $input }} font-mono uppercase">
                            <p class="mt-1 text-xs text-slate-400">
                                {{ __('Letters, numbers, dashes and underscores. Must be unique within the client.') }}
                            </p>
                            @error('code')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        {{-- Default location --}}
                        <label
                            class="group flex cursor-pointer items-start gap-3.5 rounded-xl border border-slate-200/80 bg-white p-4 transition-all duration-200
               hover:border-indigo-300 hover:bg-indigo-50/30
               has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50/50
               dark:border-white/10 dark:bg-white/[0.02]
               dark:hover:border-indigo-500/50 dark:hover:bg-indigo-500/[0.04]
               dark:has-[:checked]:border-indigo-500/60 dark:has-[:checked]:bg-indigo-500/[0.08]">

                            <input type="checkbox" wire:model="is_default"
                                class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer appearance-none rounded-md
                   border-2 border-slate-300 bg-white transition-all duration-200
                   checked:border-indigo-600 checked:bg-indigo-600
                   checked:bg-[url('data:image/svg+xml,%3Csvg_viewBox=%270_0_16_16%27_fill=%27none%27_xmlns=%27http://www.w3.org/2000/svg%27%3E%3Cpath_d=%27M3_8L6.5_11.5L13_4.5%27_stroke=%27white%27_stroke-width=%272%27_stroke-linecap=%27round%27_stroke-linejoin=%27round%27/%3E%3C/svg%3E')]
                   focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:ring-offset-0
                   dark:border-slate-600 dark:bg-slate-800
                   dark:checked:border-indigo-500 dark:checked:bg-indigo-500">

                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    {{ __('Default location') }}
                                </span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ __('Replaces the current default of this client.') }}
                                </span>
                            </span>

                            <i
                                class="bi bi-star text-base text-slate-400 transition-colors
                   group-has-[:checked]:text-indigo-500 dark:group-has-[:checked]:text-indigo-400">
                            </i>
                        </label>

                        {{-- Active location --}}
                        <label
                            class="group flex cursor-pointer items-start gap-3.5 rounded-xl border border-slate-200/80 bg-white p-4 transition-all duration-200
               hover:border-emerald-300 hover:bg-emerald-50/30
               has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50
               dark:border-white/10 dark:bg-white/[0.02]
               dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/[0.04]
               dark:has-[:checked]:border-emerald-500/60 dark:has-[:checked]:bg-emerald-500/[0.08]">

                            <input type="checkbox" wire:model="is_active"
                                class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer appearance-none rounded-md
                   border-2 border-slate-300 bg-white transition-all duration-200
                   checked:border-emerald-600 checked:bg-emerald-600
                   checked:bg-[url('data:image/svg+xml,%3Csvg_viewBox=%270_0_16_16%27_fill=%27none%27_xmlns=%27http://www.w3.org/2000/svg%27%3E%3Cpath_d=%27M3_8L6.5_11.5L13_4.5%27_stroke=%27white%27_stroke-width=%272%27_stroke-linecap=%27round%27_stroke-linejoin=%27round%27/%3E%3C/svg%3E')]
                   focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:ring-offset-0
                   dark:border-slate-600 dark:bg-slate-800
                   dark:checked:border-emerald-500 dark:checked:bg-emerald-500">

                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    {{ __('Location is active') }}
                                </span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ __('Allow this location to be used.') }}
                                </span>
                            </span>

                            <i
                                class="bi bi-check-circle text-base text-slate-400 transition-colors
                   group-has-[:checked]:text-emerald-500 dark:group-has-[:checked]:text-emerald-400">
                            </i>
                        </label>
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create location') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="$wire.set('confirmingDeleteId', null)">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"
                wire:click="$set('confirmingDeleteId', null)"></div>
            <div
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i
                        class="bi bi-exclamation-triangle"></i></span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">
                    {{ __('Delete this stock location?') }}</h3>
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

    {{-- Full logo preview (lightbox) --}}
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
