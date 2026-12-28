<div class="fixed inset-0 z-50 flex items-center justify-center p-4" @keydown.escape.window="$wire.set('confirmingDeleteId', null)">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" wire:click="$set('confirmingDeleteId', null)"></div>
    <div class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i class="bi bi-exclamation-triangle"></i></span>
        <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this unit?') }}</h3>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('This action cannot be undone.') }}</p>
        <div class="mt-5 flex gap-2">
            <button type="button" wire:click="$set('confirmingDeleteId', null)"
                class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">{{ __('Cancel') }}</button>
            <button type="button" wire:click="delete" wire:loading.attr="disabled"
                class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 active:bg-rose-800 disabled:opacity-60">{{ __('Delete') }}</button>
        </div>
    </div>
</div>
