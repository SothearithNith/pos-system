@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $this->isPlatform ? __('Manage every client on the platform.') : __('Manage your company profile.') }}
        </p>

        @if ($this->isPlatform)
            <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                       text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                <i class="bi bi-plus-lg"></i> {{ __('New client') }}
            </button>
        @endif
    </div>

    {{-- Summary tiles (double as status filters) --}}
    @if ($this->isPlatform)
        @php
            $tiles = [
                [
                    'key' => '',
                    'label' => __('All clients'),
                    'value' => $stats['total'],
                    'icon' => 'bi-buildings',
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
                    'label' => __('Expiring in 30 days'),
                    'value' => $stats['expiring'],
                    'icon' => 'bi-hourglass-split',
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
    @endif

    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        @if ($this->isPlatform)
            <div
                class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search name, TIN or contact…') }}"
                        class="w-full rounded-xl border-0 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
                               focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
                               dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                </div>
                @if ($status !== '')
                    <button type="button" wire:click="$set('status', '')"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                        {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
                    </button>
                @endif
            </div>
        @endif

        <div wire:loading.delay.short wire:target="search,status,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($clients->isEmpty())
            @include('livewire.admin.setting.clients.partials.empty')
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Client') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('TIN') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Contact') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Currency') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Branches') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Expires') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($clients as $client)
                            @php
                                $logoUrl = $client->logo
                                    ? \Illuminate\Support\Facades\Storage::disk('r2')->url($client->logo)
                                    : null;
                                $exp = $client->expired_at
                                    ? \Carbon\Carbon::parse($client->expired_at)->startOfDay()
                                    : null;
                                $days = $exp ? (int) now()->startOfDay()->diffInDays($exp, false) : null;
                                $expired = $days !== null && $days < 0;
                                $soon = $days !== null && $days >= 0 && $days <= 30;
                            @endphp
                            <tr wire:key="client-{{ $client->id }}"
                                class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                    {{ $clients->firstItem() + $loop->index }}</td>

                                {{-- Client: logo opens full preview --}}
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($logoUrl)
                                            <button type="button" title="{{ __('Preview logo') }}"
                                                aria-label="{{ __('Preview logo') }}"
                                                @click="preview = { src: @js($logoUrl), name: @js($client->name_en) }"
                                                class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                                                <img src="{{ $logoUrl }}" alt="" loading="lazy"
                                                    class="h-full w-full object-cover">
                                                <span
                                                    class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100">
                                                    <i class="bi bi-arrows-fullscreen text-xs"></i>
                                                </span>
                                            </button>
                                        @else
                                            @include('livewire.admin.setting.clients.partials.avatar', [
                                                'client' => $client,
                                                'size' => 'h-11 w-11 rounded-xl text-sm',
                                            ])
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                {{ $client->name_en }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                {{ $client->name_kh ?: '—' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                                    {{ $client->tin_no ?: '—' }}</td>
                                <td class="px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                    {{ $client->contact ?: '—' }}</td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="rounded-md bg-slate-100 px-2 py-1 text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $client->base_currency }}</span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                                        <i class="bi bi-diagram-3 text-slate-400"></i> {{ $client->branches_count }}
                                    </span>
                                </td>

                                {{-- Expiry pill --}}
                                <td class="px-3 py-3.5">
                                    @if ($exp === null)
                                        <span class="text-slate-400">{{ __('No expiry') }}</span>
                                    @else
                                        <div class="leading-tight">
                                            <p
                                                class="text-sm font-medium {{ $expired ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200' }}">
                                                {{ $exp->format('d M Y') }}</p>
                                            <span
                                                class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold
                                                {{ $expired
                                                    ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300'
                                                    : ($soon
                                                        ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
                                                        : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400') }}">
                                                @if ($expired)
                                                    {{ __('Expired :n d ago', ['n' => abs($days)]) }}
                                                @elseif ($days === 0)
                                                    {{ __('Today') }}
                                                @else
                                                    {{ __(':n days left', ['n' => $days]) }}
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="px-3 py-3.5">
                                    @if ($this->isPlatform)
                                        <button type="button" wire:click="toggleStatus({{ $client->id }})"
                                            role="switch" aria-checked="{{ $client->is_active ? 'true' : 'false' }}"
                                            title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $client->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $client->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="text-xs font-semibold {{ $client->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ $client->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </button>
                                    @else
                                        @include('livewire.admin.setting.clients.partials.status-badge', [
                                            'active' => $client->is_active,
                                        ])
                                    @endif
                                </td>

                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $client->id }})"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        @if ($this->isPlatform)
                                            <button type="button" wire:click="confirmDelete({{ $client->id }})"
                                                title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile: compact rows inside the same card --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($clients as $client)
                    @php
                        $logoUrl = $client->logo
                            ? \Illuminate\Support\Facades\Storage::disk('r2')->url($client->logo)
                            : null;
                        $exp = $client->expired_at ? \Carbon\Carbon::parse($client->expired_at)->startOfDay() : null;
                        $expired = $exp && $exp->isPast() && !$exp->isToday();
                    @endphp
                    <div wire:key="client-m-{{ $client->id }}" class="space-y-3 p-4">
                        <div class="flex items-center gap-3">
                            @if ($logoUrl)
                                <button type="button" aria-label="{{ __('Preview logo') }}"
                                    @click="preview = { src: @js($logoUrl), name: @js($client->name_en) }"
                                    class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                    <img src="{{ $logoUrl }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover">
                                </button>
                            @else
                                @include('livewire.admin.setting.clients.partials.avatar', [
                                    'client' => $client,
                                    'size' => 'h-12 w-12 rounded-xl text-sm',
                                ])
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                    {{ $client->name_en }}</p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $client->name_kh ?: '—' }}</p>
                            </div>
                            @include('livewire.admin.setting.clients.partials.status-badge', [
                                'active' => $client->is_active,
                            ])
                        </div>
                        <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                            <div>
                                <dt class="text-slate-400">{{ __('TIN') }}</dt>
                                <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ $client->tin_no ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Currency') }}</dt>
                                <dd class="font-medium text-slate-700 dark:text-slate-200">
                                    {{ $client->base_currency }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Contact') }}</dt>
                                <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ $client->contact ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">{{ __('Expires') }}</dt>
                                <dd
                                    class="font-medium {{ $expired ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200' }}">
                                    {{ $exp ? $exp->format('d M Y') : __('No expiry') }}</dd>
                            </div>
                        </dl>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $client->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                            @if ($this->isPlatform)
                                <button type="button" wire:click="toggleStatus({{ $client->id }})"
                                    class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                    {{ $client->is_active ? __('Deactivate') : __('Activate') }}</button>
                                <button type="button" wire:click="confirmDelete({{ $client->id }})"
                                    aria-label="{{ __('Delete') }}"
                                    class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                        class="bi bi-trash3"></i></button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $clients->firstItem(), 'to' => $clients->lastItem(), 'total' => $clients->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($clients->hasPages())
                        <div>{{ $clients->links() }}</div>
                    @endif
                    @if ($this->isPlatform)
                        <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                            class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                            @foreach ([10, 25, 50] as $n)
                                <option value="{{ $n }}">{{ $n }} / {{ __('page') }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>
        @endif
    </div>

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

    {{-- Create / edit modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" x-data
            x-init="document.body.classList.add('overflow-hidden')" x-on:remove="document.body.classList.remove('overflow-hidden')"
            @keydown.escape.window="$wire.closeForm()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" wire:click="closeForm">
            </div>

            <form wire:submit="save" role="dialog" aria-modal="true"
                class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ $editingId ? __('Edit client') : __('New client') }}
                    </h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    {{-- Logo --}}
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
                                <label
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-slate-100 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                                    <i class="bi bi-upload"></i> {{ __('Choose image') }}
                                    <input type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp"
                                        class="sr-only">
                                </label>
                                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('JPG, PNG or WebP, up to 5 MB.') }}</p>
                                <div wire:loading wire:target="logo" class="mt-1 text-xs text-indigo-500">
                                    {{ __('Uploading…') }}</div>
                                @error('logo')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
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
                        <div>
                            <label for="tin_no" class="{{ $label }}">{{ __('TIN number') }}</label>
                            <input id="tin_no" type="text" wire:model="tin_no" class="{{ $input }}">
                            @error('tin_no')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="contact" class="{{ $label }}">{{ __('Contact') }}</label>
                            <input id="contact" type="text" wire:model="contact" class="{{ $input }}">
                            @error('contact')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
                        <textarea id="address" rows="2" wire:model="address" class="{{ $input }}"></textarea>
                        @error('address')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Payment methods (saved in payment_methods, same list as Settings > Payment methods) --}}
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="{{ $label }} !mb-0">{{ __('Payment methods') }}</span>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('What this client accepts at the till. The starred method is pre-selected at checkout.') }}
                                </p>
                            </div>
                            <button type="button" wire:click="addMethod"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                                <i class="bi bi-plus-lg"></i> {{ __('Add method') }}
                            </button>
                        </div>

                        @if ($this->sharedMethods)
                            <p
                                class="rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-200">
                                <i class="bi bi-collection"></i>
                                {{ __('Shared methods from Settings are already available to this client. Add your own only for extras.') }}
                            </p>
                        @endif

                        <div class="space-y-2">
                            @foreach ($methods as $i => $method)
                                <div wire:key="method-{{ $i }}-{{ $method['id'] ?? 'new' }}"
                                    class="flex flex-wrap items-center gap-2 rounded-2xl bg-slate-50/70 p-2.5 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10 sm:flex-nowrap">
                                    <button type="button" wire:click="setDefaultMethod({{ $i }})"
                                        title="{{ __('Make default') }}" aria-label="{{ __('Make default') }}"
                                        aria-pressed="{{ !empty($method['is_default']) ? 'true' : 'false' }}"
                                        class="rounded-lg p-2 text-lg transition {{ !empty($method['is_default']) ? 'text-amber-500' : 'text-slate-300 hover:text-amber-500 dark:text-slate-600' }}">
                                        <i
                                            class="bi {{ !empty($method['is_default']) ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    </button>
                                    <input type="text" wire:model="methods.{{ $i }}.name_en"
                                        placeholder="{{ __('e.g. Cash, ABA, Wing') }}"
                                        aria-label="{{ __('Payment method name') }}" maxlength="255"
                                        class="{{ $input }} min-w-0 flex-1 basis-40">
                                    <select wire:model.live="methods.{{ $i }}.type"
                                        aria-label="{{ __('Type') }}" class="{{ $input }} !w-auto">
                                        @foreach (\App\Livewire\Admin\Setting\PaymentMethod\PayMethodList::TYPES as $t)
                                            <option value="{{ $t }}">{{ __(ucfirst($t)) }}</option>
                                        @endforeach
                                    </select>
                                    <label
                                        class="flex shrink-0 cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"
                                        title="{{ __('Counts in the cash drawer when a shift is closed.') }}">
                                        <input type="checkbox" wire:model="methods.{{ $i }}.is_cash"
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        {{ __('Cash') }}
                                    </label>
                                    @if (isset($method['is_active']) && !$method['is_active'])
                                        <span
                                            class="rounded-md bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-500 dark:bg-white/10">{{ __('Inactive') }}</span>
                                    @endif
                                    <button type="button" wire:click="removeMethod({{ $i }})"
                                        aria-label="{{ __('Remove payment method') }}"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                @error("methods.$i.name_en")
                                    <p class="-mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            @endforeach
                        </div>

                        @if (!$methods && !$this->sharedMethods)
                            <p
                                class="rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                                {{ __('No payment methods yet. Add one so sales can be completed.') }}</p>
                        @endif
                        @error('methods')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Platform-only fields --}}
                    @if ($this->isPlatform)
                        <div
                            class="space-y-4 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                {{ __('Platform settings') }}</p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="base_currency"
                                        class="{{ $label }}">{{ __('Base currency') }} <span
                                            class="text-rose-500">*</span></label>
                                    <select id="base_currency" wire:model="base_currency"
                                        class="{{ $input }}">
                                        <option value="USD">USD</option>
                                        <option value="KHR">KHR</option>
                                    </select>
                                    @error('base_currency')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="expired_at"
                                        class="{{ $label }}">{{ __('Expires on') }}</label>
                                    <input id="expired_at" type="date" wire:model="expired_at"
                                        class="{{ $input }}">
                                    @error('expired_at')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" wire:model="is_active"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span
                                    class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Client is active') }}</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,logo"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create client') }}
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this client?') }}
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
        <i class="bi bi-check-circle-fill text-emerald-400 dark:text-emerald-600"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
