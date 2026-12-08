@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $cols = 6;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($c) => mb_strtoupper(mb_substr($c->name_en, 0, 2));
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage product categories across every client.') : __('Manage your product categories.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New category') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
    @php
        $tiles = [
            [
                'key' => '',
                'label' => __('All categories'),
                'value' => $stats['total'],
                'icon' => 'bi-tags',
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
                    placeholder="{{ __('Search category or client…') }}" class="{{ $input }} pl-10">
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

            <select wire:model.live="level" aria-label="{{ __('Filter by level') }}"
                class="{{ $input }} lg:w-44">
                <option value="">{{ __('All levels') }}</option>
                <option value="main">{{ __('Main categories') }}</option>
                <option value="sub">{{ __('Sub-categories') }}</option>
            </select>

            {{-- View: flat table / tree list --}}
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
                    <i class="bi bi-diagram-2"></i> {{ __('Tree') }}
                </button>
            </div>

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,clientFilter,level,view,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($categories->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-tags"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No categories found') }}
                </p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $categories->firstItem() - 1; @endphp

            {{-- ============ TREE VIEW: client heading, main categories with sub-categories indented ============ --}}
            @if ($mode === 'list')
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($groups as $clientId => $rows)
                        @php
                            $client = $rows->first()['category']->client;
                            $clientLogo = $logoUrl($client?->logo);
                        @endphp
                        <section wire:key="tg-{{ $clientId }}" class="px-4 py-4 sm:px-5">
                            @if ($isGrouped)
                                {{-- Client heading --}}
                                <div class="flex w-full cursor-pointer select-none items-center gap-3" role="button"
                                    tabindex="0"
                                    @click="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]"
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
                                        {{ trans_choice('{1} :count category|[2,*] :count categories', $rows->count()) }}
                                    </span>
                                </div>
                            @endif

                            {{-- Categories (depth = indentation, with tree guide) --}}
                            <ul
                                @if ($isGrouped) x-show="! closed[{{ $clientId }}]" class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5" @else class="space-y-1" @endif>
                                @foreach ($rows as $row)
                                    @php
                                        $category = $row['category'];
                                        $depth = $row['depth'];
                                    @endphp
                                    <li wire:key="tc-{{ $category->id }}" style="margin-left: {{ $depth * 1.5 }}rem"
                                        class="group/row relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
                                        @if ($isGrouped)
                                            <span
                                                class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>
                                        @endif

                                        <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                                            @if ($depth > 0)
                                                <i
                                                    class="bi bi-arrow-return-right text-slate-300 dark:text-slate-600"></i>
                                            @endif
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $depth === 0 ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300' }}">{{ $letters($category) }}</span>
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $category->name_en }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $category->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>

                                        @if ($category->children_count > 0)
                                            <span
                                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ trans_choice('{1} :count sub|[2,*] :count subs', $category->children_count) }}
                                            </span>
                                        @endif

                                        <button type="button" wire:click="toggleStatus({{ $category->id }})"
                                            role="switch" aria-checked="{{ $category->is_active ? 'true' : 'false' }}"
                                            title="{{ __('Toggle status') }}" class="flex items-center gap-2">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $category->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $category->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="hidden w-14 text-xs font-semibold sm:inline {{ $category->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ $category->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>

                                        <div class="flex gap-1">
                                            <button type="button" wire:click="createChild({{ $category->id }})"
                                                title="{{ __('Add sub-category') }}"
                                                aria-label="{{ __('Add sub-category') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300"><i
                                                    class="bi bi-node-plus"></i></button>
                                            <button type="button" wire:click="edit({{ $category->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            <button type="button" wire:click="confirmDelete({{ $category->id }})"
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
                {{-- ============ TABLE VIEW ============ --}}
                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Category') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Parent') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Sub-categories') }}</th>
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
                                                    {{ trans_choice('{1} :count category|[2,*] :count categories', $items->count()) }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            @endif

                            <tbody wire:key="gb-{{ $clientId }}"
                                class="divide-y divide-slate-100 dark:divide-white/5"
                                @if ($isGrouped) x-show="! closed[{{ $clientId }}]" @endif>
                                @foreach ($items as $category)
                                    @php $n++; @endphp
                                    <tr wire:key="category-{{ $category->id }}"
                                        class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                        <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                            {{ $n }}</td>

                                        <td class="px-3 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $category->parent_id ? 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">{{ $letters($category) }}</span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $category->name_en }}</p>
                                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                        {{ $category->name_kh ?: '—' }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="max-w-[14rem] px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                            @if ($category->parent)
                                                <span class="inline-flex max-w-full items-center gap-1.5">
                                                    <i class="bi bi-arrow-return-right text-slate-400"></i>
                                                    <span class="truncate">{{ $category->parent->name_en }}</span>
                                                </span>
                                            @else
                                                <span
                                                    class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('Main') }}</span>
                                            @endif
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <span
                                                class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                                                <i class="bi bi-diagram-2 text-slate-400"></i>
                                                {{ $category->children_count }}
                                            </span>
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <button type="button" wire:click="toggleStatus({{ $category->id }})"
                                                role="switch"
                                                aria-checked="{{ $category->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $category->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $category->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $category->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                    {{ $category->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        </td>

                                        <td class="py-3.5 pl-3 pr-5">
                                            <div class="flex justify-end gap-1">
                                                <button type="button" wire:click="createChild({{ $category->id }})"
                                                    title="{{ __('Add sub-category') }}"
                                                    aria-label="{{ __('Add sub-category') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                                    <i class="bi bi-node-plus"></i>
                                                </button>
                                                <button type="button" wire:click="edit({{ $category->id }})"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $category->id }})"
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
                            @foreach ($items as $category)
                                <div wire:key="category-m-{{ $category->id }}" class="space-y-3 p-4">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $category->parent_id ? 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">{{ $letters($category) }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $category->name_en }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                {{ $category->name_kh ?: '—' }}</p>
                                        </div>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $category->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                        <div>
                                            <dt class="text-slate-400">{{ __('Parent') }}</dt>
                                            <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                                {{ $category->parent?->name_en ?: __('Main') }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-400">{{ __('Sub-categories') }}</dt>
                                            <dd class="font-medium text-slate-700 dark:text-slate-200">
                                                {{ $category->children_count }}</dd>
                                        </div>
                                    </dl>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $category->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="toggleStatus({{ $category->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                            {{ $category->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        <button type="button" wire:click="createChild({{ $category->id }})"
                                            aria-label="{{ __('Add sub-category') }}"
                                            class="rounded-xl bg-emerald-50 px-4 py-2 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"><i
                                                class="bi bi-node-plus"></i></button>
                                        <button type="button" wire:click="confirmDelete({{ $category->id }})"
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

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $mode === 'list'
                        ? __('Showing :from–:to of :total main categories', [
                            'from' => $categories->firstItem(),
                            'to' => $categories->lastItem(),
                            'total' => $categories->total(),
                        ])
                        : __('Showing :from–:to of :total', [
                            'from' => $categories->firstItem(),
                            'to' => $categories->lastItem(),
                            'total' => $categories->total(),
                        ]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($categories->hasPages())
                        <div>{{ $categories->links() }}</div>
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
                        {{ $editingId ? __('Edit category') : __('New category') }}
                    </h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">{{ __('Client') }} <span
                                    class="text-rose-500">*</span></label>
                            <select id="client_id" wire:model.live="client_id" class="{{ $input }}"
                                @disabled($editingId)>
                                <option value="">{{ __('Select a client…') }}</option>
                                @foreach ($this->clientOptions as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                @endforeach
                            </select>
                            @if ($editingId)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The client cannot be changed after creation.') }}</p>
                            @endif
                            @error('client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="parent_id" class="{{ $label }}">{{ __('Parent category') }}</label>
                        <select id="parent_id" wire:model="parent_id" class="{{ $input }}"
                            @disabled($client_id === '')>
                            <option value="">
                                {{ $client_id === '' ? __('Select a client first') : __('None (main category)') }}
                            </option>
                            @foreach ($this->parentOptions as $p)
                                <option value="{{ $p['id'] }}">{{ $p['label'] }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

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
                        class="flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <input type="checkbox" wire:model="is_active"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Category is active') }}</span>
                    </label>
                    @error('is_active')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create category') }}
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this category?') }}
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

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
