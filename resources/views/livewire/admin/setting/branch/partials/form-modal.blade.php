<div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    @keydown.escape.window="$wire.closeForm()">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" wire:click="closeForm">
    </div>

    <form wire:submit="save" role="dialog" aria-modal="true"
        class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

        <div
            class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                {{ $editingId ? __('Edit branch') : __('New branch') }}
            </h2>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="space-y-5 overflow-y-auto px-6 py-5">
            @include('livewire.admin.setting.branch.partials.form-logo')

            @include('livewire.admin.setting.branch.partials.form-client')

            @include('livewire.admin.setting.branch.partials.form-fields')


            @include('livewire.admin.setting.branch.partials.form-active')


            @unless ($editingId)
                <p class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <i class="bi bi-info-circle mt-0.5"></i>
                    {{ __('A default “Main Stock” location is created automatically for every new branch.') }}
                </p>
            @endunless
        </div>

        <div
            class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
            <button type="button" wire:click="closeForm"
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="save,logo"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                {{ $editingId ? __('Save changes') : __('Create branch') }}
            </button>
        </div>
    </form>
</div>

