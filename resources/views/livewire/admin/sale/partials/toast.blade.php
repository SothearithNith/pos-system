<div x-data="{
    toasts: [],
    add(d) {
        d = Array.isArray(d) ? d[0] : d;
        if (!d?.message) return;
        const t = { id: Date.now() + Math.random(), type: d.type ?? 'success', message: d.message, show: false };
        this.toasts.push(t);
        // change the reactive copy inside this.toasts, not the plain object (Alpine would not see it)
        setTimeout(() => { const r = this.toasts.find(x => x.id === t.id); if (r) r.show = true; }, 20);
        setTimeout(() => {
            const r = this.toasts.find(x => x.id === t.id);
            if (r) r.show = false;
            setTimeout(() => this.toasts = this.toasts.filter(x => x.id !== t.id), 300);
        }, 4000);
    },
}" x-init="@js(session('toast')) && add(@js(session('toast')))" @notify.window="add($event.detail)"
    class="pointer-events-none fixed bottom-24 right-5 z-[60] flex w-full max-w-sm flex-col gap-2 lg:bottom-5">

    <template x-for="t in toasts" :key="t.id">
        <div x-show="t.show" x-transition.opacity.duration.300ms
            class="pointer-events-auto flex items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
            <i class="bi shrink-0"
                :class="{
                    'bi-check-circle-fill text-emerald-400 dark:text-emerald-600': t.type === 'success',
                    'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600': t.type === 'error',
                    'bi-exclamation-circle-fill text-amber-400 dark:text-amber-600': t.type === 'warning',
                    'bi-info-circle-fill text-sky-400 dark:text-sky-600': t.type === 'info',
                }"></i>
            <span class="break-words" x-text="t.message"></span>
        </div>
    </template>
</div>
