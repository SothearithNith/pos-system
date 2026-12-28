@php
    $km = app()->getLocale() === 'km';
    $card = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $control =
        'w-full rounded-xl border-0 bg-slate-50 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:focus:bg-slate-800';

    $iconBtn = 'rounded-lg p-2 text-slate-400 transition';
    $cols =
        'lg:grid lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.4fr)_minmax(0,1.5fr)_5rem_8rem_7.5rem_5rem] lg:items-center lg:gap-4';
    $tones = [
        'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    ];
@endphp

<div class="space-y-5" x-data="{ preview: null }">
    <div wire:loading.delay
        wire:target="search,status,planFilter,perPage,setPage,gotoPage,nextPage,previousPage,create,edit,toggleStatus,openPlan,confirmDelete,__dispatch">
        <div role="status" aria-label="{{ __('Loading…') }}"
            class="pointer-events-none fixed inset-0 z-[60] flex items-center justify-center">
            <span class="rounded-2xl bg-white p-4 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                <span
                    class="block h-7 w-7 animate-spin rounded-full border-[3px] border-indigo-500 border-t-transparent"></span>
            </span>
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $this->isPlatform ? __('Manage every client on the platform.') : __('Manage your company profile.') }}
        </p>
        @if ($this->isPlatform)
            <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 hover:brightness-110">
                <i class="bi bi-plus-lg"></i> {{ __('New client') }}
            </button>
        @endif
    </div>

    @if ($this->isPlatform)
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($stats as $key => [$text, $value, $icon])
                <button type="button" wire:key="tile-{{ $key }}"
                    @if ($key !== 'expiring') wire:click="$set('status', '{{ $key }}')" @else disabled @endif
                    class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition enabled:hover:shadow-md dark:bg-slate-900 {{ $status === (string) $key ? '!bg-indigo-50 ring-2 ring-indigo-500 dark:!bg-indigo-500/15' : 'ring-slate-200/70 dark:ring-white/10' }}">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$loop->index] }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <span class="min-w-0">
                        <span
                            class="block text-2xl font-bold leading-none text-slate-900 dark:text-white">{{ $value }}</span>
                        <span
                            class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    @endif

    @unless ($this->isPlatform)
        @foreach ($clients as $client)
            @include('livewire.admin.setting.clients.partials.profile')
        @endforeach
    @endunless

    <div class="{{ $card }} {{ $this->isPlatform ? '' : 'hidden' }}">
        @if ($this->isPlatform)
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 sm:flex-row">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search name, TIN or contact…') }}"
                        class="{{ $control }} w-full pl-10 pr-3">
                </div>
                <div class="sm:w-56">
                    <x-searchable-select wire:model.live="planFilter" :options="$this->planOptions($planFilter)->prepend(
                        (object) ['id' => 'none', 'name' => __('No plan'), 'name_en' => __('No plan')],
                    )" :placeholder="__('All plans')" />
                </div>

            </div>
        @endif

        @if ($clients->isEmpty())
            @include('livewire.admin.setting.clients.partials.empty')
        @else
            <div
                class="hidden bg-slate-50/80 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400 {{ $cols }}">
                <span>{{ __('Client') }}</span>
                <span>{{ __('TIN') }} / {{ __('Contact') }}</span>
                <span>{{ __('Plan') }}</span>
                <span>{{ __('Branches') }}</span>
                <span>{{ __('Expires') }}</span>
                <span>{{ __('Status') }}</span>
                <span class="text-right">{{ __('Actions') }}</span>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach ($clients as $client)
                    @php
                        $logoUrl = $client->logo
                            ? \Illuminate\Support\Facades\Storage::disk('r2')->url($client->logo)
                            : null;
                        $days = $client->plan_expires_at
                            ? (int) today()->diffInDays($client->plan_expires_at, false)
                            : null;
                        $planName = $client->plan
                            ? ($km
                                ? ($client->plan->name_kh ?:
                                $client->plan->name_en)
                                : $client->plan->name_en)
                            : __('No plan');
                    @endphp
                    <div wire:key="client-{{ $client->id }}"
                        class="space-y-3 px-5 py-3.5 text-sm text-slate-600 transition hover:bg-indigo-50/40 dark:text-slate-300 dark:hover:bg-white/[0.03] lg:space-y-0 {{ $cols }}">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($logoUrl)
                                <button type="button" aria-label="{{ __('Preview logo') }}"
                                    @click="preview = @js($logoUrl)"
                                    class="h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                                    <img src="{{ $logoUrl }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover">
                                </button>
                            @else
                                @include('livewire.admin.setting.clients.partials.avatar', [
                                    'client' => $client,
                                    'size' => 'h-11 w-11 rounded-xl text-sm',
                                ])
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $client->name_en }}
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $client->name_kh ?: '—' }} · {{ $client->base_currency }}</p>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <p class="truncate font-mono text-xs">{{ $client->tin_no ?: '—' }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $client->contact ?: '—' }}</p>
                        </div>

                        <div class="flex min-w-0 items-center gap-1">
                            <span
                                class="inline-flex min-w-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $client->plan ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400' }}">
                                <i class="bi bi-gem"></i> <span class="truncate">{{ $planName }}</span>
                            </span>
                            @if ($this->isPlatform)
                                <button type="button" wire:click="openPlan({{ $client->id }})"
                                    title="{{ __('Change plan') }}" aria-label="{{ __('Change plan') }}"
                                    class="{{ $iconBtn }} hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                        class="bi bi-arrow-left-right"></i></button>
                            @endif
                        </div>

                        <p><span class="text-slate-400 lg:hidden">{{ __('Branches') }}:
                            </span>{{ $client->branches_count }}{{ $client->plan?->max_branches !== null ? ' / ' . $client->plan->max_branches : '' }}
                        </p>

                        <div class="leading-tight">
                            @if ($days === null)
                                <span class="text-slate-400">{{ __('No expiry') }}</span>
                            @else
                                <p class="font-medium">{{ $client->plan_expires_at->format('d M Y') }}</p>
                                <p
                                    class="text-[11px] font-semibold {{ $days < 0 ? 'text-rose-600 dark:text-rose-400' : ($days <= 30 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400') }}">
                                    {{ $days < 0 ? __('Expired :n d ago', ['n' => abs($days)]) : __(':n days left', ['n' => $days]) }}
                                </p>
                            @endif
                        </div>

                        <div>
                            @if ($this->isPlatform)
                                <button type="button" wire:click="toggleStatus({{ $client->id }})" role="switch"
                                    aria-checked="{{ $client->is_active ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-2 rounded-full py-1 pl-1 pr-3 ring-1 transition {{ $client->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-400/30' : 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-white/5 dark:text-slate-400 dark:ring-white/10' }}">
                                    <span
                                        class="relative h-5 w-9 shrink-0 rounded-full {{ $client->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                        <span
                                            class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $client->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                    </span>
                                    <span
                                        class="text-xs font-semibold">{{ $client->is_active ? __('Active') : __('Inactive') }}</span>
                                </button>
                            @else
                                @include('livewire.admin.setting.clients.partials.status-badge', [
                                    'active' => $client->is_active,
                                ])
                            @endif
                        </div>

                        <div class="flex justify-end gap-1">
                            <button type="button" wire:click="edit({{ $client->id }})" title="{{ __('Edit') }}"
                                class="{{ $iconBtn }} hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                    class="bi bi-pencil-square"></i></button>
                            @if ($this->isPlatform)
                                <button type="button" wire:click="confirmDelete({{ $client->id }})"
                                    title="{{ __('Delete') }}"
                                    class="{{ $iconBtn }} hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                        class="bi bi-trash3"></i></button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-slate-100 p-4 dark:border-white/10">
                <x-pill-pagination :paginator="$clients" />
            </div>
        @endif
    </div>

    <div x-show="preview" x-cloak x-transition.opacity @click="preview = null" @keydown.escape.window="preview = null"
        class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4">
        <img :src="preview" alt="" class="max-h-[80vh] max-w-full rounded-2xl bg-white object-contain">
    </div>

    @if ($showForm)
        @include('livewire.admin.setting.clients.partials.client-form')
    @endif

    @if ($planClientId)
        @include('livewire.admin.setting.clients.partials.plan-modal')
    @endif
</div>
