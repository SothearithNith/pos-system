@if ($role)
    <span
        class="rounded-md px-2 py-1 text-xs font-semibold {{ $role->is_platform ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300' : 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200' }}">{{ $role->name }}</span>
@else
    <span class="{{ $emptyClass ?? '' }} text-slate-400">{{ $empty }}</span>
@endif
