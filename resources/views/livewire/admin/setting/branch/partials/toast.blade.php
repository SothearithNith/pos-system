{{-- Toast --}}
<div x-show="toast" x-cloak x-transition
    class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
    <i class="bi"
        :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
            'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
    <span x-text="toast?.message"></span>
</div>
