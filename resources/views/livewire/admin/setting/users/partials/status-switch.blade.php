<button type="button" wire:click="toggleStatus({{ $user->id }})"
    role="switch" aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
    title="{{ $isMe ? __('You cannot deactivate your own account.') : __('Toggle status') }}"
    class="flex items-center {{ ($compact ?? false) ? 'gap-2' : 'gap-2.5' }} {{ $isMe ? 'opacity-60' : '' }}">
    <span
        class="relative h-6 w-11 shrink-0 rounded-full transition {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
        <span
            class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $user->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
    </span>
    <span
        class="{{ ($compact ?? false) ? 'hidden w-14 sm:inline' : '' }} text-xs font-semibold {{ $user->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">{{ $user->is_active ? __('Active') : __('Inactive') }}</span>
</button>
