@props(['target'])
{{-- Processing overlay: blocks further clicks while saving --}}
<div wire:loading.flex wire:target="{{ $target }}" role="status" aria-live="polite"
    class="fixed inset-0 z-[80] cursor-wait items-center justify-center bg-slate-900/40 backdrop-blur-[2px]">
    <div class="flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-semibold text-slate-700 shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10">
        <span class="h-6 w-6 animate-spin rounded-full border-[3px] border-indigo-600 border-t-transparent"></span>
        {{ __('Processing…') }}
    </div>
</div>
