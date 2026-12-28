@php
    $isPlatform = !$this->scopedClientId;

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800 dark:focus:ring-indigo-400';

    $tiles = [
        ['key' => '', 'label' => __('All units'), 'value' => $stats['total'], 'icon' => 'bi-rulers', 'tone' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300'],
        ['key' => '1', 'label' => __('Active'), 'value' => $stats['active'], 'icon' => 'bi-check2-circle', 'tone' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        ['key' => '0', 'label' => __('Inactive'), 'value' => $stats['inactive'], 'icon' => 'bi-pause-circle', 'tone' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'],
        ['key' => null, 'label' => __('Allow decimal'), 'value' => $stats['decimal'], 'icon' => 'bi-123', 'tone' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
    ];
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)"> 
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage units across every client.') : __('Manage your company units.') }}
        </p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New unit') }}
        </button>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <button type="button"
                @if ($tile['key'] !== null) wire:click="$set('status', '{{ $tile['key'] }}')" @else disabled @endif
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                       {{ $tile['key'] !== null && $status === $tile['key'] ? 'ring-2 ring-indigo-500 dark:ring-indigo-400' : 'ring-slate-200/70 dark:ring-white/10' }}
                       {{ $tile['key'] === null ? 'cursor-default' : 'hover:bg-slate-50 hover:shadow-md dark:hover:bg-slate-800' }}">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tile['tone'] }}"><i class="bi {{ $tile['icon'] }}"></i></span>
                <span class="min-w-0">
                    <span class="block text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                    <span class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    @include('livewire.admin.setting.unit.partials.table')

    @if ($showForm)
        @include('livewire.admin.setting.unit.partials.form-modal')
    @endif

    @if ($confirmingDeleteId)
        @include('livewire.admin.setting.unit.partials.delete-modal')
    @endif

    {{-- Toast --}}
    <div x-show="toast" x-cloak x-transition
        class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
        <i class="bi" :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' : 'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
        <span x-text="toast?.message"></span>
    </div>
</div>
