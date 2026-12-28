{{-- Toolbar --}}
<div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
    <div class="relative flex-1">
        <i
            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input type="search" wire:model.live.debounce.300ms="search"
            placeholder="{{ __('Search branch, code, phone or client…') }}" class="{{ $input }} pl-10">
    </div>

    @if ($isPlatform)
        <select wire:model.live="clientFilter" aria-label="{{ __('Filter by client') }}"
            class="{{ $input }} lg:w-56">
            <option value="">{{ __('All clients') }}</option>
            @foreach ($this->filterClients as $c)
                <option value="{{ $c->id }}">{{ $c->name_en }}</option>
            @endforeach
        </select>

        {{-- View: clients with branches / branches only --}}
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
