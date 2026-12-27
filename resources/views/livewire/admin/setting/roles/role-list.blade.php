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
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
    ];
    $tiles = [
        [
            'key' => '',
            'label' => __('All roles'),
            'value' => $stats['total'],
            'icon' => 'bi-shield-check',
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
            'label' => __('Platform roles'),
            'value' => $stats['platform'],
            'icon' => 'bi-shield-lock',
            'tone' => 'violet',
        ],
    ];
    // tile colour for a role: platform = violet, default (system) = indigo, client's own = slate
    $roleTone = fn($r) => $r->is_platform ? $tones['violet'] : ($r->is_system ? $tones['indigo'] : $tones['slate']);
    $roleIcon = fn($r) => $r->is_platform ? 'bi-shield-lock' : ($r->is_system ? 'bi-shield-check' : 'bi-shield');
@endphp

<div class="space-y-5" x-data="{ preview: null }">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage platform, default and client roles and what each one can do.') : __('Manage your own roles. Default roles are shared and read-only.') }}
        </p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New role') }}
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

    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search roles…') }}"
                    class="{{ $input }} pl-10">
            </div>

            @if ($isPlatform)
                <x-searchable-select wire:model.live="clientFilter" :options="collect([
                    ['id' => 'platform', 'name_en' => __('Platform roles')],
                    ['id' => 'default', 'name_en' => __('Default roles')],
                ])->concat($this->filterClients)" :placeholder="__('All roles')"
                    :all-label="__('All roles')" :search-placeholder="__('Search client…')" class="w-full lg:w-52 lg:min-w-52" />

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

        @if ($roles->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-shield"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No roles found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $roles->firstItem() - 1; @endphp

            @if ($mode === 'client')
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($groups as $gk => $items)
                        @php
                            $client = in_array($gk, ['platform', 'default'], true) ? null : $items->first()->client;
                            $clientLogo = $logoUrl($client?->logo);
                        @endphp
                        <section wire:key="rg-{{ $gk }}" class="px-4 py-4 sm:px-5">
                            <div class="flex w-full cursor-pointer select-none items-center gap-3" role="button"
                                tabindex="0"
                                @click="closed['{{ $gk }}'] = ! closed['{{ $gk }}']"
                                @keydown.enter.prevent="closed['{{ $gk }}'] = ! closed['{{ $gk }}']">
                                <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform duration-200"
                                    :class="closed['{{ $gk }}'] ? '-rotate-90' : ''"></i>
                                @if ($gk === 'platform')
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-lg text-white dark:bg-white dark:text-slate-900"><i
                                            class="bi bi-shield-lock"></i></span>
                                @elseif ($gk === 'default')
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones['indigo'] }}"><i
                                            class="bi bi-collection"></i></span>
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
                                        {{ $gk === 'platform' ? __('Platform roles') : ($gk === 'default' ? __('Default roles') : $client?->name_en ?? __('Unknown client')) }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        @if ($gk === 'platform')
                                            {{ __('For Master users, not under any client') }}
                                        @elseif ($gk === 'default')
                                            {{ __('Shared by every client') }}
                                        @else
                                            {{ $client?->name_kh ?: __('Client roles') }}
                                        @endif
                                    </p>
                                </div>
                                @if ($client && !$client->is_active)
                                    <span
                                        class="hidden rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300 sm:inline">{{ __('Client inactive') }}</span>
                                @endif
                                <span
                                    class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    {{ trans_choice('{1} :count role|[2,*] :count roles', $items->count()) }}
                                </span>
                            </div>

                            <ul x-show="! closed['{{ $gk }}']"
                                class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5">
                                @foreach ($items as $role)
                                    @php $can = $manageable[$role->id]; @endphp
                                    <li wire:key="rb-{{ $role->id }}"
                                        class="relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
                                        <span
                                            class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

                                        <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base {{ $roleTone($role) }}"><i
                                                    class="bi {{ $roleIcon($role) }}"></i></span>
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $role->name }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $role->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>

                                        <span
                                            class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300"
                                            title="{{ __('Permissions') }}">
                                            <i class="bi bi-key text-slate-400"></i> {{ $role->permissions_count }}
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300"
                                            title="{{ __('Users with this role') }}">
                                            <i class="bi bi-people text-slate-400"></i> {{ $role->users_count }}
                                        </span>

                                        @if ($can)
                                            <button type="button" wire:click="toggleStatus({{ $role->id }})"
                                                role="switch" aria-checked="{{ $role->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $role->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $role->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="hidden w-14 text-xs font-semibold sm:inline {{ $role->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $role->is_active ? __('Active') : __('Inactive') }}</span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $role->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $role->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $role->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif

                                        <div class="flex gap-1">
                                            <button type="button" wire:click="edit({{ $role->id }})"
                                                title="{{ $can ? __('Edit') : __('View') }}"
                                                aria-label="{{ $can ? __('Edit') : __('View') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi {{ $can ? 'bi-pencil-square' : 'bi-eye' }}"></i></button>
                                            @if ($can && !$role->is_system)
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $role->id }})"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                        class="bi bi-trash3"></i></button>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @else
                {{-- List: roles only --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Role') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Type') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Permissions') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Users') }}</th>
                                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($roles as $role)
                                @php
                                    $n++;
                                    $can = $manageable[$role->id];
                                @endphp
                                <tr wire:key="role-{{ $role->id }}"
                                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                        {{ $n }}</td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $roleTone($role) }}"><i
                                                    class="bi {{ $roleIcon($role) }}"></i></span>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $role->name }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {{ $role->name_kh ?: '—' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold {{ $roleTone($role) }}">
                                            @if ($role->is_platform)
                                                <i class="bi bi-shield-lock"></i> {{ __('Platform') }}
                                            @elseif ($role->is_system)
                                                <i class="bi bi-lock"></i> {{ __('Default') }}
                                            @else
                                                {{ __('Custom') }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><i
                                                class="bi bi-key text-slate-400"></i>
                                            {{ $role->permissions_count }}</span>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><i
                                                class="bi bi-people text-slate-400"></i>
                                            {{ $role->users_count }}</span>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($can)
                                            <button type="button" wire:click="toggleStatus({{ $role->id }})"
                                                role="switch"
                                                aria-checked="{{ $role->is_active ? 'true' : 'false' }}"
                                                title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                                <span
                                                    class="relative h-6 w-11 shrink-0 rounded-full transition {{ $role->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $role->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $role->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $role->is_active ? __('Active') : __('Inactive') }}</span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $role->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full {{ $role->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                {{ $role->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-3 pr-5">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" wire:click="edit({{ $role->id }})"
                                                title="{{ $can ? __('Edit') : __('View') }}"
                                                aria-label="{{ $can ? __('Edit') : __('View') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                    class="bi {{ $can ? 'bi-pencil-square' : 'bi-eye' }}"></i></button>
                                            @if ($can && !$role->is_system)
                                                <button type="button"
                                                    wire:click="confirmDelete({{ $role->id }})"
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
                    @foreach ($roles as $role)
                        @php $can = $manageable[$role->id]; @endphp
                        <div wire:key="role-m-{{ $role->id }}" class="space-y-3 p-4">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg {{ $roleTone($role) }}"><i
                                        class="bi {{ $roleIcon($role) }}"></i></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                                        {{ $role->name }}</p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $role->name_kh ?: '—' }}</p>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $role->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    <span
                                        class="h-1.5 w-1.5 rounded-full {{ $role->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $role->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </div>
                            <dl class="grid grid-cols-3 gap-x-3 text-xs">
                                <div>
                                    <dt class="text-slate-400">{{ __('Type') }}</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">
                                        {{ $role->is_platform ? __('Platform') : ($role->is_system ? __('Default') : __('Custom')) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ __('Permissions') }}</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">
                                        {{ $role->permissions_count }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ __('Users') }}</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">
                                        {{ $role->users_count }}</dd>
                                </div>
                            </dl>
                            <div class="flex gap-2">
                                <button type="button" wire:click="edit({{ $role->id }})"
                                    class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $can ? __('Edit') : __('View') }}</button>
                                @if ($can)
                                    <button type="button" wire:click="toggleStatus({{ $role->id }})"
                                        class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $role->is_active ? __('Deactivate') : __('Activate') }}</button>
                                    @unless ($role->is_system)
                                        <button type="button" wire:click="confirmDelete({{ $role->id }})"
                                            aria-label="{{ __('Delete') }}"
                                            class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    @endunless
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$roles" />
            </div>

        @endif
    </div>

    {{-- Create / edit / view modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" x-data="{
            open: false,
            close() {
                this.open = false;
                setTimeout(() => $wire.closeForm(), 200)
            }
        }"
            x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
                x-show="open" x-transition.opacity.duration.200ms></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="open"
                @scroll.passive="$el.scrollTop = 0" @keydown.ctrl.enter.prevent="$el.requestSubmit()"
                @keydown.meta.enter.prevent="$el.requestSubmit()"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                class="relative flex h-[100dvh] w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:h-[92vh] sm:rounded-3xl">

                <div
                    class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ $readonly ? __('View role') : ($editingId ? __('Edit role') : __('New role')) }}
                        </h2>
                        @if ($readonly)
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"><i class="bi bi-lock"></i>
                                {{ __('Default roles are shared and cannot be changed.') }}</p>
                        @endif
                    </div>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                {{-- Body: role details on the left, permissions on the right --}}
                <div
                    class="min-h-0 flex-1 overflow-y-auto lg:grid lg:grid-cols-[21rem_minmax(0,1fr)] lg:grid-rows-1 lg:overflow-hidden">

                    <aside
                        class="space-y-4 border-b border-slate-100 bg-slate-50/50 p-4 dark:border-white/10 dark:bg-white/[0.02] sm:p-6 lg:min-h-0 lg:overflow-y-auto lg:border-b-0 lg:border-r">

                        @if ($errors->any())
                            <div role="alert"
                                class="rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                                <p class="font-semibold"><i class="bi bi-exclamation-triangle"></i>
                                    {{ __('Please fix these before saving:') }}</p>
                                <ul class="mt-1 list-inside list-disc text-xs">
                                    @foreach ($errors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Owner (platform users only) --}}
                        @if ($isPlatform)
                            <div>
                                <label for="client_id" class="{{ $label }}">{{ __('Belongs to') }}</label>
                                @if ($editingId)
                                    <div class="{{ $input }} flex items-center gap-2">
                                        <i class="bi bi-lock text-slate-400"></i>
                                        {{ $client_id !== '' ? $this->editingClientName : ($is_platform ? __('Platform role (Master users)') : __('Default role (shared by every client)')) }}
                                    </div>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ __('The owner of a role cannot be changed.') }}</p>
                                @else
                                    <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions"
                                        sub-label-key="name_kh" :placeholder="__('No client — default or platform role')" :all-label="__('No client — default or platform role')"
                                        :search-placeholder="__('Search client…')" />
                                @endif
                                @error('client_id')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            @if (!$editingId && $client_id === '')
                                <label
                                    class="group flex cursor-pointer items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 transition hover:ring-violet-300 has-[:checked]:bg-violet-50/60 has-[:checked]:ring-2 has-[:checked]:ring-violet-500 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-violet-500 dark:bg-slate-900 dark:ring-white/10 dark:hover:ring-violet-400/50 dark:has-[:checked]:bg-violet-500/10">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition group-has-[:checked]:bg-violet-600 group-has-[:checked]:text-white dark:bg-white/5 dark:text-slate-400">
                                        <i class="bi bi-shield-lock text-lg"></i>
                                    </span>

                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
                                            {{ __('Platform role') }}
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                            {{ __('For Master users and can use platform-only permissions. Leave off for a default role shared by every client.') }}
                                        </span>
                                    </span>

                                    <span class="relative inline-flex shrink-0">
                                        <input type="checkbox" role="switch" wire:model.live="is_platform"
                                            class="peer sr-only">
                                        <span
                                            class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-violet-600 dark:bg-white/10"></span>
                                        <span
                                            class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                                    </span>
                                </label>
                            @endif
                        @endif

                        <div>
                            <label for="name" class="{{ $label }}">{{ __('Name') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name" type="text" wire:model="name" class="{{ $input }}"
                                @disabled($readonly || $editingSystem) @if (!$readonly) autofocus @endif>
                            @if ($editingSystem && !$readonly)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The name of a default role is fixed.') }}</p>
                            @endif
                            @error('name')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                            <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}"
                                @disabled($readonly)>
                            @error('name_kh')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <label
                            class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-white px-4 py-3 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 {{ $readonly ? 'opacity-70' : '' }}">
                            <span
                                class="flex-1 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Role is active') }}</span>
                            <input type="checkbox" wire:model="is_active" @disabled($readonly)
                                class="peer sr-only">
                            <span
                                class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600"></span>
                        </label>
                    </aside>

                    {{-- Permission matrix. Selection runs in the browser and syncs on save. --}}
                    <div class="flex flex-col lg:min-h-0" x-data="{
                        q: '',
                        shut: {},
                        keys: @js(array_column($this->sections, 'key')),
                        has(n) { return $wire.permissions.includes(n) },
                        count(names) { return names.filter(n => this.has(n)).length },
                        toggle(names) {
                            const all = names.length > 0 && names.every(n => this.has(n));
                            const cur = $wire.permissions;
                            $wire.permissions = all ? cur.filter(n => !names.includes(n)) : [...new Set([...cur, ...names])];
                        },
                        match(text) { return !this.q || text.includes(this.q.trim().toLowerCase()) },
                        isOpen(k) { return this.q !== '' || !this.shut[k] },
                        closeAll() { this.shut = Object.fromEntries(this.keys.map(k => [k, true])) },
                    }">
                        <div
                            class="shrink-0 space-y-3 border-b border-slate-100 px-4 py-3 dark:border-white/10 sm:px-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ __('Permissions') }}
                                    @unless ($readonly)
                                        <span class="text-rose-500">*</span>
                                    @endunless
                                    <span
                                        class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] tabular-nums text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"
                                        x-text="$wire.permissions.length">{{ count($permissions) }}</span>
                                </h3>
                                <div class="flex flex-wrap gap-1">
                                    <button type="button" @click="shut = {}"
                                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10">{{ __('Open all') }}</button>
                                    <button type="button" @click="closeAll()"
                                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/10">{{ __('Close all') }}</button>
                                    @unless ($readonly)
                                        <button type="button" wire:click="selectAllPermissions"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10"><i
                                                class="bi bi-check2-all"></i> {{ __('Select all') }}</button>
                                        <button type="button" wire:click="clearPermissions"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10">{{ __('Clear') }}</button>
                                    @endunless
                                </div>
                            </div>
                            <div class="relative">
                                <i
                                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="search" x-model="q" @keydown.enter.prevent
                                    placeholder="{{ __('Search permissions…') }}"
                                    class="{{ $input }} pl-10">
                            </div>
                            @error('permissions')
                                <p class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                            @error('permissions.*')
                                <p class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-h-0 flex-1 space-y-3 p-4 sm:px-6 lg:overflow-y-auto">
                            @forelse ($this->sections as $section)
                                @php
                                    $k = $section['key'];
                                    $sectionText = mb_strtolower(
                                        $section['label'] . ' ' . implode(' ', array_column($section['rows'], 'label')),
                                    );
                                @endphp
                                <div wire:key="sec-{{ $k }}" x-data="{ names: @js($section['names']) }"
                                    x-show="match(@js($sectionText))"
                                    class="overflow-hidden rounded-2xl ring-1 transition"
                                    :class="count(names) ? 'ring-indigo-200 dark:ring-indigo-400/25' :
                                        'ring-slate-200/70 dark:ring-white/10'">

                                    <div class="flex cursor-pointer select-none items-center gap-3 px-4 py-3"
                                        :class="count(names) && 'bg-indigo-50/50 dark:bg-indigo-500/[0.06]'"
                                        role="button" tabindex="0"
                                        @click="shut['{{ $k }}'] = ! shut['{{ $k }}']"
                                        @keydown.enter.prevent="shut['{{ $k }}'] = ! shut['{{ $k }}']">

                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition"
                                            :class="count(names) ? 'bg-indigo-600 text-white' :
                                                'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'"><i
                                                class="{{ $section['icon'] ?: 'bi bi-folder' }}"></i></span>
                                        <p
                                            class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 dark:text-white">
                                            {{ $section['label'] }}</p>
                                        <span
                                            class="text-[11px] font-semibold tabular-nums text-slate-500 dark:text-slate-400"
                                            x-text="count(names) + '/' + names.length"></span>

                                        @unless ($readonly)
                                            <button type="button" @click.stop="toggle(names)"
                                                class="rounded-lg px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 dark:text-indigo-300 dark:hover:bg-indigo-500/15"
                                                x-text="count(names) === names.length ? @js(__('Clear all')) : @js(__('Select all'))">{{ __('Select all') }}</button>
                                        @endunless
                                        <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform duration-200"
                                            :class="isOpen('{{ $k }}') ? '' : '-rotate-90'"></i>
                                    </div>

                                    <div x-show="isOpen('{{ $k }}')"
                                        class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/5">
                                        @foreach ($section['rows'] as $r)
                                            @php $rn = array_column($r['actions'], 'name'); @endphp
                                            <div wire:key="row-{{ $k }}-{{ $r['module'] }}"
                                                x-data="{ rnames: @js($rn) }"
                                                x-show="match(@js(mb_strtolower($section['label']))) || match(@js(mb_strtolower($r['label'])))"
                                                class="flex flex-col gap-2 px-4 py-3 md:flex-row md:items-start md:gap-4">
                                                <div class="flex items-center gap-2.5 md:w-52 md:shrink-0 md:pt-1.5">
                                                    <i class="{{ $r['icon'] ?: 'bi bi-dot' }} w-4 text-center text-sm"
                                                        :class="count(rnames) ? 'text-indigo-500' : 'text-slate-400'"></i>
                                                    <span
                                                        class="min-w-0 flex-1 truncate text-[13px] font-semibold text-slate-700 dark:text-slate-200">{{ $r['label'] }}</span>
                                                    @unless ($readonly)
                                                        @if (count($rn) > 1)
                                                            <button type="button" @click="toggle(rnames)"
                                                                class="text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-300"
                                                                x-text="count(rnames) === rnames.length ? @js(__('Clear')) : @js(__('All'))">{{ __('All') }}</button>
                                                        @endif
                                                    @endunless
                                                </div>
                                                <div class="flex flex-1 flex-wrap gap-2">
                                                    @foreach ($r['actions'] as $a)
                                                        <label wire:key="perm-{{ $a['name'] }}"
                                                            class="relative inline-flex select-none items-center gap-2 rounded-xl bg-white px-3 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-slate-200 transition has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 has-[:checked]:ring-indigo-500 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/20 dark:has-[:checked]:text-indigo-200 {{ $readonly ? '' : 'cursor-pointer hover:ring-indigo-300' }}">
                                                            <input type="checkbox" wire:model="permissions"
                                                                value="{{ $a['name'] }}"
                                                                @disabled($readonly) class="peer sr-only">
                                                            <span
                                                                class="flex h-4 w-4 items-center justify-center rounded border border-slate-300 text-white peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:border-slate-600 [&>i]:opacity-0 peer-checked:[&>i]:opacity-100"><i
                                                                    class="bi bi-check-lg text-[10px]"></i></span>
                                                            {{ __(\Illuminate\Support\Str::headline($a['action'])) }}
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p
                                    class="rounded-xl border border-dashed border-slate-200 px-3 py-6 text-center text-sm text-slate-400 dark:border-white/10">
                                    {{ __('No permissions available.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div
                    class="flex shrink-0 flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
                    <button type="button" @click="close()"
                        class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ $readonly ? __('Close') : __('Cancel') }}</button>
                    @unless ($readonly)
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                            {{ $editingId ? __('Save changes') : __('Create role') }}
                        </button>
                    @endunless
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
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this role?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Roles assigned to users cannot be deleted. Deactivate them instead.') }}</p>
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
</div>
