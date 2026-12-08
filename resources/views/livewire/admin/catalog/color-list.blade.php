@php
    $isPlatform = !$this->scopedClientId;
    $canManage = fn($s) => $isPlatform || (int) $s->client_id === $this->scopedClientId;
    $cols = 5;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($s) => mb_strtoupper(mb_substr($s->name_en, 0, 2));
    // only hex codes are drawn as a swatch (also keeps the inline style safe)
    $swatch = fn($s) => preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $s->code) ? $s->code : null;
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform
                ? __('Manage the default colors shared with every client, and the colors of each client.')
                : __('Default colors are shared with you. Add your own colors for anything missing.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ $isPlatform ? __('New color') : __('New own color') }}
        </button>
    </div>

    {{-- Summary tiles (status tiles double as filters) --}}
    @php
        $tiles = [
            [
                'click' => "\$set('status', '')",
                'selected' => $status === '',
                'label' => __('All colors'),
                'value' => $stats['total'],
                'icon' => 'bi-palette',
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
                'label' => __('Default colors'),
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
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <button type="button" wire:click="{{ $tile['click'] }}"
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition hover:shadow-md hover:shadow-slate-900/5 dark:bg-slate-900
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

    {{-- Table card: search lives in the same card as the table --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search color…') }}"
                    class="{{ $input }} pl-10">
            </div>

            <select wire:model.live="scopeFilter" aria-label="{{ __('Filter by owner') }}"
                class="{{ $input }} lg:w-56">
                <option value="">{{ __('All colors') }}</option>
                <option value="default">{{ __('Default colors') }}</option>
                @if ($isPlatform)
                    @foreach ($this->filterClients as $c)
                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                    @endforeach
                @else
                    <option value="mine">{{ __('My colors') }}</option>
                @endif
            </select>

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short wire:target="search,status,scopeFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($colors->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-palette"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No colors found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $colors->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Color') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Code') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>

                    @foreach ($groups as $groupId => $items)
                        @php $client = $items->first()->client; @endphp

                        @if ($isGrouped)
                            {{-- Group header: default colors or a client --}}
                            <tbody wire:key="gh-{{ $groupId }}">
                                <tr class="cursor-pointer select-none border-y border-slate-100 bg-slate-50/60 transition hover:bg-slate-100/70 dark:border-white/5 dark:bg-white/[0.04] dark:hover:bg-white/[0.07]"
                                    @click="closed[{{ $groupId }}] = ! closed[{{ $groupId }}]">
                                    <td colspan="{{ $cols }}" class="px-5 py-2.5">
                                        <div class="flex items-center gap-3">
                                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                                                :class="closed[{{ $groupId }}] ? '-rotate-90' : ''"></i>
                                            @if ($groupId === 0)
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300"><i
                                                        class="bi bi-globe2"></i></span>
                                                <div class="min-w-0 flex-1">
                                                    <span
                                                        class="font-semibold text-slate-900 dark:text-white">{{ __('Default colors') }}</span>
                                                    <span
                                                        class="ml-1.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Shared with every client') }}</span>
                                                </div>
                                            @else
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                                    {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                                                </span>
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
                                            @endif
                                            <span
                                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ trans_choice('{1} :count color|[2,*] :count colors', $items->count()) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endif

                        <tbody wire:key="gb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                            @foreach ($items as $color)
                                @php
                                    $n++;
                                    $manage = $canManage($color);
                                    $isDefault = $color->client_id === null;
                                @endphp
                                <tr wire:key="color-{{ $color->id }}"
                                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @php $sw = $swatch($color); @endphp
                                            @if ($sw)
                                                <span
                                                    class="h-11 w-11 shrink-0 rounded-xl shadow-inner ring-1 ring-slate-200 dark:ring-white/20"
                                                    style="background-color: {{ $sw }}"
                                                    title="{{ $sw }}"></span>
                                            @else
                                                <span
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $isDefault ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">{{ $letters($color) }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $color->name_en }}
                                                    @if ($isDefault && !$isGrouped)
                                                        <span
                                                            class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 align-middle text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default') }}</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $color->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($color->code)
                                            <span
                                                class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $color->code }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($manage)
                                            <button type="button" wire:click="toggleStatus({{ $color->id }})"
                                                role="switch"
                                                aria-checked="{{ $color->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $color->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $color->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $color->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                    {{ $color->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $color->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $color->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $color->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            @if ($manage)
                                                <button type="button" wire:click="edit({{ $color->id }})"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $color->id }})"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1.5 p-2 text-xs text-slate-400"
                                                    title="{{ __('Default colors are managed by the platform.') }}">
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

            {{-- Mobile: compact rows, same grouping --}}
            <div class="md:hidden">
                @foreach ($groups as $groupId => $items)
                    @php $client = $items->first()->client; @endphp

                    @if ($isGrouped)
                        <button type="button" wire:key="mgh-{{ $groupId }}"
                            @click="closed[{{ $groupId }}] = ! closed[{{ $groupId }}]"
                            class="flex w-full items-center gap-2.5 border-y border-slate-100 bg-slate-50/70 px-4 py-2.5 text-left dark:border-white/5 dark:bg-white/[0.04]">
                            <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform"
                                :class="closed[{{ $groupId }}] ? '-rotate-90' : ''"></i>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                {{ $groupId === 0 ? __('Default colors') : $client?->name_en ?? __('Unknown client') }}
                            </span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                        </button>
                    @endif

                    <div wire:key="mgb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                        @foreach ($items as $color)
                            @php
                                $manage = $canManage($color);
                                $isDefault = $color->client_id === null;
                            @endphp
                            <div wire:key="color-m-{{ $color->id }}" class="space-y-3 p-4">
                                <div class="flex items-center gap-3">
                                    @php $sw = $swatch($color); @endphp
                                    @if ($sw)
                                        <span
                                            class="h-12 w-12 shrink-0 rounded-xl shadow-inner ring-1 ring-slate-200 dark:ring-white/20"
                                            style="background-color: {{ $sw }}"
                                            title="{{ $sw }}"></span>
                                    @else
                                        <span
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $isDefault ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' }}">{{ $letters($color) }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $color->name_en }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $color->name_kh ?: '—' }}@if ($color->code)
                                                · {{ $color->code }}
                                                @endif @if ($isDefault && !$isGrouped)
                                                    · {{ __('Default') }}
                                                @endif
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $color->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $color->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $color->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                                @if ($manage)
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $color->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="toggleStatus({{ $color->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                            {{ $color->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        <button type="button" wire:click="confirmDelete({{ $color->id }})"
                                            aria-label="{{ __('Delete') }}"
                                            class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                @else
                                    <p class="flex items-center gap-1.5 text-xs text-slate-400"><i
                                            class="bi bi-lock"></i> {{ __('Read only') }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $colors->firstItem(), 'to' => $colors->lastItem(), 'total' => $colors->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($colors->hasPages())
                        <div>{{ $colors->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}">{{ $pageSize }} / {{ __('page') }}</option>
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
                class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ $editingId ? __('Edit color') : __('New color') }}
                    </h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">{{ __('Available to') }}</label>
                            <select id="client_id" wire:model="client_id" class="{{ $input }}"
                                @disabled($editingId)>
                                <option value="">{{ __('Default color (every client)') }}</option>
                                @foreach ($this->clientOptions as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $editingId ? __('This cannot be changed after creation.') : __('A default color is shared with all clients and can only be edited here.') }}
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
                            <input id="name_en" type="text" wire:model="name_en" placeholder="Red"
                                class="{{ $input }}" autofocus>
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

                    <div x-data="{ c: $wire.entangle('code') }">
                        <label for="code" class="{{ $label }}">{{ __('Color code') }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" aria-label="{{ __('Pick a color') }}"
                                :value="/^#[0-9a-f]{6}$/i.test(c) ? c : '#000000'"
                                @input="c = $event.target.value.toUpperCase()"
                                class="h-10 w-12 shrink-0 cursor-pointer rounded-xl border-0 bg-slate-50 p-1 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                            <input id="code" type="text" x-model="c" maxlength="30"
                                placeholder="#FF0000" class="{{ $input }} font-mono uppercase">
                        </div>
                        <p class="mt-1 text-xs text-slate-400">{{ __('Hex code, e.g. #FF0000. Optional.') }}</p>
                        @error('code')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <input type="checkbox" wire:model="is_active"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Color is active') }}</span>
                    </label>
                    @error('is_active')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror

                    @unless ($isPlatform || $editingId)
                        <p class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <i class="bi bi-info-circle mt-0.5"></i>
                            {{ __('This color will only be available to your company.') }}
                        </p>
                    @endunless
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create color') }}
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this color?') }}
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

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi"
            :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
                'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
