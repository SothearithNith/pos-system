@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $money = fn($v) => number_format((float) $v, 2);
    $num = fn($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $discountText = function ($g) use ($money, $num) {
        if (!$g->discount_type || (float) $g->discount_value <= 0) {
            return null;
        }
        return $g->discount_type === 'percent' ? $num($g->discount_value) . '%' : $money($g->discount_value);
    };

    $tiles = [
        [
            'key' => '',
            'label' => __('All groups'),
            'value' => $stats['total'],
            'icon' => 'bi-people',
            'tone' => 'indigo',
        ],
        [
            'key' => 'active',
            'label' => __('Active'),
            'value' => $stats['active'],
            'icon' => 'bi-check-circle',
            'tone' => 'emerald',
        ],
        [
            'key' => 'inactive',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-pause-circle',
            'tone' => 'slate',
        ],
    ];
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Membership levels with an automatic discount. Discounts can be limited to one group.') }}</p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New group') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        @foreach ($tiles as $tile)
            @php $selected = $status === $tile['key']; @endphp
            <button type="button" wire:click="$set('status', '{{ $tile['key'] }}')"
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition hover:shadow-md hover:shadow-slate-900/5 dark:bg-slate-900
                       {{ $selected ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}"><i
                        class="bi {{ $tile['icon'] }}"></i></span>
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
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by group name…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === 'active' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short wire:target="search,status,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($groups->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-people"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">
                    {{ __('No customer groups found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $groups->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Group') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Automatic discount') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Auto-upgrade at') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Customers') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Discounts') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($groups as $g)
                            @php
                                $n++;
                                $dt = $discountText($g);
                            @endphp
                            <tr wire:key="gr-{{ $g->id }}"
                                class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                    {{ $n }}</td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones['violet'] }}"><i
                                                class="bi bi-award"></i></span>
                                        <div class="min-w-0">
                                            <button type="button" wire:click="edit({{ $g->id }})"
                                                class="block max-w-[15rem] truncate text-left font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $g->name_en }}</button>
                                            <p
                                                class="flex items-center gap-1.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                                @if ($g->name_kh)
                                                    <span class="truncate">{{ $g->name_kh }}</span>
                                                @endif
                                                @if ($g->is_default)
                                                    <span
                                                        class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300"><i
                                                            class="bi bi-star-fill"></i> {{ __('Default') }}</span>
                                                @endif
                                                @if ($isMaster && isset($clientNames[$g->client_id]))
                                                    <span
                                                        class="truncate rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300"><i
                                                            class="bi bi-building"></i>
                                                        {{ $clientNames[$g->client_id] }}</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($dt)
                                        <p
                                            class="text-lg font-bold leading-none tracking-tight text-slate-900 dark:text-white">
                                            {{ $dt }}</p>
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $g->discount_type === 'percent' ? __('off the price') : __('fixed amount') }}
                                        </p>
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('None') }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-xs tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ (float) $g->min_total_spent > 0 ? $money($g->min_total_spent) : '—' }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold tabular-nums {{ $tones['sky'] }}"><i
                                            class="bi bi-person"></i> {{ $g->customers_count }}</span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold tabular-nums {{ $g->discounts_count ? $tones['indigo'] : $tones['slate'] }}"><i
                                            class="bi bi-percent"></i> {{ $g->discounts_count }}</span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <button type="button" wire:click="toggleStatus({{ $g->id }})"
                                        role="switch" aria-checked="{{ $g->is_active ? 'true' : 'false' }}"
                                        title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                        <span
                                            class="relative h-6 w-11 shrink-0 rounded-full transition {{ $g->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                            <span
                                                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $g->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $g->is_active ? $tones['emerald'] : $tones['slate'] }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $g->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $g->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </button>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $g->id }})"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                class="bi bi-pencil-square"></i></button>
                                        <button type="button" wire:click="confirmDelete({{ $g->id }})"
                                            title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($groups as $g)
                    @php $dt = $discountText($g); @endphp
                    <div wire:key="gr-m-{{ $g->id }}" class="space-y-3 p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones['violet'] }}"><i
                                    class="bi bi-award"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $g->name_en }}
                                    @if ($g->is_default)
                                        <i class="bi bi-star-fill text-xs text-amber-500"></i>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $g->name_kh }}@if ($isMaster && isset($clientNames[$g->client_id]))
                                        · {{ $clientNames[$g->client_id] }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $dt ?? '—' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold {{ $g->is_active ? $tones['emerald'] : $tones['slate'] }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $g->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $g->is_active ? __('Active') : __('Inactive') }}</span>
                            <span
                                class="rounded-full px-2.5 py-1 font-semibold {{ $tones['sky'] }}">{{ $g->customers_count }}
                                {{ __('customers') }}</span>
                            <span
                                class="rounded-full px-2.5 py-1 font-semibold {{ $tones['indigo'] }}">{{ $g->discounts_count }}
                                {{ __('discounts') }}</span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $g->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                            <button type="button" wire:click="toggleStatus({{ $g->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $g->is_active ? __('Deactivate') : __('Activate') }}</button>
                            <button type="button" wire:click="confirmDelete({{ $g->id }})"
                                aria-label="{{ __('Delete') }}"
                                class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                    class="bi bi-trash3"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $groups->firstItem(), 'to' => $groups->lastItem(), 'total' => $groups->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($groups->hasPages())
                        <div>{{ $groups->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}">{{ $size }} / {{ __('page') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    {{-- Create / edit modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            x-data="{ open: false, close() { this.open = false;
                    setTimeout(() => $wire.closeForm(), 200) } }" x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
                x-show="open" x-transition.opacity.duration.200ms></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="open"
                @scroll.passive="$el.scrollTop = 0" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                class="relative flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit group') : __('New group') }}</h2>
                        @if ($this->editing)
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __(':c customers · :d discounts', ['c' => (int) $this->editing->customers_count, 'd' => (int) $this->editing->discounts_count]) }}
                            </p>
                        @endif
                    </div>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="relative min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($isMaster)
                            <div class="sm:col-span-2">
                                <label for="client_id" class="{{ $label }}">{{ __('Client') }} <span
                                        class="text-rose-500">*</span></label>
                                <select id="client_id" wire:model.live="client_id" @disabled($editingId)
                                    class="{{ $input }}">
                                    <option value="">{{ __('Select a client…') }}</option>
                                    @foreach ($clientNames as $cid => $cname)
                                        <option value="{{ $cid }}">{{ $cname }}</option>
                                    @endforeach
                                </select>
                                @error('client_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                                placeholder="Gold" autofocus>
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

                    {{-- Automatic discount --}}
                    <div
                        class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <p class="mb-3 text-xs font-semibold text-slate-700 dark:text-slate-200"><i
                                class="bi bi-percent text-indigo-500"></i> {{ __('Automatic discount for members') }}
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="discount_type"
                                    class="{{ $label }}">{{ __('Discount type') }}</label>
                                <select id="discount_type" wire:model="discount_type" class="{{ $input }}">
                                    <option value="">{{ __('No discount') }}</option>
                                    <option value="percent">{{ __('Percent') }}</option>
                                    <option value="fixed">{{ __('Fixed amount') }}</option>
                                </select>
                                @error('discount_type')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="discount_value"
                                    class="{{ $label }}">{{ __('Value') }}</label>
                                <input id="discount_value" type="number" step="0.01" min="0"
                                    wire:model="discount_value" class="{{ $input }}" placeholder="0">
                                @error('discount_value')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="min_total_spent"
                                    class="{{ $label }}">{{ __('Auto-upgrade when total spent reaches') }}</label>
                                <input id="min_total_spent" type="number" step="0.01" min="0"
                                    wire:model="min_total_spent" class="{{ $input }}" placeholder="0">
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('Customers move into this group automatically once they spend this much. Leave empty for manual groups.') }}
                                </p>
                                @error('min_total_spent')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50/60 px-4 py-3 ring-1 ring-slate-200/70 dark:bg-white/[0.02] dark:ring-white/10">
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Default group') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __('New customers join this group. Only one default per client; it cannot be deactivated or deleted.') }}</span>
                        </span>
                        <input type="checkbox" wire:model="is_default" class="peer sr-only">
                        <span
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-amber-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600
                                     after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                    </label>

                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50/60 px-4 py-3 ring-1 ring-slate-200/70 dark:bg-white/[0.02] dark:ring-white/10">
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Active') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Inactive groups cannot be picked for new discounts.') }}</span>
                        </span>
                        <input type="checkbox" wire:model="is_active" class="peer sr-only">
                        <span
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600
                                     after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                    </label>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" @click="close()"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create group') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data="{ open: false, close() { this.open = false;
                setTimeout(() => $wire.set('confirmingDeleteId', null), 150) } }"
            x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
                x-show="open" x-transition.opacity.duration.150ms></div>
            <div x-show="open" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i
                        class="bi bi-exclamation-triangle"></i></span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this group?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Its customers will simply lose their group. This cannot be undone. To pause it instead, turn it off.') }}
                </p>
                <div class="mt-5 flex gap-2">
                    <button type="button" @click="close()"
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
