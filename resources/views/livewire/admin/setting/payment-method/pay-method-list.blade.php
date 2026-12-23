@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;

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
    // payment type => label, icon, tone
    $types = [
        'cash' => [__('Cash'), 'bi-cash-stack', 'emerald'],
        'bank' => [__('Bank'), 'bi-bank', 'sky'],
        'qr' => [__('QR'), 'bi-qr-code', 'violet'],
        'card' => [__('Card'), 'bi-credit-card', 'indigo'],
        'wallet' => [__('Wallet'), 'bi-wallet2', 'amber'],
        'credit' => [__('Credit'), 'bi-receipt', 'rose'],
        'other' => [__('Other'), 'bi-three-dots', 'slate'],
    ];
    $typeOf = fn($t) => $types[$t] ?? $types['other'];

    $tiles = [
        [
            'key' => '',
            'label' => __('All methods'),
            'value' => $stats['total'],
            'icon' => 'bi-credit-card-2-front',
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
            'label' => __('Cash methods'),
            'value' => $stats['cash'],
            'icon' => 'bi-cash-stack',
            'tone' => 'amber',
        ],
    ];

    $statusPill = fn($on) => $on
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage how customers pay. Shared methods are available to every client.') : __('Manage your own payment methods. Shared methods are read-only.') }}
        </p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New payment method') }}
        </button>
    </div>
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
                    placeholder="{{ __('Search by code or name…') }}" class="{{ $input }} pl-10">
            </div>

            <select wire:model.live="typeFilter" aria-label="{{ __('Filter by type') }}"
                class="{{ $input }} lg:w-44">
                <option value="">{{ __('All types') }}</option>
                @foreach ($types as $key => [$tLabel])
                    <option value="{{ $key }}">{{ $tLabel }}</option>
                @endforeach
            </select>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by owner') }}"
                    class="{{ $input }} lg:w-52">
                    <option value="">{{ __('All owners') }}</option>
                    <option value="default">{{ __('Shared (every client)') }}</option>
                    <optgroup label="{{ __('Clients') }}">
                        @foreach ($this->filterClients as $c)
                            <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                        @endforeach
                    </optgroup>
                </select>
            @endif

            @if ($status !== '')
                <button type="button" wire:click="$set('status', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short
            wire:target="search,status,typeFilter,clientFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($methods->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-credit-card-2-front"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">
                    {{ __('No payment methods found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $methods->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Method') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Type') }}</th>
                            @if ($isPlatform)
                                <th class="px-3 py-3 font-semibold">{{ __('Owner') }}</th>
                            @endif
                            <th class="px-3 py-3 font-semibold">{{ __('Order') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($methods as $m)
                            @php
                                $n++;
                                $can = $manageable[$m->id];
                                [$tLabel, $tIcon, $tTone] = $typeOf($m->type);
                                $logo = $logoUrl($m->client?->logo);
                            @endphp
                            <tr wire:key="pm-{{ $m->id }}"
                                class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                    {{ $n }}</td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tTone] }}"><i
                                                class="bi {{ $tIcon }}"></i></span>
                                        <div class="min-w-0">
                                            <p
                                                class="flex items-center gap-2 truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $m->name_en }}
                                                @if ($m->is_default)
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-600 dark:bg-amber-500/15 dark:text-amber-300"><i
                                                            class="bi bi-star-fill"></i> {{ __('Default') }}</span>
                                                @endif
                                            </p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                <span class="font-mono">{{ $m->code }}</span>
                                                @if ($m->name_kh)
                                                    · {{ $m->name_kh }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold {{ $tones[$tTone] }}">{{ $tLabel }}</span>
                                    @if ($m->is_cash)
                                        <span
                                            class="ml-1 text-[11px] font-medium text-slate-400">{{ __('Cash drawer') }}</span>
                                    @endif
                                </td>
                                @if ($isPlatform)
                                    <td class="px-3 py-3.5">
                                        @if ($m->client)
                                            <span
                                                class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                                                @if ($logo)
                                                    <button type="button" aria-label="{{ __('Preview logo') }}"
                                                        @click="preview = { src: @js($logo), name: @js($m->client->name_en) }"
                                                        class="h-6 w-6 shrink-0 overflow-hidden rounded-md ring-1 ring-slate-200 hover:ring-indigo-500 dark:ring-white/10"><img
                                                            src="{{ $logo }}" alt="" loading="lazy"
                                                            class="h-full w-full object-cover"></button>
                                                @else
                                                    <span
                                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-gradient-to-br from-indigo-500 to-violet-600 text-[10px] font-bold text-white">{{ mb_strtoupper(mb_substr($m->client->name_en, 0, 1)) }}</span>
                                                @endif
                                                <span class="truncate">{{ $m->client->name_en }}</span>
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold {{ $tones['indigo'] }}"><i
                                                    class="bi bi-collection"></i> {{ __('Shared') }}</span>
                                        @endif
                                    </td>
                                @endif
                                <td
                                    class="px-3 py-3.5 text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">
                                    {{ $m->sort_order }}</td>
                                <td class="px-3 py-3.5">
                                    @if ($can)
                                        <button type="button" wire:click="toggleStatus({{ $m->id }})"
                                            role="switch" aria-checked="{{ $m->is_active ? 'true' : 'false' }}"
                                            title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $m->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $m->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="text-xs font-semibold {{ $m->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $m->is_active ? __('Active') : __('Inactive') }}</span>
                                        </button>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($m->is_active) }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $m->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $m->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        @if ($can && !$m->is_default)
                                            <button type="button" wire:click="makeDefault({{ $m->id }})"
                                                title="{{ __('Make default') }}"
                                                aria-label="{{ __('Make default') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/10 dark:hover:text-amber-300"><i
                                                    class="bi bi-star"></i></button>
                                        @endif
                                        <button type="button" wire:click="edit({{ $m->id }})"
                                            title="{{ $can ? __('Edit') : __('View') }}"
                                            aria-label="{{ $can ? __('Edit') : __('View') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                class="bi {{ $can ? 'bi-pencil-square' : 'bi-eye' }}"></i></button>
                                        @if ($can)
                                            <button type="button" wire:click="confirmDelete({{ $m->id }})"
                                                title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                    class="bi bi-trash3"></i></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($methods as $m)
                    @php
                        $can = $manageable[$m->id];
                        [$tLabel, $tIcon, $tTone] = $typeOf($m->type);
                    @endphp
                    <div wire:key="pm-m-{{ $m->id }}" class="space-y-3 p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tTone] }}"><i
                                    class="bi {{ $tIcon }}"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $m->name_en }}
                                    @if ($m->is_default)
                                        <i class="bi bi-star-fill text-amber-500"></i>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400"><span
                                        class="font-mono">{{ $m->code }}</span>
                                    @if ($m->name_kh)
                                        · {{ $m->name_kh }}
                                    @endif
                                </p>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusPill($m->is_active) }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $m->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $m->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>
                        <dl class="grid grid-cols-3 gap-x-3 text-xs">
                            <div>
                                <dt class="text-slate-400">{{ __('Type') }}</dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-200">{{ $tLabel }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Owner') }}</dt>
                                <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ $m->client?->name_en ?? __('Shared') }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Order') }}</dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-200">{{ $m->sort_order }}</dd>
                            </div>
                        </dl>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $m->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $can ? __('Edit') : __('View') }}</button>
                            @if ($can)
                                <button type="button" wire:click="toggleStatus({{ $m->id }})"
                                    class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $m->is_active ? __('Deactivate') : __('Activate') }}</button>
                                <button type="button" wire:click="confirmDelete({{ $m->id }})"
                                    aria-label="{{ __('Delete') }}"
                                    class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                        class="bi bi-trash3"></i></button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$methods" />
            </div>
        @endif
    </div>

    {{-- Create / edit / view modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            x-data="{ open: false, close() { this.open = false;
                    setTimeout(() => $wire.closeForm(), 200) } }" x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
                x-show="open" x-transition.opacity.duration.200ms></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="open"
                x-transition:enter="transition ease-out duration-200"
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
                            {{ $readonly ? __('View payment method') : ($editingId ? __('Edit payment method') : __('New payment method')) }}
                        </h2>
                        @if ($readonly)
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"><i class="bi bi-lock"></i>
                                {{ __('Shared payment methods cannot be changed.') }}</p>
                        @endif
                    </div>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    {{-- Owner (platform users only) --}}
                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">{{ __('Belongs to') }}</label>
                            @if ($editingId)
                                <div
                                    class="{{ $input }} flex items-center gap-2 !bg-slate-100 text-slate-600 dark:!bg-white/5 dark:text-slate-300">
                                    <i class="bi bi-lock text-slate-400"></i>
                                    {{ $client_id !== '' ? $this->editingClientName : __('Shared (every client)') }}
                                </div>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The owner of a payment method cannot be changed.') }}</p>
                            @else
                                <select id="client_id" wire:model="client_id" class="{{ $input }}">
                                    <option value="">{{ __('No client — shared by every client') }}</option>
                                    @foreach ($this->clientOptions as $c)
                                        <option value="{{ $c->id }}">
                                            {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Type picker --}}
                    <div>
                        <span class="{{ $label }}">{{ __('Type') }} <span
                                class="text-rose-500">*</span></span>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            @foreach ($types as $key => [$tLabel, $tIcon, $tTone])
                                <label wire:key="type-{{ $key }}"
                                    class="flex flex-col items-center gap-1.5 rounded-xl bg-slate-50 px-1 py-2.5 text-[11px] font-semibold text-slate-500 ring-1 ring-slate-200 transition
                                           has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500
                                           dark:bg-slate-800/60 dark:text-slate-400 dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/15 dark:has-[:checked]:text-indigo-200
                                           {{ $readonly ? 'opacity-70' : 'cursor-pointer hover:ring-indigo-300' }}">
                                    <input type="radio" wire:model.live="type" value="{{ $key }}"
                                        class="sr-only" @disabled($readonly)>
                                    <i class="bi {{ $tIcon }} text-lg"></i>
                                    {{ $tLabel }}
                                </label>
                            @endforeach
                        </div>
                        @error('type')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="code" class="{{ $label }}">{{ __('Code') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="code" type="text" wire:model="code" maxlength="30"
                                placeholder="CASH, ABA, KHQR…" class="{{ $input }} font-mono uppercase"
                                @disabled($readonly) @if (!$readonly) autofocus @endif>
                            @error('code')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="sort_order" class="{{ $label }}">{{ __('Display order') }}</label>
                            <input id="sort_order" type="number" min="0" wire:model="sort_order"
                                class="{{ $input }}" @disabled($readonly)>
                            @error('sort_order')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                                @disabled($readonly)>
                            @error('name_en')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                            <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}"
                                @disabled($readonly)>
                            @error('name_kh')
                                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Switches --}}
                    <div
                        class="divide-y divide-slate-100 overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:divide-white/5 dark:ring-white/10">
                        @foreach ([['is_active', __('Active'), __('Cashiers can pick this method at checkout.')], ['is_default', __('Default method'), __('Pre-selected at checkout. Only one default per owner.')], ['is_cash', __('Counts as cash'), __('Included in the cash drawer total when a shift is closed.')]] as [$field, $title, $hint])
                            <label
                                class="flex items-center gap-3 bg-slate-50/60 px-4 py-3 dark:bg-white/[0.02] {{ $readonly ? 'opacity-70' : 'cursor-pointer' }}">
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ $title }}</span>
                                    <span
                                        class="block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span>
                                </span>
                                <input type="checkbox" wire:model="{{ $field }}" class="peer sr-only"
                                    @disabled($readonly)>
                                <span
                                    class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600
                                             after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:left-[1.375rem]"></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" @click="close()"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ $readonly ? __('Close') : __('Cancel') }}</button>
                    @unless ($readonly)
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                            {{ $editingId ? __('Save changes') : __('Create method') }}
                        </button>
                    @endunless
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">
                    {{ __('Delete this payment method?') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Methods already used in sales cannot be deleted. Deactivate them instead.') }}</p>
                <div class="mt-5 flex gap-2">
                    <button type="button" @click="close()"
                        class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Logo preview (lightbox) --}}
    <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
        @click="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true">
        <figure class="relative max-w-3xl" @click.stop>
            <img :src="preview?.src" :alt="preview?.name"
                class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl ring-1 ring-white/20">
            <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
            <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white"><i
                    class="bi bi-x-lg"></i></button>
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
