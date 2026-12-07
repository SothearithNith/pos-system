@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $me = auth()->id();

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    ];
    $tiles = [
        [
            'key' => '',
            'label' => __('All users'),
            'value' => $stats['total'],
            'icon' => 'bi-people',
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
            'label' => __('Master users'),
            'value' => $stats['masters'],
            'icon' => 'bi-shield-check',
            'tone' => 'amber',
        ],
    ];
    $initial = fn($u) => mb_strtoupper(mb_substr($u->name_en ?: $u->username, 0, 1));
    $avatar = fn($u, $size) => ($u->client_id === null
        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
        : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white') .
        ' ' .
        $size;
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage Master users and the users of every client.') : __('Manage the users of your company.') }}
        </p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-person-plus"></i> {{ __('New user') }}
        </button>
    </div>

    {{-- Summary tiles (double as status filters) --}}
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

    {{-- Table card: search lives in the same card as the list --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search name or username…') }}" class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
                    class="{{ $input }} lg:w-52">
                    <option value="">{{ __('All users') }}</option>
                    <option value="master">{{ __('Master users only') }}</option>
                    <optgroup label="{{ __('Clients') }}">
                        @foreach ($this->filterClients as $c)
                            <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                        @endforeach
                    </optgroup>
                </select>
            @endif

            <select wire:model.live="roleFilter" aria-label="{{ __('Filter by role') }}"
                class="{{ $input }} lg:w-44">
                <option value="">{{ __('All roles') }}</option>
                @foreach ($this->filterRoles as $r)
                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                @endforeach
            </select>

            @if ($isPlatform)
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
            wire:target="search,status,clientFilter,roleFilter,view,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($users->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-people"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No users found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $users->firstItem() - 1; @endphp

            @if ($mode === 'client')
                {{-- By client: client heading (Master users first), users indented underneath --}}
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($groups as $gk => $items)
                        @php
                            $isMasterGroup = $gk === 'master';
                            $client = $isMasterGroup ? null : $items->first()->client;
                            $clientLogo = $logoUrl($client?->logo);
                        @endphp
                        <section wire:key="ug-{{ $gk }}" class="px-4 py-4 sm:px-5">
                            <div class="flex w-full cursor-pointer select-none items-center gap-3" role="button"
                                tabindex="0"
                                @click="closed['{{ $gk }}'] = ! closed['{{ $gk }}']"
                                @keydown.enter.prevent="closed['{{ $gk }}'] = ! closed['{{ $gk }}']">
                                <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform duration-200"
                                    :class="closed['{{ $gk }}'] ? '-rotate-90' : ''"></i>
                                @if ($isMasterGroup)
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-lg text-white dark:bg-white dark:text-slate-900"><i
                                            class="bi bi-shield-check"></i></span>
                                @elseif ($clientLogo)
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
                                        {{ $isMasterGroup ? __('Master users') : $client?->name_en ?? __('Unknown client') }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $isMasterGroup ? __('Platform staff, not under any client') : ($client?->name_kh ?: '') }}
                                    </p>
                                </div>
                                @if ($client && !$client->is_active)
                                    <span
                                        class="hidden rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300 sm:inline">{{ __('Client inactive') }}</span>
                                @endif
                                <span
                                    class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    {{ trans_choice('{1} :count user|[2,*] :count users', $items->count()) }}
                                </span>
                            </div>

                            <ul x-show="! closed['{{ $gk }}']"
                                class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5">
                                @foreach ($items as $user)
                                    @php
                                        $role = $user->roles->first();
                                        $isMe = $user->id === $me;
                                    @endphp
                                    <li wire:key="ub-{{ $user->id }}"
                                        class="relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
                                        <span
                                            class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

                                        <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
                                            <div class="min-w-0">
                                                <p
                                                    class="flex items-center gap-2 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    <span class="truncate">{{ $user->name_en }}</span>
                                                    @if ($isMe)
                                                        <span
                                                            class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('You') }}</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ '@' . $user->username }}@if ($user->name_kh)
                                                        · {{ $user->name_kh }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        @if ($role)
                                            <span
                                                class="rounded-md px-2 py-1 text-xs font-semibold {{ $role->is_platform ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300' : 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200' }}">{{ $role->name }}</span>
                                        @else
                                            <span class="text-xs text-slate-400">{{ __('No role') }}</span>
                                        @endif

                                        @if ($user->client_id)
                                            <span
                                                class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300"
                                                title="{{ __('Default location · assigned locations') }}">
                                                <i class="bi bi-geo-alt text-slate-400"></i>
                                                {{ $user->defaultLocation?->name_en ?? __('No default') }}
                                                @if ($user->locations_count > 0)
                                                    <span
                                                        class="rounded-full bg-slate-100 px-1.5 text-[11px] font-semibold dark:bg-white/10">{{ $user->locations_count }}</span>
                                                @endif
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-1 text-xs {{ $user->pos_pin ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}"
                                                title="{{ $user->pos_pin ? __('POS PIN set') : __('No POS PIN') }}">
                                                <i class="bi {{ $user->pos_pin ? 'bi-key-fill' : 'bi-key' }}"></i>
                                            </span>
                                        @endif

                                        <button type="button" wire:click="toggleStatus({{ $user->id }})"
                                            role="switch" aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                            title="{{ $isMe ? __('You cannot deactivate your own account.') : __('Toggle status') }}"
                                            class="flex items-center gap-2 {{ $isMe ? 'opacity-60' : '' }}">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $user->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="hidden w-14 text-xs font-semibold sm:inline {{ $user->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $user->is_active ? __('Active') : __('Inactive') }}</span>
                                        </button>

                                        <div class="flex gap-1">
                                            <button type="button" wire:click="edit({{ $user->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            @unless ($isMe)
                                                <button type="button" wire:click="confirmDelete({{ $user->id }})"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                        class="bi bi-trash3"></i></button>
                                            @endunless
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @else
                {{-- List: users only --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                                <th class="px-3 py-3 font-semibold">{{ __('User') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Username') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Role') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Default location') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('POS PIN') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($users as $user)
                                @php
                                    $n++;
                                    $role = $user->roles->first();
                                    $isMe = $user->id === $me;
                                @endphp
                                <tr wire:key="user-{{ $user->id }}"
                                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
                                            <div class="min-w-0">
                                                <p
                                                    class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white">
                                                    <span class="truncate">{{ $user->name_en }}</span>
                                                    @if ($isMe)
                                                        <span
                                                            class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('You') }}</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $user->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                                        {{ $user->username }}</td>
                                    <td class="px-3 py-3.5">
                                        @if ($role)
                                            <span
                                                class="rounded-md px-2 py-1 text-xs font-semibold {{ $role->is_platform ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300' : 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200' }}">{{ $role->name }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-slate-600 dark:text-slate-300">
                                        @if ($user->client_id)
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="bi bi-geo-alt text-slate-400"></i>
                                                {{ $user->defaultLocation?->name_en ?? '—' }}
                                                @if ($user->locations_count > 0)
                                                    <span
                                                        class="rounded-full bg-slate-100 px-1.5 text-[11px] font-semibold dark:bg-white/10"
                                                        title="{{ __('Assigned locations') }}">{{ $user->locations_count }}</span>
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($user->client_id)
                                            <span
                                                class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $user->pos_pin ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                                <i class="bi {{ $user->pos_pin ? 'bi-key-fill' : 'bi-key' }}"></i>
                                                {{ $user->pos_pin ? __('Set') : __('None') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <button type="button" wire:click="toggleStatus({{ $user->id }})"
                                            role="switch" aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                            title="{{ $isMe ? __('You cannot deactivate your own account.') : __('Toggle status') }}"
                                            class="flex items-center gap-2.5 {{ $isMe ? 'opacity-60' : '' }}">
                                            <span
                                                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                <span
                                                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $user->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span
                                                class="text-xs font-semibold {{ $user->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $user->is_active ? __('Active') : __('Inactive') }}</span>
                                        </button>
                                    </td>
                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" wire:click="edit({{ $user->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi bi-pencil-square"></i></button>
                                            @unless ($isMe)
                                                <button type="button" wire:click="confirmDelete({{ $user->id }})"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                        class="bi bi-trash3"></i></button>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile --}}
                <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                    @foreach ($users as $user)
                        @php
                            $role = $user->roles->first();
                            $isMe = $user->id === $me;
                        @endphp
                        <div wire:key="user-m-{{ $user->id }}" class="space-y-3 p-4">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                        {{ $user->name_en }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $user->name_kh ?: '—' }}</p>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    <span
                                        class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $user->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </div>
                            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                <div>
                                    <dt class="text-slate-400">{{ __('Username') }}</dt>
                                    <dd class="truncate font-mono font-semibold text-slate-700 dark:text-slate-200">
                                        {{ $user->username }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ __('Role') }}</dt>
                                    <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                        {{ $role?->name ?? '—' }}</dd>
                                </div>
                                @if ($user->client_id)
                                    <div>
                                        <dt class="text-slate-400">{{ __('Default location') }}</dt>
                                        <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                            {{ $user->defaultLocation?->name_en ?? '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-400">{{ __('POS PIN') }}</dt>
                                        <dd class="font-medium text-slate-700 dark:text-slate-200">
                                            {{ $user->pos_pin ? __('Set') : __('None') }}</dd>
                                    </div>
                                @endif
                            </dl>
                            <div class="flex gap-2">
                                <button type="button" wire:click="edit({{ $user->id }})"
                                    class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                                @unless ($isMe)
                                    <button type="button" wire:click="toggleStatus({{ $user->id }})"
                                        class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $user->is_active ? __('Deactivate') : __('Activate') }}</button>
                                    <button type="button" wire:click="confirmDelete({{ $user->id }})"
                                        aria-label="{{ __('Delete') }}"
                                        class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                            class="bi bi-trash3"></i></button>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Footer --}}
            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 dark:border-white/10 sm:flex-row">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Showing :from–:to of :total', ['from' => $users->firstItem(), 'to' => $users->lastItem(), 'total' => $users->total()]) }}
                </p>
                <div class="flex items-center gap-3">
                    @if ($users->hasPages())
                        <div>{{ $users->links() }}</div>
                    @endif
                    <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                        class="rounded-lg border-0 bg-slate-50 py-1.5 pl-3 pr-8 text-xs font-medium text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}">{{ $size }} / {{ __('page') }}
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
                        {{ $editingId ? __('Edit user') : __('New user') }}</h2>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    @if ($isPlatform)
                        <div>
                            <label for="client_id" class="{{ $label }}">{{ __('Belongs to') }}</label>
                            <select id="client_id" wire:model.live="client_id" class="{{ $input }}">
                                <option value="">{{ __('Master user (platform, no client)') }}</option>
                                @foreach ($this->clientOptions as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
                                @endforeach
                            </select>
                            @if ($editingId)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('Moving a user to another client clears their locations and requires a new role.') }}
                                </p>
                            @endif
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
                        <div>
                            <label for="username" class="{{ $label }}">{{ __('Username') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="username" type="text" wire:model="username" autocomplete="off"
                                autocapitalize="none" class="{{ $input }} font-mono">
                            @error('username')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div x-data="{ show: false }">
                            <label for="password" class="{{ $label }}">{{ __('Password') }}
                                @unless ($editingId)
                                    <span class="text-rose-500">*</span>
                                @endunless
                            </label>
                            <div class="relative">
                                <input id="password" :type="show ? 'text' : 'password'" wire:model="password"
                                    autocomplete="new-password"
                                    placeholder="{{ $editingId ? __('Leave blank to keep current') : __('At least 8 characters') }}"
                                    class="{{ $input }} pr-11">
                                <button type="button" @click="show = ! show"
                                    :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="role_id" class="{{ $label }}">{{ __('Role') }} <span
                                class="text-rose-500">*</span></label>
                        <select id="role_id" wire:model="role_id" class="{{ $input }}">
                            <option value="">{{ __('Select a role…') }}</option>
                            @foreach ($this->roleOptions as $r)
                                <option value="{{ $r->id }}">
                                    {{ $r->name }}{{ $r->name_kh ? ' · ' . $r->name_kh : '' }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $client_id === '' ? __('Master users can only have platform roles.') : __('Default roles plus this client’s own roles.') }}
                        </p>
                        @error('role_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Client users only: POS PIN and stock locations --}}
                    @if ($client_id !== '')
                        <div
                            class="space-y-4 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                {{ __('POS access') }}</p>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="default_location_id"
                                        class="{{ $label }}">{{ __('Default location') }}</label>
                                    <select id="default_location_id" wire:model.live="default_location_id"
                                        class="{{ $input }}">
                                        <option value="">{{ __('None') }}</option>
                                        @foreach ($this->locationOptions as $l)
                                            <option value="{{ $l->id }}">{{ $l->name_en }}
                                                ({{ $l->code }})</option>
                                        @endforeach
                                    </select>
                                    @error('default_location_id')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="pos_pin" class="{{ $label }}">
                                        {{ __('POS PIN') }} @if ($default_location_id !== '' && !($editingId && $hasPin))
                                            <span class="text-rose-500">*</span>
                                        @endif
                                    </label>
                                    <input id="pos_pin" type="password" inputmode="numeric" maxlength="6"
                                        autocomplete="new-password" wire:model="pos_pin"
                                        placeholder="{{ $editingId && $hasPin ? __('Leave blank to keep current') : __('4 to 6 digits') }}"
                                        class="{{ $input }} font-mono tracking-widest">
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ __('Required when a default location is set.') }}</p>
                                    @error('pos_pin')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <span class="{{ $label }}">{{ __('Locations this user can use') }}</span>
                                @if ($this->locationOptions->isEmpty())
                                    <p
                                        class="rounded-xl bg-white px-3.5 py-3 text-sm text-slate-500 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:ring-white/10">
                                        {{ __('This client has no active stock locations yet.') }}
                                    </p>
                                @else
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($this->locationOptions as $l)
                                            <label wire:key="loc-opt-{{ $l->id }}"
                                                class="flex cursor-pointer items-center gap-3 rounded-xl bg-white px-3.5 py-2.5 ring-1 ring-slate-200 transition hover:ring-indigo-300 dark:bg-slate-800/60 dark:ring-white/10">
                                                <input type="checkbox" wire:model="locations"
                                                    value="{{ $l->id }}"
                                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span class="min-w-0">
                                                    <span
                                                        class="block truncate text-sm font-medium text-slate-700 dark:text-slate-200">{{ $l->name_en }}
                                                        @if ($l->is_default)
                                                            <i class="bi bi-star-fill text-amber-500"
                                                                title="{{ __('Default') }}"></i>
                                                        @endif
                                                    </span>
                                                    <span
                                                        class="block truncate text-xs text-slate-400">{{ $l->code }}
                                                        @if ($l->branch)
                                                            · {{ $l->branch->name_en }}
                                                        @endif
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                @error('locations')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                                @error('locations.*')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <input type="checkbox" wire:model="is_active"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>
                            <span
                                class="block text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('User is active') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Deactivated users are signed out immediately.') }}</span>
                        </span>
                    </label>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create user') }}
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this user?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Their access tokens, role and locations are removed. This cannot be undone.') }}</p>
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
