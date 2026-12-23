@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $cols = 8 + ($isGrouped ? 0 : ($isPlatform ? 1 : 0));

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($b) => mb_strtoupper(mb_substr($b->abbreviation ?: $b->name_en, 0, 2));
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage branches across every client.') : __('Manage your company branches.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New branch') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
    @php
        $tiles = [
            [
                'key' => '',
                'label' => __('All branches'),
                'value' => $stats['total'],
                'icon' => 'bi-diagram-3',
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
                    placeholder="{{ __('Search branch, code, phone or client…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-56">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($this->filterClients as $c)
                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                    @endforeach
                </select>

                {{-- View: clients with branches / branches only --}}
                <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1 dark:bg-white/10" role="group"
                    aria-label="{{ __('View') }}">
                    <button type="button" wire:click="$set('view', 'client')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition
                               {{ $mode === 'client' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi bi-list-nested"></i> {{ __('By client') }}
                    </button>
                    <button type="button" wire:click="$set('view', 'list')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition
                               {{ $mode === 'list' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi bi-list-ul"></i> {{ __('List') }}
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
            wire:target="search,status,clientFilter,view,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($branches->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-diagram-3"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No branches found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $branches->firstItem() - 1; @endphp

            {{-- By client: client heading, branches indented underneath --}}
            @if ($mode === 'client')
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
                                    {{ trans_choice('{1} :count branch|[2,*] :count branches', $items->count()) }}
                                </span>
                            </div>

                            {{-- Branches (indented, with tree guide) --}}
                            <ul x-show="! closed[{{ $clientId }}]"
                                class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5">
                                @foreach ($items as $branch)
                                    @php $bLogo = $logoUrl($branch->logo); @endphp
                                    <li wire:key="lb-{{ $branch->id }}"
                                        class="group/row relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
                                        <span
                                            class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

                                        <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                                            @if ($bLogo)
                                                <button type="button" aria-label="{{ __('Preview logo') }}"
                                                    @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                                                    class="group relative h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                                    <img src="{{ $bLogo }}" alt="" loading="lazy"
                                                        class="h-full w-full object-cover">
                                                    <span
                                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                                                            class="bi bi-arrows-fullscreen text-[10px]"></i></span>
                                                </button>
                                            @else
                                                <span
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold text-slate-500 dark:bg-white/10 dark:text-slate-300">{{ $letters($branch) }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $branch->name_en }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $branch->name_kh ?: '—' }}
                                                    @if ($branch->phone)
                                                        · {{ $branch->phone }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        <span
                                            class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $branch->abbreviation }}</span>

                                        <button type="button" wire:click="toggleStatus({{ $branch->id }})"
                                            role="switch" aria-checked="{{ $branch->is_active ? 'true' : 'false' }}"
                                            title="{{ __('Toggle status') }}" class="flex items-center gap-2">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $branch->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $branch->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="hidden w-14 text-xs font-semibold sm:inline {{ $branch->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ $branch->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>

                                        <div class="flex gap-1">
                                            <button type="button" wire:click="edit({{ $branch->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            <button type="button" wire:click="confirmDelete({{ $branch->id }})"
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
                                <th class="px-3 py-3 font-semibold">{{ __('Branch') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Code') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Phone') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Address') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Stock') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                            </tr>
                        </thead>

                        @foreach ($groups as $clientId => $items)
                            <tbody wire:key="gb-{{ $clientId }}"
                                class="divide-y divide-slate-100 dark:divide-white/5">
                                @foreach ($items as $branch)
                                    @php
                                        $n++;
                                        $bLogo = $logoUrl($branch->logo);
                                    @endphp
                                    <tr wire:key="branch-{{ $branch->id }}"
                                        class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                        <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                            {{ $n }}</td>

                                        <td class="px-3 py-3.5">
                                            <div class="flex items-center gap-3">
                                                @if ($bLogo)
                                                    <button type="button" title="{{ __('Preview logo') }}"
                                                        aria-label="{{ __('Preview logo') }}"
                                                        @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                                                        class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                        <img src="{{ $bLogo }}" alt="" loading="lazy"
                                                            class="h-full w-full object-cover">
                                                        <span
                                                            class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100">
                                                            <i class="bi bi-arrows-fullscreen text-xs"></i>
                                                        </span>
                                                    </button>
                                                @else
                                                    <span
                                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($branch) }}</span>
                                                @endif
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                        {{ $branch->name_en }}</p>
                                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                        {{ $branch->name_kh ?: '—' }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <span
                                                class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $branch->abbreviation }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                            {{ $branch->phone ?: '—' }}</td>
                                        <td class="max-w-[16rem] px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                            <p class="truncate" title="{{ $branch->address }}">
                                                {{ $branch->address ?: '—' }}</p>
                                        </td>
                                        <td class="px-3 py-3.5">
                                            <span
                                                class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                                                <i class="bi bi-geo-alt text-slate-400"></i>
                                                {{ $branch->stock_locations_count }}
                                            </span>
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <button type="button" wire:click="toggleStatus({{ $branch->id }})"
                                                role="switch"
                                                aria-checked="{{ $branch->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $branch->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $branch->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $branch->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                    {{ $branch->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        </td>

                                        <td class="py-3.5 pl-3 pr-5">
                                            <div class="flex justify-end gap-1">
                                                <button type="button" wire:click="edit({{ $branch->id }})"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $branch->id }})"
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
                        <div wire:key="mgb-{{ $clientId }}"
                            class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($items as $branch)
                                @php $bLogo = $logoUrl($branch->logo); @endphp
                                <div wire:key="branch-m-{{ $branch->id }}" class="space-y-3 p-4">
                                    <div class="flex items-center gap-3">
                                        @if ($bLogo)
                                            <button type="button" aria-label="{{ __('Preview logo') }}"
                                                @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                                                class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                                <img src="{{ $bLogo }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <span
                                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($branch) }}</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $branch->name_en }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                {{ $branch->name_kh ?: '—' }}</p>
                                        </div>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $branch->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $branch->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                        <div>
                                            <dt class="text-slate-400">{{ __('Code') }}</dt>
                                            <dd class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                                                {{ $branch->abbreviation }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-400">{{ __('Phone') }}</dt>
                                            <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                                {{ $branch->phone ?: '—' }}</dd>
                                        </div>
                                        <div class="col-span-2">
                                            <dt class="text-slate-400">{{ __('Address') }}</dt>
                                            <dd class="font-medium text-slate-700 dark:text-slate-200">
                                                {{ $branch->address ?: '—' }}</dd>
                                        </div>
                                    </dl>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $branch->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="toggleStatus({{ $branch->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                            {{ $branch->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        <button type="button" wire:click="confirmDelete({{ $branch->id }})"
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
                <x-pill-pagination :paginator="$branches" />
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
                        {{ $editingId ? __('Edit branch') : __('New branch') }}
                    </h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <div>
                        <span class="{{ $label }}">{{ __('Logo') }}</span>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                @if ($logo && method_exists($logo, 'temporaryUrl'))
                                    <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-cover"
                                        alt="">
                                @elseif ($existingLogo)
                                    <img src="{{ $existingLogo }}" class="h-full w-full object-cover"
                                        alt="">
                                @else
                                    <i class="bi bi-image text-xl text-slate-400"></i>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-slate-100 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                                        <i class="bi bi-upload"></i> {{ __('Choose image') }}
                                        <input type="file" wire:model="logo"
                                            accept="image/jpeg,image/png,image/webp" class="sr-only">
                                    </label>
                                    @if ($editingId && ($existingLogo || $logo))
                                        <button type="button" wire:click="clearLogo"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                            <i class="bi bi-trash3"></i> {{ __('Remove') }}
                                        </button>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $remove_logo && !$logo ? __('The current logo will be removed when you save.') : __('JPG, PNG or WebP, up to 5 MB.') }}
                                </p>
                                <div wire:loading wire:target="logo" class="mt-1 text-xs text-indigo-500">
                                    {{ __('Uploading…') }}</div>
                                @error('logo')
                                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">{{ __('Client') }} <span
                                    class="text-rose-500">*</span></label>
                            <select id="client_id" wire:model="client_id" class="{{ $input }}">
                                <option value="">{{ __('Select a client…') }}</option>
                                @foreach ($this->clientOptions as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                @endforeach
                            </select>
                            @error('client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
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
                        <div>
                            <label for="abbreviation" class="{{ $label }}">{{ __('Abbreviation') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="abbreviation" type="text" wire:model="abbreviation" placeholder="HO"
                                class="{{ $input }} font-mono">
                            <p class="mt-1 text-xs text-slate-400">
                                {{ __('Used for the default stock code, e.g. HO-MAIN.') }}</p>
                            @error('abbreviation')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="phone" class="{{ $label }}">{{ __('Phone') }}</label>
                            <input id="phone" type="text" wire:model="phone" class="{{ $input }}">
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
                        <textarea id="address" rows="2" wire:model="address" class="{{ $input }}"></textarea>
                        @error('address')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>


                    <label
                        class="flex cursor-pointer items-center justify-between rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/70 transition hover:bg-slate-100 dark:bg-white/[0.03] dark:ring-white/10 dark:hover:bg-white/[0.06]">

                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                                <i class="bi bi-building-check text-base"></i>
                            </span>

                            <div>
                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    {{ __('Branch is active') }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('Allow this branch to operate') }}
                                </p>
                            </div>
                        </div>

                        <span class="relative inline-flex shrink-0">
                            <input type="checkbox" wire:model="is_active" class="peer sr-only">

                            <span
                                class="h-6 w-11 rounded-full bg-slate-300 transition-colors duration-200 peer-checked:bg-indigo-600 peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/20 dark:bg-slate-600 dark:peer-checked:bg-indigo-500"></span>

                            <span
                                class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 peer-checked:translate-x-5"></span>
                        </span>
                    </label>


                    @unless ($editingId)
                        <p class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <i class="bi bi-info-circle mt-0.5"></i>
                            {{ __('A default “Main Stock” location is created automatically for every new branch.') }}
                        </p>
                    @endunless
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,logo"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create branch') }}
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this branch?') }}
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
