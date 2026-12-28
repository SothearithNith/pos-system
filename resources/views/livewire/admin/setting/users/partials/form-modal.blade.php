{{-- Create / edit modal --}}
    <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" x-data="{
        open: false,
        close() {
            this.open = false;
            setTimeout(() => $wire.closeForm(), 200)
        }
    }"
        x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
            x-show="open" x-transition.opacity.duration.200ms></div>

        {{-- Ctrl/Cmd + Enter saves from any field --}}
        <form wire:submit="save" role="dialog" aria-modal="true" x-show="open"
            @scroll.passive="$el.scrollTop = 0" @keydown.ctrl.enter.prevent="$el.requestSubmit()"
            @keydown.meta.enter.prevent="$el.requestSubmit()"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
            class="relative flex h-[100dvh] w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:h-[92vh] sm:rounded-3xl">

            <div
                class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                    {{ $editingId ? __('Edit user') : __('New user') }}</h2>
                <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                        class="bi bi-x-lg"></i></button>
            </div>

            {{-- Body: one scroll on mobile, two independent columns on desktop --}}
            <div
                class="min-h-0 flex-1 overflow-y-auto lg:grid lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-1 lg:overflow-hidden">

                {{-- Main column --}}
                <div class="space-y-5 p-4 sm:p-6 lg:min-h-0 lg:overflow-y-auto">

                    @include('livewire.admin.setting.users.partials.form-errors')

                    @include('livewire.admin.setting.users.partials.form-details')

                    @include('livewire.admin.setting.users.partials.form-pos-access')
                </div>

                {{-- Side column --}}
                <aside
                    class="space-y-5 border-t border-slate-100 bg-slate-50/50 p-4 dark:border-white/10 dark:bg-white/[0.02] sm:p-6 lg:min-h-0 lg:overflow-y-auto lg:border-l lg:border-t-0">

                    <label
                        class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-white px-4 py-3 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('User is active') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Deactivated users are signed out immediately.') }}</span>
                        </span>
                        <input type="checkbox" wire:model="is_active" class="peer sr-only">
                        <span
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600"></span>
                    </label>

                    @include('livewire.admin.setting.users.partials.form-roles')
                </aside>
            </div>

            {{-- Footer --}}
            <div
                class="flex shrink-0 flex-col gap-3 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                <p class="truncate text-sm font-bold text-slate-900 dark:text-white"
                    x-text="[$wire.name_en, $wire.username].filter(Boolean).join(' · ')"></p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <button type="button" @click="close()"
                        class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create user') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
