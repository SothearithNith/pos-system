@php $canManage = $isPlatform || $unit->client_id !== null; @endphp

<li wire:key="unit-{{ $unit->id }}"
    class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/60 dark:hover:bg-white/5">
    <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
        <span
            class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 px-1 font-mono text-xs font-bold text-slate-600 dark:bg-white/10 dark:text-slate-200">{{ mb_substr($unit->short_name, 0, 4) }}</span>
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $unit->name_en }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                {{ $unit->name_kh ?: '—' }}
                @if ($showClient)
                    ·
                    {{ $unit->client_id === null ? __('Shared units') : $unit->client?->name_en ?? __('Unknown client') }}
                @endif
            </p>
        </div>
    </div>

    <span
        class="rounded-md px-2 py-1 text-xs font-semibold {{ $unit->allow_decimal ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
        {{ $unit->allow_decimal ? __('Decimal') : __('Whole numbers') }}
    </span>

    @if ($canManage)
        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300"
            title="{{ __('Products') }}">
            <i class="bi bi-box-seam text-slate-400"></i> {{ $unit->products_count }}
        </span>

        <button type="button" wire:click="toggleStatus({{ $unit->id }})" role="switch"
            aria-checked="{{ $unit->is_active ? 'true' : 'false' }}" title="{{ __('Toggle status') }}"
            class="flex items-center gap-2 rounded-full transition hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
            <span
                class="relative h-6 w-11 shrink-0 rounded-full transition {{ $unit->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                <span
                    class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $unit->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
            </span>
            <span
                class="hidden w-14 text-left text-xs font-semibold sm:inline {{ $unit->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $unit->is_active ? __('Active') : __('Inactive') }}</span>
        </button>

        <div class="ml-auto flex gap-1">
            <button type="button" wire:click="edit({{ $unit->id }})" title="{{ __('Edit') }}"
                aria-label="{{ __('Edit') }}"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-100 hover:text-indigo-700 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-200"><i
                    class="bi bi-pencil-square"></i></button>
            <button type="button" wire:click="confirmDelete({{ $unit->id }})" title="{{ __('Delete') }}"
                aria-label="{{ __('Delete') }}"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-100 hover:text-rose-700 dark:hover:bg-rose-500/20 dark:hover:text-rose-200"><i
                    class="bi bi-trash3"></i></button>
        </div>
    @else
        {{-- Shared units are read-only for company users --}}
        <span class="ml-auto inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400">
            <i class="bi bi-lock"></i> {{ __('Shared') }}
        </span>
    @endif
</li>
