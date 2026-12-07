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
    $avatarTones = ['indigo', 'emerald', 'amber', 'sky', 'violet', 'rose'];
    $avatar = fn($c) => $tones[$avatarTones[$c->id % count($avatarTones)]];
    $initial = fn($c) => mb_strtoupper(mb_substr($c->name_en ?: ($c->name_kh ?: '?'), 0, 1));
    $money = fn($v) => number_format((float) $v, 2);
    $discount = fn($c) => $c->discount_value === null || (float) $c->discount_value <= 0
        ? null
        : ($c->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $c->discount_value, 2), '0'), '.') . '%'
            : $money($c->discount_value));
    $ago = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->diffForHumans() : '—';
    $statusPill = fn($on) => $on
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';

    $tiles = [
        [
            'key' => '',
            'label' => __('All customers'),
            'value' => $stats['total'],
            'icon' => 'bi-people',
            'tone' => 'indigo',
        ],
        [
            'key' => '1',
            'label' => __('Active'),
            'value' => $stats['active'],
            'icon' => 'bi-person-check',
            'tone' => 'emerald',
        ],
        [
            'key' => '0',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-person-dash',
            'tone' => 'slate',
        ],
        [
            'key' => null,
            'label' => __('Total spent'),
            'value' => $money($stats['spent']),
            'icon' => 'bi-cash-coin',
            'tone' => 'amber',
        ],
    ];
    $sorts = [
        'newest' => __('Newest'),
        'oldest' => __('Oldest'),
        'name' => __('Name A–Z'),
        'spent' => __('Top spenders'),
        'orders' => __('Most orders'),
        'recent' => __('Recent purchase'),
    ];
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Your customers, their groups, discounts and purchase history.') }}</p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New customer') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            @php $selected = $tile['key'] !== null && $status === $tile['key']; @endphp
            <button type="button"
                @if ($tile['key'] !== null) wire:click="$set('status', '{{ $tile['key'] }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $selected ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}
                       {{ $tile['key'] === null ? 'cursor-default' : 'hover:shadow-md hover:shadow-slate-900/5' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}"><i
                        class="bi {{ $tile['icon'] }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block truncate text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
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
                    placeholder="{{ __('Search name, phone, code or email…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($isMaster)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-48">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($clientNames as $cid => $cname)
                        <option value="{{ $cid }}">{{ $cname }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="groupFilter" aria-label="{{ __('Filter by group') }}"
                class="{{ $input }} lg:w-48">
                <option value="">{{ __('All groups') }}</option>
                @foreach ($this->filterGroups as $g)
                    <option value="{{ $g->id }}">
                        {{ $g->name_en }}@if ($isMaster && $clientFilter === '' && isset($clientNames[$g->client_id]))
                            · {{ $clientNames[$g->client_id] }}
                        @endif
                    </option>
                @endforeach
            </select>

            <select wire:model.live="sort" aria-label="{{ __('Sort by') }}" class="{{ $input }} lg:w-44">
                @foreach ($sorts as $key => $text)
                    <option value="{{ $key }}">{{ $text }}</option>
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
            wire:target="search,status,groupFilter,clientFilter,sort,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($customers->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-people"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No customers found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $customers->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Customer') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Contact') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Group') }}</th>
                            <th class="px-3 py-3 text-right font-semibold">{{ __('Spent') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Last purchase') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($customers as $c)
                            @php
                                $n++;
                                $d = $discount($c);
                            @endphp
                            <tr wire:key="cu-{{ $c->id }}"
                                class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                    {{ $n }}</td>
                                <td class="px-3 py-3.5">
                                    <button type="button" wire:click="edit({{ $c->id }})"
                                        class="flex items-center gap-3 text-left">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-base font-bold {{ $avatar($c) }}">{{ $initial($c) }}</span>
                                        <span class="min-w-0">
                                            <span
                                                class="block truncate font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $c->name_en }}</span>
                                            <span
                                                class="block truncate text-xs text-slate-500 dark:text-slate-400"><span
                                                    class="font-mono">{{ $c->code }}</span>
                                                @if ($c->name_kh)
                                                    · {{ $c->name_kh }}
                                                @endif
                                                @if ($isMaster && isset($clientNames[$c->client_id]))
                                                    · <i class="bi bi-building"></i> {{ $clientNames[$c->client_id] }}
                                                @endif
                                            </span>
                                        </span>
                                    </button>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                        {{ $c->phone ?: '—' }}</p>
                                    <p class="max-w-[12rem] truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $c->email ?: '' }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($c->group)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold {{ $tones['violet'] }}"><i
                                                class="bi bi-award"></i> {{ $c->group->name_en }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                    @if ($d)
                                        <span
                                            class="ml-1 inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-semibold {{ $tones['amber'] }}"><i
                                                class="bi bi-percent"></i> −{{ $d }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-right">
                                    <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ $money($c->total_spent) }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ trans_choice('{1} :count order|[0,*] :count orders', (int) $c->total_orders) }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $ago($c->last_purchase_at) }}</td>
                                <td class="px-3 py-3.5">
                                    <button type="button" wire:click="toggleStatus({{ $c->id }})"
                                        role="switch" aria-checked="{{ $c->is_active ? 'true' : 'false' }}"
                                        title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                        <span
                                            class="relative h-6 w-11 shrink-0 rounded-full transition {{ $c->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                            <span
                                                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $c->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                        </span>
                                        <span
                                            class="text-xs font-semibold {{ $c->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $c->is_active ? __('Active') : __('Inactive') }}</span>
                                    </button>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $c->id }})"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                class="bi bi-pencil-square"></i></button>
                                        <button type="button" wire:click="confirmDelete({{ $c->id }})"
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
                @foreach ($customers as $c)
                    @php $d = $discount($c); @endphp
                    <div wire:key="cu-m-{{ $c->id }}" class="space-y-3 p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-lg font-bold {{ $avatar($c) }}">{{ $initial($c) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $c->name_en }}
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400"><span
                                        class="font-mono">{{ $c->code }}</span> · {{ $c->phone ?: '—' }}
                                    @if ($isMaster && isset($clientNames[$c->client_id]))
                                        · {{ $clientNames[$c->client_id] }}
                                    @endif
                                </p>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($c->is_active) }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $c->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $c->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>
                        <dl class="grid grid-cols-3 gap-x-3 text-xs">
                            <div>
                                <dt class="text-slate-400">{{ __('Group') }}</dt>
                                <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ $c->group?->name_en ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Spent') }}</dt>
                                <dd class="font-medium tabular-nums text-slate-700 dark:text-slate-200">
                                    {{ $money($c->total_spent) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Discount') }}</dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-200">{{ $d ? '−' . $d : '—' }}
                                </dd>
                            </div>
                        </dl>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $c->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                            <button type="button" wire:click="toggleStatus({{ $c->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $c->is_active ? __('Deactivate') : __('Activate') }}</button>
                            <button type="button" wire:click="confirmDelete({{ $c->id }})"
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
                    {{ __('Showing :from–:to of :total', ['from' => $customers->firstItem(), 'to' => $customers->lastItem(), 'total' => $customers->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($customers->hasPages())
                        <div>{{ $customers->links() }}</div>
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
            x-data="{
                open: false,
                close() {
                    this.open = false;
                    setTimeout(() => $wire.closeForm(), 200)
                }
            }" x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
                x-show="open" x-transition.opacity.duration.200ms></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="open"
                @scroll.passive="$el.scrollTop = 0" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <div class="flex items-center gap-3">
                        @if ($this->editing)
                            <span
                                class="flex h-10 w-10 items-center justify-center rounded-full text-base font-bold {{ $avatar($this->editing) }}">{{ $initial($this->editing) }}</span>
                        @endif
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $editingId ? __('Edit customer') : __('New customer') }}</h2>
                            @if ($this->editing)
                                <p class="text-xs text-slate-500 dark:text-slate-400"><span
                                        class="font-mono">{{ $this->editing->code }}</span></p>
                            @endif
                        </div>
                    </div>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="relative min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                    {{-- Purchase summary (read-only, only when editing) --}}
                    @if ($this->editing)
                        @php $e = $this->editing; @endphp
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ([[__('Total spent'), $money($e->total_spent), 'bi-cash-coin', 'amber'], [__('Orders'), (int) $e->total_orders, 'bi-receipt', 'indigo'], [__('Discounts given'), $money($e->total_discount), 'bi-percent', 'violet'], [__('Last purchase'), $ago($e->last_purchase_at), 'bi-clock-history', 'slate']] as [$k, $val, $ic, $tn])
                                <div
                                    class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg text-sm {{ $tones[$tn] }}"><i
                                            class="bi {{ $ic }}"></i></span>
                                    <p
                                        class="mt-2 truncate text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $val }}</p>
                                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $k }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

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
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The customer and its group belong to this client.') }}</p>
                                @error('client_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name') }} <span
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
                        <div>
                            <label for="phone" class="{{ $label }}">{{ __('Phone') }}</label>
                            <input id="phone" type="tel" wire:model="phone" class="{{ $input }}"
                                placeholder="012 345 678">
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">{{ __('Email') }}</label>
                            <input id="email" type="email" wire:model="email" class="{{ $input }}">
                            @error('email')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
                            <input id="address" type="text" wire:model="address" class="{{ $input }}">
                            @error('address')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="birthday" class="{{ $label }}">{{ __('Birthday') }}</label>
                            <input id="birthday" type="date" wire:model="birthday"
                                max="{{ now()->toDateString() }}" class="{{ $input }}">
                            @error('birthday')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="customer_group_id"
                                class="{{ $label }}">{{ __('Customer group') }}</label>
                            <select id="customer_group_id" wire:model="customer_group_id"
                                class="{{ $input }}">
                                <option value="">{{ __('Default group') }}</option>
                                @foreach ($this->groups as $g)
                                    <option value="{{ $g->id }}">
                                        {{ $g->name_en }}{{ $g->is_default ? ' · ' . __('default') : '' }}{{ $g->is_active ? '' : ' (' . __('inactive') . ')' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_group_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Personal discount --}}
                    <div
                        class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100"><i
                                class="bi bi-percent text-amber-500"></i> {{ __('Personal discount') }}</p>
                        <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Optional. Applied to this customer at checkout.') }}</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="discount_type" class="{{ $label }}">{{ __('Type') }}</label>
                                <select id="discount_type" wire:model="discount_type" class="{{ $input }}">
                                    <option value="">{{ __('No discount') }}</option>
                                    <option value="percent">{{ __('Percent (%)') }}</option>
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
                        </div>
                    </div>

                    <div>
                        <label for="note" class="{{ $label }}">{{ __('Note') }}</label>
                        <textarea id="note" rows="2" wire:model="note" class="{{ $input }}"></textarea>
                        @error('note')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50/60 px-4 py-3 ring-1 ring-slate-200/70 dark:bg-white/[0.02] dark:ring-white/10">
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Active') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Inactive customers are hidden from the POS quick search.') }}</span>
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
                        {{ $editingId ? __('Save changes') : __('Create customer') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data="{
            open: false,
            close() {
                this.open = false;
                setTimeout(() => $wire.set('confirmingDeleteId', null), 150)
            }
        }"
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this customer?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Customers with sales history cannot be deleted. Deactivate them instead.') }}</p>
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
