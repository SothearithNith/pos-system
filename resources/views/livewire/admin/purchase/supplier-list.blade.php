@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $general = \App\Livewire\Admin\Purchase\SupplierList::GENERAL_SUPPLIER_CODE;
    $cols = 5;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($s) => mb_strtoupper(mb_substr($s->name_en, 0, 2));
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 4000)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform
                ? __('Manage the suppliers of every client and the general supplier.')
                : __('Manage the suppliers you purchase from.') }}
        </p>

        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New supplier') }}
        </button>
    </div>

    {{-- Summary tiles (status tiles double as filters) --}}
    @php
        $tiles = [
            [
                'click' => "\$set('status', '')",
                'selected' => $status === '',
                'label' => __('All suppliers'),
                'value' => $stats['total'],
                'icon' => 'bi-truck',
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
                'label' => __('Added this month'),
                'value' => $stats['recent'],
                'icon' => 'bi-calendar-plus',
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
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search name, code, contact or phone…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-56">
                    <option value="">{{ __('All clients') }}</option>
                    <option value="general">{{ __('General suppliers') }}</option>
                    @foreach ($this->filterClients as $c)
                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                    @endforeach
                </select>
            @endif

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short wire:target="search,status,clientFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($suppliers->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-truck"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No suppliers found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $suppliers->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Supplier') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Contact') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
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
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300"><i
                                                        class="bi bi-globe2"></i></span>
                                                <div class="min-w-0 flex-1">
                                                    <span
                                                        class="font-semibold text-slate-900 dark:text-white">{{ __('General suppliers') }}</span>
                                                    <span
                                                        class="ml-1.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Not linked to a client') }}</span>
                                                </div>
                                            @else
                                                @php $clientLogo = $logoUrl($client?->logo); @endphp
                                                @if ($clientLogo)
                                                    <img src="{{ $clientLogo }}" alt="" loading="lazy"
                                                        class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-white/10">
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
                                            @endif
                                            <span
                                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                                {{ trans_choice('{1} :count supplier|[2,*] :count suppliers', $items->count()) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endif

                        <tbody wire:key="gb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                            @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                            @foreach ($items as $supplier)
                                @php
                                    $n++;
                                    $isSystem = $supplier->isSystem();
                                    $canManage = $this->canManage($supplier);
                                @endphp
                                <tr wire:key="supplier-{{ $supplier->id }}"
                                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>

                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $supplier->client_id ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' : 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' }}">{{ $letters($supplier) }}</span>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $supplier->name_en }}
                                                    @if ($isSystem)
                                                        <span
                                                            class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 align-middle text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">{{ __('System') }}</span>
                                                    @endif
                                                </p>
                                                <p
                                                    class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                                    @if ($supplier->code)
                                                        <span
                                                            class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ $supplier->code }}</span>
                                                    @endif
                                                    <span class="truncate">{{ $supplier->name_kh ?: '' }}</span>
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($supplier->contact_person)
                                            <p class="text-slate-700 dark:text-slate-200">
                                                {{ $supplier->contact_person }}</p>
                                        @endif
                                        <div class="flex flex-col gap-0.5 text-xs">
                                            @if ($supplier->phone)
                                                <a href="tel:{{ $supplier->phone }}"
                                                    class="inline-flex items-center gap-1.5 text-slate-500 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300"><i
                                                        class="bi bi-telephone"></i>{{ $supplier->phone }}</a>
                                            @endif
                                            @if ($supplier->email)
                                                <a href="mailto:{{ $supplier->email }}"
                                                    class="inline-flex items-center gap-1.5 truncate text-slate-500 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300"><i
                                                        class="bi bi-envelope"></i>{{ $supplier->email }}</a>
                                            @endif
                                            @if (!$supplier->contact_person && !$supplier->phone && !$supplier->email)
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($canManage)
                                            <button type="button" wire:click="toggleStatus({{ $supplier->id }})"
                                                role="switch"
                                                aria-checked="{{ $supplier->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $supplier->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $supplier->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $supplier->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                    {{ $supplier->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $supplier->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $supplier->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            @if ($canManage)
                                                <button type="button" wire:click="edit({{ $supplier->id }})"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $supplier->id }})"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1.5 p-2 text-xs text-slate-400"
                                                    title="{{ $isSystem ? __('The general supplier is managed by the system.') : __('General suppliers can be used but not changed.') }}">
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

            {{-- Mobile: compact cards, same grouping --}}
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
                                {{ $groupId === 0 ? __('General suppliers') : $client?->name_en ?? __('Unknown client') }}
                            </span>
                            <span
                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                        </button>
                    @endif

                    <div wire:key="mgb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                        @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                        @foreach ($items as $supplier)
                            @php
                                $canManage = $this->canManage($supplier);
                            @endphp
                            <div wire:key="supplier-m-{{ $supplier->id }}" class="space-y-3 p-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $supplier->client_id ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' : 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' }}">{{ $letters($supplier) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                                            {{ $supplier->name_en }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $supplier->code ?: '—' }}@if ($supplier->name_kh)
                                                · {{ $supplier->name_kh }}
                                            @endif
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                        <span
                                            class="h-1.5 w-1.5 rounded-full {{ $supplier->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        {{ $supplier->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>

                                @if ($supplier->contact_person || $supplier->phone || $supplier->email)
                                    <div
                                        class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                        @if ($supplier->contact_person)
                                            <span><i class="bi bi-person"></i> {{ $supplier->contact_person }}</span>
                                        @endif
                                        @if ($supplier->phone)
                                            <a href="tel:{{ $supplier->phone }}"><i class="bi bi-telephone"></i>
                                                {{ $supplier->phone }}</a>
                                        @endif
                                        @if ($supplier->email)
                                            <a href="mailto:{{ $supplier->email }}"><i class="bi bi-envelope"></i>
                                                {{ $supplier->email }}</a>
                                        @endif
                                    </div>
                                @endif

                                @if ($canManage)
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="edit({{ $supplier->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                        <button type="button" wire:click="toggleStatus({{ $supplier->id }})"
                                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                            {{ $supplier->is_active ? __('Deactivate') : __('Activate') }}</button>
                                        <button type="button" wire:click="confirmDelete({{ $supplier->id }})"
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
                    {{ __('Showing :from–:to of :total', ['from' => $suppliers->firstItem(), 'to' => $suppliers->lastItem(), 'total' => $suppliers->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($suppliers->hasPages())
                        <div>{{ $suppliers->links() }}</div>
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
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" x-data="{ show: false }"
            x-init="$nextTick(() => show = true)">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[94vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                {{-- Header --}}
                <div
                    class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-5 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl text-white shadow-lg shadow-indigo-500/30">
                        <i class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-truck' }}"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit supplier') : __('New supplier') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $editingId ? __('Update the details of this supplier.') : __('Add a supplier you purchase products from.') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 hover:ring-rose-200 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                {{-- Body --}}
                <div class="relative min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-6">

                    {{-- Basic info --}}
                    <section class="space-y-4">
                        <h3
                            class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <i class="bi bi-building"></i> {{ __('Basic info') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>

                        @if ($isPlatform)
                            <div>
                                <label for="client_id"
                                    class="{{ $label }}">{{ __('Available to') }}</label>
                                <select id="client_id" wire:model="client_id" class="{{ $input }}"
                                    @disabled($editingId)>
                                    <option value="">{{ __('General supplier (no client)') }}</option>
                                    @foreach ($this->clientOptions as $c)
                                        <option value="{{ $c->id }}">
                                            {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $editingId ? __('This cannot be changed after creation.') : __('Pick the client that owns this supplier.') }}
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
                                <input id="name_en" type="text" wire:model="name_en"
                                    class="{{ $input }}" autofocus>
                                @error('name_en')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                                <input id="name_kh" type="text" wire:model="name_kh"
                                    class="{{ $input }}">
                                @error('name_kh')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="code"
                                    class="{{ $label }}">{{ __('Supplier code') }}</label>
                                <input id="code" type="text" wire:model="code"
                                    class="{{ $input }} font-mono uppercase" placeholder="SUP-0001">
                                @error('code')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="tin_no" class="{{ $label }}">{{ __('TIN no.') }}</label>
                                <input id="tin_no" type="text" wire:model="tin_no"
                                    class="{{ $input }} font-mono">
                                @error('tin_no')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- Contact --}}
                    <section class="space-y-4">
                        <h3
                            class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <i class="bi bi-person-lines-fill"></i> {{ __('Contact') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact_person"
                                    class="{{ $label }}">{{ __('Contact person') }}</label>
                                <div class="relative">
                                    <i
                                        class="bi bi-person pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="contact_person" type="text" wire:model="contact_person"
                                        class="{{ $input }} pl-10">
                                </div>
                                @error('contact_person')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="phone" class="{{ $label }}">{{ __('Phone') }}</label>
                                <div class="relative">
                                    <i
                                        class="bi bi-telephone pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="phone" type="tel" wire:model="phone"
                                        class="{{ $input }} pl-10">
                                </div>
                                @error('phone')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="email" class="{{ $label }}">{{ __('Email') }}</label>
                                <div class="relative">
                                    <i
                                        class="bi bi-envelope pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="email" type="email" wire:model="email"
                                        class="{{ $input }} pl-10">
                                </div>
                                @error('email')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
                                <textarea id="address" rows="2" wire:model="address" class="{{ $input }} resize-none"></textarea>
                                @error('address')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- Other --}}
                    <section class="space-y-4">
                        <h3
                            class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <i class="bi bi-sticky"></i> {{ __('Other') }}
                            <span class="h-px flex-1 bg-slate-100 dark:bg-white/10"></span>
                        </h3>

                        <div>
                            <label for="note" class="{{ $label }}">{{ __('Note') }}</label>
                            <textarea id="note" rows="2" wire:model="note" class="{{ $input }} resize-none"
                                placeholder="{{ __('Payment terms, delivery days…') }}"></textarea>
                            @error('note')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <label
                            class="relative flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200 transition hover:ring-indigo-300 dark:bg-slate-800/60 dark:ring-white/10">
                            <span>
                                <span class="block text-sm font-medium text-slate-700 dark:text-slate-200">
                                    {{ $is_active ? __('Active') : __('Inactive') }}</span>
                                <span
                                    class="text-xs text-slate-400">{{ __('Inactive suppliers are kept for purchase history.') }}</span>
                            </span>
                            <input type="checkbox" wire:model.live="is_active" class="peer sr-only">
                            <span
                                class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                        </label>
                    </section>
                </div>

                {{-- Footer --}}
                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create supplier') }}
                    </button>
                </div>
            </form>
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this supplier?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Suppliers with purchases cannot be deleted. Deactivate them instead.') }}</p>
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
