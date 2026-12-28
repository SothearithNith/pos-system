<label
    class="flex cursor-pointer items-center justify-between rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/70 transition hover:bg-slate-100 dark:bg-white/[0.03] dark:ring-white/10 dark:hover:bg-white/[0.06]">

    <div class="flex items-center gap-3">
        <span
            class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
            <i class="bi bi-building-check text-base"></i>
        </span>

        <div>
            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                {{ __('Branch is active') }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Allow this branch to operate') }}
            </p>
        </div>
    </div>

    <span class="relative inline-flex shrink-0">
        <input type="checkbox" wire:model="is_active" class="peer sr-only">

        <span
            class="h-6 w-11 rounded-full bg-slate-300 transition-colors duration-200 peer-checked:bg-indigo-600 peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/20 dark:bg-slate-600 dark:peer-checked:bg-indigo-500"></span>

        <span
            class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 peer-checked:translate-x-5"></span>
    </span>
</label>
