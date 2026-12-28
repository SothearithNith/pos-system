@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $cols = 8 + ($isGrouped ? 0 : ($isPlatform ? 1 : 0));

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $letters = fn($b) => mb_strtoupper(mb_substr($b->abbreviation ?: $b->name_en, 0, 2));
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">
    @include('livewire.admin.setting.branch.partials.header')
    @include('livewire.admin.setting.branch.partials.stats')

    {{-- Table card: search lives in the same card as the table --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">
        @include('livewire.admin.setting.branch.partials.toolbar')

        <div wire:loading.delay.short
            wire:target="search,status,clientFilter,view,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($branches->isEmpty())
            @include('livewire.admin.setting.branch.partials.empty')
        @else
            @if ($mode === 'client')
                @include('livewire.admin.setting.branch.partials.by-client')
            @else
                @include('livewire.admin.setting.branch.partials.table')
                @include('livewire.admin.setting.branch.partials.mobile-cards')
            @endif

            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$branches" />
            </div>
        @endif
    </div>

    @if ($showForm)
        @include('livewire.admin.setting.branch.partials.form-modal')
    @endif

    @if ($confirmingDeleteId)
        @include('livewire.admin.setting.branch.partials.delete-modal')
    @endif

    @include('livewire.admin.setting.branch.partials.logo-preview')
    @include('livewire.admin.setting.branch.partials.toast')
</div>
