{{-- Toolbar --}}
<div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
    <div class="relative flex-1">
        <i
            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input type="search" wire:model.live.debounce.300ms="search"
            placeholder="{{ __('Search name or username…') }}" class="{{ $input }} pl-10">
    </div>

    @if ($isPlatform)
        <x-searchable-select wire:model.live="clientFilter" :options="collect([['id' => 'master', 'name_en' => __('Master users only')]])->concat(
            $this->filterClients,
        )" :placeholder="__('All users')"
            :all-label="__('All users')" :search-placeholder="__('Search client…')" class="w-full lg:w-52 lg:min-w-52" />
    @endif
    <x-searchable-select wire:model.live="roleFilter" :options="$this->filterRoles" label-key="name" sub-label-key="name_kh"
        :placeholder="__('Filter by role')" :all-label="__('All roles')" class="lg:w-44" />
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
