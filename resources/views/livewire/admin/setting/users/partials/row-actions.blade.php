<button type="button" wire:click="edit({{ $user->id }})"
    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
        class="bi bi-pencil-square"></i></button>
@unless ($isMe)
    <button type="button" wire:click="confirmDelete({{ $user->id }})"
        title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
            class="bi bi-trash3"></i></button>
@endunless
