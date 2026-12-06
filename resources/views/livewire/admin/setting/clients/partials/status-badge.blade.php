<span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
    {{ $active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
    {{ $active ? __('Active') : __('Inactive') }}
</span>
