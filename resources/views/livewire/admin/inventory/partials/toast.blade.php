{{-- resources/views/livewire/admin/inventory/partials/toast.blade.php --}}
{{-- Listens to $this->dispatch('notify', type: ..., message: ...) and session('notify') after a redirect --}}
<div x-data="{
    toasts: [],
    add(t) {
        const id = Date.now() + Math.random();
        this.toasts.push({ id, type: t.type ?? 'success', message: t.message });
        setTimeout(() => this.remove(id), t.type === 'error' ? 6000 : 3500);
    },
    remove(id) { this.toasts = this.toasts.filter(t => t.id !== id) },
}"
    x-init="@if (session('notify')) add(@js(session('notify'))) @endif"
    @notify.window="add($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-4 z-[80] flex flex-col items-center gap-2 px-4 sm:left-auto sm:right-4 sm:items-end">
    <template x-for="t in toasts" :key="t.id">
        <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-white p-4 shadow-xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                :class="{
                    'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300': t.type === 'success',
                    'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300': t.type === 'error',
                    'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300': t.type === 'warning',
                }">
                <i class="bi"
                    :class="{ 'bi-check2-circle': t.type === 'success', 'bi-x-octagon': t.type === 'error', 'bi-exclamation-triangle': t.type === 'warning' }"></i>
            </span>
            <p class="flex-1 pt-1 text-sm font-medium text-slate-700 dark:text-slate-200" x-text="t.message"></p>
            <button type="button" @click="remove(t.id)" aria-label="{{ __('Close') }}"
                class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10"><i
                    class="bi bi-x-lg text-xs"></i></button>
        </div>
    </template>
</div>
