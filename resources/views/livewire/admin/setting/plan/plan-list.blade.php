@php
    $km = app()->getLocale() === 'km';
    $loadingTargets =
        'search,status,view,setPage,gotoPage,nextPage,previousPage,create,edit,toggleStatus,confirmDelete,__dispatch';
    $panel = 'rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2';
    $iconBtn = 'rounded-lg p-2 text-slate-400 transition';
    $editBtn =
        $iconBtn . ' hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300';
    $deleteBtn = $iconBtn . ' hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300';
    $limits = [
        'max_branches' => ['bi-building', __('Branches')],
        'max_users' => ['bi-people', __('Users')],
        'max_products' => ['bi-box-seam', __('Products')],
    ];
    $badge = fn($active) => $active
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';
    $tones = [
        'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    ];
@endphp

<div class="space-y-5">
    {{-- Loading, centred on the page. The wire:loading wrapper stays separate from the flex layout --}}
    <div wire:loading.delay wire:target="{{ $loadingTargets }}">
        <div role="status"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/20 backdrop-blur-[1px] dark:bg-black/40">
            <span
                class="inline-flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-semibold text-slate-700 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-white/10">
                <span class="h-5 w-5 animate-spin rounded-full border-2 border-indigo-500 border-t-transparent"></span>
                {{ __('Loading…') }}
            </span>
        </div>
    </div>

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Set the price and limits for each client package.') }}</p>
        @can('plans.create')
            <button type="button" wire:click="create" class="{{ $primary }}">
                <i class="bi bi-plus-lg"></i> {{ __('New plan') }}
            </button>
        @endcan
    </div>

    {{-- Summary tiles (status tiles double as filters) --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($stats as $key => [$text, $value, $tileIcon])
            <button type="button" wire:key="tile-{{ $key }}"
                @if ($key !== 'clients') wire:click="$set('status', '{{ $key }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition enabled:hover:shadow-md enabled:hover:shadow-slate-900/5 dark:bg-slate-900
                       {{ $key !== 'clients' && $status === (string) $key ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$loop->index % 4] }}">
                    <i class="bi {{ $tileIcon }}"></i>
                </span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $value }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $text }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Main card: toolbar and results --}}
    <div class="overflow-hidden {{ $panel }}">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search plans…') }}"
                    class="w-full rounded-xl border-0 bg-slate-50 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:focus:bg-slate-800">
            </div>

            <div class="inline-flex self-start rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                @foreach (['cards' => ['bi-grid', __('Cards')], 'list' => ['bi-list-ul', __('List')]] as $mode => [$modeIcon, $text])
                    <button type="button" wire:click="$set('view', '{{ $mode }}')"
                        aria-pressed="{{ $view === $mode ? 'true' : 'false' }}"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $view === $mode ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <i class="bi {{ $modeIcon }}"></i> {{ $text }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Results --}}
        <div>
            @if ($plans->isEmpty())
                <div class="flex flex-col items-center px-6 py-16 text-center">
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                        <i class="bi bi-gem"></i>
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No plans found') }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Try changing your search or filters.') }}</p>
                </div>
            @elseif ($view === 'cards')
                <div class="grid gap-5 p-4 pt-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($plans as $plan)
                        <div wire:key="plan-{{ $plan->id }}"
                            class="relative flex flex-col rounded-2xl bg-white p-5 ring-1 transition hover:shadow-lg hover:shadow-slate-900/5 dark:bg-slate-900
                               {{ $plan->id === $popularId ? 'ring-2 ring-indigo-500' : 'ring-slate-200 dark:ring-white/10' }}">
                            @if ($plan->id === $popularId)
                                <span
                                    class="absolute -top-3 left-5 rounded-full bg-indigo-600 px-3 py-0.5 text-[11px] font-semibold text-white">{{ __('Most popular') }}</span>
                            @endif

                            <div class="flex items-center justify-between gap-3">
                                <h3 class="truncate text-lg font-bold text-slate-900 dark:text-white">
                                    {{ $km ? ($plan->name_kh ?: $plan->name_en) : $plan->name_en }}</h3>
                                <span
                                    class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge($plan->is_active) }}">
                                    {{ $plan->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </div>

                            <p
                                class="mt-3 text-3xl font-bold tabular-nums tracking-tight text-slate-900 dark:text-white">
                                ${{ number_format($plan->price_monthly, 2) }}
                                <span class="text-sm font-medium text-slate-400">/ {{ __('month') }}</span>
                            </p>

                            <ul
                                class="mt-4 flex-1 space-y-2.5 border-t border-slate-100 pt-4 text-sm dark:border-white/10">
                                @foreach ($limits as $field => [$limitIcon, $text])
                                    <li class="flex items-center gap-3">
                                        <i class="bi {{ $limitIcon }} text-indigo-500"></i>
                                        <span
                                            class="flex-1 text-slate-600 dark:text-slate-300">{{ $text }}</span>
                                        <span
                                            class="font-semibold tabular-nums text-slate-900 dark:text-white">{{ $plan->$field === null ? __('Unlimited') : number_format($plan->$field) }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div
                                class="mt-5 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-white/10">
                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                    <i class="bi bi-shop"></i>
                                    {{ __(':count clients', ['count' => $plan->clients_count]) }}
                                </span>
                                <div class="flex gap-1">
                                    @can('plans.update')
                                        <button type="button" wire:click="toggleStatus({{ $plan->id }})"
                                            title="{{ __('Toggle status') }}" aria-label="{{ __('Toggle status') }}"
                                            class="{{ $editBtn }}">
                                            <i
                                                class="bi {{ $plan->is_active ? 'bi-toggle-on text-emerald-500' : 'bi-toggle-off' }} text-lg"></i>
                                        </button>
                                        <button type="button" wire:click="edit({{ $plan->id }})"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                            class="{{ $editBtn }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endcan
                                    @can('plans.delete')
                                        <button type="button" wire:click="confirmDelete({{ $plan->id }})"
                                            title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                            class="{{ $deleteBtn }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-left text-sm">
                        <thead>
                            <tr
                                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                                <th class="w-12 py-3 pl-5 pr-2">#</th>
                                @foreach ([__('Plan'), __('Price'), __('Branches'), __('Users'), __('Products'), __('Clients'), __('Status')] as $head)
                                    <th class="px-4 py-3">{{ $head }}</th>
                                @endforeach
                                <th class="py-3 pl-4 pr-5 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($plans as $plan)
                                <tr wire:key="row-{{ $plan->id }}"
                                    class="text-slate-700 transition hover:bg-indigo-50/40 dark:text-slate-200 dark:hover:bg-white/[0.03]">
                                    <td class="py-3.5 pl-5 pr-2 text-xs tabular-nums text-slate-400">
                                        {{ $plans->firstItem() + $loop->index }}</td>
                                    <td class="px-4 py-3.5 font-semibold text-slate-900 dark:text-white">
                                        {{ $km ? ($plan->name_kh ?: $plan->name_en) : $plan->name_en }}
                                        @if ($plan->id === $popularId)
                                            <span
                                                class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('Most popular') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 tabular-nums">${{ number_format($plan->price_monthly, 2) }}
                                    </td>
                                    @foreach (array_keys($limits) as $field)
                                        <td class="px-4 py-3.5 tabular-nums">
                                            {{ $plan->$field === null ? __('Unlimited') : number_format($plan->$field) }}
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3.5 tabular-nums">{{ $plan->clients_count }}</td>
                                    <td class="px-4 py-3.5">
                                        @can('plans.update')
                                            <button type="button" wire:click="toggleStatus({{ $plan->id }})"
                                                title="{{ __('Toggle status') }}"
                                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge($plan->is_active) }}">
                                                {{ $plan->is_active ? __('Active') : __('Inactive') }}
                                            </button>
                                        @else
                                            <span
                                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge($plan->is_active) }}">
                                                {{ $plan->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        @endcan
                                    </td>
                                    <td class="py-3.5 pl-4 pr-5 text-right">
                                        @can('plans.update')
                                            <button type="button" wire:click="edit({{ $plan->id }})"
                                                title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                class="{{ $editBtn }}"><i class="bi bi-pencil-square"></i></button>
                                        @endcan
                                        @can('plans.delete')
                                            <button type="button" wire:click="confirmDelete({{ $plan->id }})"
                                                title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                class="{{ $deleteBtn }}"><i class="bi bi-trash3"></i></button>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>

        @if ($plans->isNotEmpty())
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$plans" />
            </div>
        @endif
    </div>

    @if ($showForm)
        @include('livewire.admin.setting.plan.plan-form')
    @endif
</div>
