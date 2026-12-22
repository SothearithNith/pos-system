{{-- resources/views/components/date-range.blade.php
     Usage inside a Livewire component (two Y-m-d string properties, empty = no limit):
     <x-date-range from="dateFrom" to="dateTo" /> --}}
@props(['from' => 'dateFrom', 'to' => 'dateTo'])

<div class="relative" @click.outside="open = false; pend = null" @keydown.escape="open = false; pend = null"
    x-data="{
        open: false,
        from: @js($from),
        to: @js($to),
        view: new Date(),
        pend: null,
        hover: null,
        get f() { return this.$wire.get(this.from) || '' },
        get t() { return this.$wire.get(this.to) || '' },
        iso(d) { const p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}` },
        parse(v) { return new Date(v + 'T00:00:00') },
        fmt(v) { return this.parse(v).toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' }) },
    
        /* the popup lives in the browser's top layer, above everything */
        init() {
            this.$watch('open', open => {
                const pop = this.$refs.pop;
                if (!open) return pop.hidePopover();
                pop.showPopover();
                this.place();
                this.$nextTick(() => this.place());
            });
        },
        place() {
            const b = this.$refs.btn.getBoundingClientRect(),
                pop = this.$refs.pop;
            const w = pop.offsetWidth,
                h = pop.offsetHeight,
                gap = 8;
            const vw = document.documentElement.clientWidth,
                vh = window.innerHeight;
    
            let top = b.bottom + gap;
            if (top + h > vh - gap && b.top - gap - h >= gap) top = b.top - gap - h; // open upwards
    
            pop.style.left = Math.max(gap, Math.min(b.right - w, vw - w - gap)) + 'px';
            pop.style.top = Math.max(gap, Math.min(top, vh - h - gap)) + 'px';
        },
    
        toggle() {
            this.open = !this.open;
            if (!this.open) return;
            this.pend = null;
            this.hover = null;
            const d = this.f ? this.parse(this.f) : new Date();
            this.view = new Date(d.getFullYear(), d.getMonth(), 1);
        },
        shift(months) { this.view = new Date(this.view.getFullYear(), this.view.getMonth() + months, 1) },
        get title() { return this.view.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }) },
        get weekdays() { return [0, 1, 2, 3, 4, 5, 6].map(i => new Date(2024, 0, 1 + i).toLocaleDateString(undefined, { weekday: 'short' })) },
        get cells() {
            const y = this.view.getFullYear(),
                m = this.view.getMonth();
            const start = new Date(y, m, 1 - ((new Date(y, m, 1).getDay() + 6) % 7));
            const today = this.iso(new Date());
            return Array.from({ length: 42 }, (_, i) => {
                const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                const v = this.iso(d);
                return { v, day: d.getDate(), out: d.getMonth() !== m, today: v === today };
            });
        },
    
        /* shown range: the one being picked, otherwise the applied one */
        get lo() { if (!this.pend) return this.f; const b = this.hover || this.pend; return this.pend < b ? this.pend : b },
        get hi() { if (!this.pend) return this.t; const b = this.hover || this.pend; return this.pend < b ? b : this.pend },
        cls(c) {
            const edge = c.v === this.lo || c.v === this.hi;
            const mid = this.lo && this.hi && c.v > this.lo && c.v < this.hi;
            if (edge) return 'bg-indigo-600 font-bold text-white shadow-sm';
            if (mid) return 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200';
            return (c.out ? 'text-slate-300 dark:text-slate-600 ' : 'text-slate-700 dark:text-slate-200 ') + 'hover:bg-slate-100 dark:hover:bg-white/10' + (c.today ? ' ring-1 ring-inset ring-indigo-400' : '');
        },
        pickDay(v) {
            if (!this.pend) { this.pend = v;
                this.hover = null; return }
            const a = this.pend < v ? this.pend : v,
                b = this.pend < v ? v : this.pend;
            this.pend = null;
            this.apply(a, b);
            this.open = false;
        },
        apply(a, b) {
            this.$wire.set(this.from, a, false);
            this.$wire.set(this.to, b);
        },
    
        range(key) {
            const d = new Date();
            d.setHours(0, 0, 0, 0);
            const add = (x, n) => { const c = new Date(x);
                c.setDate(c.getDate() + n); return c };
            const monday = add(d, -((d.getDay() + 6) % 7));
            return {
                today: [d, d],
                yesterday: [add(d, -1), add(d, -1)],
                week: [monday, add(monday, 6)],
                month: [new Date(d.getFullYear(), d.getMonth(), 1), new Date(d.getFullYear(), d.getMonth() + 1, 0)],
                last7: [add(d, -6), d],
                last30: [add(d, -29), d],
                all: [null, null],
            } [key];
        },
        preset(key) {
            const [a, b] = this.range(key);
            this.apply(a ? this.iso(a) : '', b ? this.iso(b) : '');
            this.open = false;
        },
        active(key) {
            const [a, b] = this.range(key);
            return this.f === (a ? this.iso(a) : '') && this.t === (b ? this.iso(b) : '');
        },
        get text() {
            if (this.active('today')) return '{{ __('Today') }}';
            if (!this.f && !this.t) return '{{ __('All time') }}';
            if (this.f && this.f === this.t) return this.fmt(this.f);
            if (this.f && this.t) return this.fmt(this.f) + ' – ' + this.fmt(this.t);
            return this.f ? '{{ __('From') }} ' + this.fmt(this.f) : '{{ __('Until') }} ' + this.fmt(this.t);
        },
    }">

    <button type="button" x-ref="btn" @click="toggle()" :aria-expanded="open"
        class="flex w-full items-center gap-2.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-left text-sm text-slate-900 ring-1 ring-slate-200 transition hover:ring-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10"
        :class="open && '!ring-2 !ring-indigo-500'">
        <i class="bi bi-calendar3 text-indigo-500"></i>
        <span class="flex-1 truncate font-medium" x-text="text"></span>
        <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform" :class="open && 'rotate-180'"></i>
    </button>

    <div x-ref="pop" popover="manual" wire:ignore.self @scroll.window.capture.passive="open && place()"
        @resize.window="open && place()"
        class="inset-auto m-0 max-h-[calc(100dvh-1rem)] w-[19.5rem] max-w-[92vw] space-y-3 overflow-y-auto rounded-2xl border-0 bg-white p-3 shadow-xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">

        {{-- Presets --}}
        <div class="flex flex-wrap gap-1.5">
            @foreach (['today' => __('Today'), 'yesterday' => __('Yesterday'), 'week' => __('This week'), 'month' => __('This month'), 'last7' => __('Last 7 days'), 'last30' => __('Last 30 days'), 'all' => __('All time')] as $key => $text)
                <button type="button" @click="preset('{{ $key }}')"
                    class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                    :class="active('{{ $key }}') ? 'bg-indigo-600 text-white' :
                        'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-white/15'">{{ $text }}</button>
            @endforeach
        </div>

        {{-- Calendar --}}
        <div class="border-t border-slate-100 pt-3 dark:border-white/10">
            <div class="mb-2 flex items-center gap-1">
                <button type="button" @click="shift(-12)" aria-label="{{ __('Previous year') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10"><i
                        class="bi bi-chevron-double-left text-xs"></i></button>
                <button type="button" @click="shift(-1)" aria-label="{{ __('Previous') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"><i
                        class="bi bi-chevron-left text-xs"></i></button>
                <p class="flex-1 text-center text-sm font-bold text-slate-900 dark:text-white" x-text="title"></p>
                <button type="button" @click="shift(1)" aria-label="{{ __('Next') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"><i
                        class="bi bi-chevron-right text-xs"></i></button>
                <button type="button" @click="shift(12)" aria-label="{{ __('Next year') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10"><i
                        class="bi bi-chevron-double-right text-xs"></i></button>
            </div>

            <div class="grid grid-cols-7 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                <template x-for="w in weekdays" :key="w"><span class="py-1"
                        x-text="w"></span></template>
            </div>
            <div class="grid grid-cols-7 gap-y-0.5" @mouseleave="hover = null">
                <template x-for="c in cells" :key="c.v">
                    <button type="button" @click="pickDay(c.v)" @mouseenter="pend && (hover = c.v)"
                        class="mx-auto flex h-9 w-full items-center justify-center rounded-lg text-sm tabular-nums transition"
                        :class="cls(c)" x-text="c.day"></button>
                </template>
            </div>

            <p class="mt-2 text-center text-xs text-slate-500 dark:text-slate-400">
                <span x-show="pend" x-cloak>{{ __('Now pick the end date') }}</span>
                <span x-show="!pend" x-text="f || t ? text : '{{ __('Pick a start date, then an end date') }}'"></span>
            </p>
        </div>
    </div>
</div>
