 @props([
     'min' => null,
     'max' => null,
     'placeholder' => __('Select date'),
 ])

 <div class="relative" x-data="{
     open: false,
     mode: 'calendar',
     value: $wire.entangle('{{ $attributes->wire('model')->value() }}').live,
     view: new Date(),

     min: @js($min),
     max: @js($max),

     get year() {
         return this.view.getFullYear();
     },

     get month() {
         return this.view.getMonth();
     },

     get yearStart() {
         return Math.floor(this.year / 12) * 12;
     },

     get yearEnd() {
         return this.yearStart + 11;
     },

     get yearTitle() {
         return `${this.yearStart} – ${this.yearEnd}`;
     },

     get months() {
         return Array.from({ length: 12 }, (_, i) => ({
             value: i,
             label: new Date(2024, i, 1).toLocaleDateString(
                 undefined, { month: 'short' }
             ),
             full: new Date(2024, i, 1).toLocaleDateString(
                 undefined, { month: 'long' }
             )
         }));
     },

     get years() {
         return Array.from({ length: 12 },
             (_, i) => this.yearStart + i
         );
     },

     get title() {
         return this.view.toLocaleDateString(undefined, {
             month: 'long',
             year: 'numeric'
         });
     },

     get weekdays() {
         return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
     },

     iso(d) {
         const p = n => String(n).padStart(2, '0');
         return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
     },

     parse(v) {
         return new Date(v + 'T00:00:00');
     },

     fmt(v) {
         if (!v) return '';
         return this.parse(v).toLocaleDateString(undefined, {
             day: '2-digit',
             month: 'short',
             year: 'numeric'
         });
     },

     get text() {
         return this.value ? this.fmt(this.value) : @js($placeholder);
     },

     init() {
         this.$watch('open', isOpen => {
             const pop = this.$refs.pop;

             if (!isOpen) {
                 pop.hidePopover();
                 this.mode = 'calendar';
                 return;
             }

             pop.showPopover();
             this.place();
             this.$nextTick(() => this.place());
         });

         this.$watch('value', value => {
             if (value) {
                 const d = this.parse(value);
                 this.view = new Date(d.getFullYear(), d.getMonth(), 1);
             }
         });
     },

     place() {
         const b = this.$refs.btn.getBoundingClientRect();
         const pop = this.$refs.pop;
         const w = pop.offsetWidth;
         const h = pop.offsetHeight;
         const gap = 8;

         const vw = document.documentElement.clientWidth;
         const vh = window.innerHeight;

         let top = b.bottom + gap;

         if (top + h > vh - gap && b.top - gap - h >= gap) {
             top = b.top - gap - h;
         }

         pop.style.left = Math.max(
             gap,
             Math.min(b.right - w, vw - w - gap)
         ) + 'px';

         pop.style.top = Math.max(
             gap,
             Math.min(top, vh - h - gap)
         ) + 'px';
     },

     toggle() {
         this.open = !this.open;

         if (!this.open) return;

         this.mode = 'calendar';

         const d = this.value ?
             this.parse(this.value) :
             new Date();

         this.view = new Date(d.getFullYear(), d.getMonth(), 1);
     },

     shiftMonth(n) {
         this.view = new Date(this.year, this.month + n, 1);
     },

     shiftYearGroup(n) {
         this.view = new Date(this.yearStart + (n * 12), this.month, 1);
     },

     selectMonth(m) {
         this.view = new Date(this.year, m, 1);
         this.mode = 'calendar';
     },

     selectYear(y) {
         this.view = new Date(y, this.month, 1);
         this.mode = 'calendar';
     },

     get cells() {
         const y = this.year;
         const m = this.month;

         const first = new Date(y, m, 1);
         const offset = (first.getDay() + 6) % 7;

         const start = new Date(y, m, 1 - offset);
         const count = Math.ceil(
             (offset + new Date(y, m + 1, 0).getDate()) / 7
         ) * 7;

         const today = this.iso(new Date());

         return Array.from({ length: count }, (_, i) => {
             const d = new Date(
                 start.getFullYear(),
                 start.getMonth(),
                 start.getDate() + i
             );

             const v = this.iso(d);

             return {
                 v,
                 day: d.getDate(),
                 out: d.getMonth() !== m,
                 today: v === today,
                 selected: v === this.value,
                 disabled: (this.min && v < this.min) ||
                     (this.max && v > this.max)
             };
         });
     },

     cls(c) {
         if (c.selected) {
             return 'bg-indigo-600 text-white font-semibold shadow-sm shadow-indigo-600/20';
         }

         if (c.disabled) {
             return 'cursor-not-allowed text-slate-200 dark:text-slate-700';
         }

         return (
             (c.out ?
                 'text-slate-300 dark:text-slate-600 ' :
                 'text-slate-700 dark:text-slate-200 '
             ) +
             'hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/15 dark:hover:text-indigo-300' +
             (c.today ?
                 ' ring-1 ring-inset ring-indigo-400' :
                 '')
         );
     },

     pickDay(c) {
         if (c.disabled) return;

         this.value = c.v;
         this.open = false;
     },

     today() {
         const d = new Date();
         const v = this.iso(d);

         if (
             (this.min && v < this.min) ||
             (this.max && v > this.max)
         ) return;

         this.value = v;
         this.view = new Date(d.getFullYear(), d.getMonth(), 1);
         this.open = false;
     },

     clear() {
         this.value = '';
         this.open = false;
     },

     isMonthDisabled(m) {
         const first = this.iso(new Date(this.year, m, 1));
         const last = this.iso(new Date(this.year, m + 1, 0));

         return (this.min && last < this.min) ||
             (this.max && first > this.max);
     },

     isYearDisabled(y) {
         return (this.min && y < Number(this.min.substring(0, 4))) ||
             (this.max && y > Number(this.max.substring(0, 4)));
     }
 }" @click.outside="open = false" @keydown.escape="open = false">
     {{-- Trigger --}}
     <button type="button" x-ref="btn" @click="toggle()" :aria-expanded="open"
         class="flex w-full items-center gap-2.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-left text-sm text-slate-900 ring-1 ring-slate-200 transition hover:ring-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10"
         :class="open && '!ring-2 !ring-indigo-500'">
         <i class="bi bi-calendar3 text-indigo-500"></i>

         <span class="flex-1 truncate font-medium" :class="!value && 'text-slate-400 dark:text-slate-500'"
             x-text="text"></span>

         <template x-if="value">
             <span @click.stop="clear()"
                 class="flex h-6 w-6 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-200 hover:text-rose-500 dark:hover:bg-white/10"
                 title="{{ __('Clear date') }}">
                 <i class="bi bi-x text-sm"></i>
             </span>
         </template>

         <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform" :class="open && 'rotate-180'"></i>
     </button>

     {{-- Popup --}}
     <div x-ref="pop" popover="manual" wire:ignore @scroll.window.capture.passive="open && place()"
         @resize.window="open && place()"
         class="inset-auto m-0 w-[19.5rem] max-w-[92vw] overflow-hidden rounded-2xl border-0 bg-white shadow-xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
         {{-- Header --}}
         <div class="border-b border-slate-100 px-4 py-3 dark:border-white/10">
             <div class="flex items-center justify-between">
                 <div>
                     <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">
                         {{ __('Select date') }}
                     </p>

                     <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white"
                         x-text="value ? fmt(value) : @js($placeholder)"></p>
                 </div>

                 <button type="button" @click="today()"
                     class="rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">
                     {{ __('Today') }}
                 </button>
             </div>
         </div>

         <div class="p-3">
             {{-- Calendar mode --}}
             <div x-show="mode === 'calendar'" x-cloak>
                 {{-- Month / Year selector --}}
                 <div class="mb-3 flex items-center justify-between">
                     <div class="flex items-center gap-1">
                         <button type="button" @click="mode = 'months'"
                             class="group flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm font-bold text-slate-900 transition hover:bg-slate-100 dark:text-white dark:hover:bg-white/10">
                             <span x-text="view.toLocaleDateString(undefined, { month: 'long' })"></span>
                             <i class="bi bi-chevron-down text-[10px] text-slate-400"></i>
                         </button>

                         <button type="button" @click="mode = 'years'"
                             class="group flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm font-bold text-indigo-600 transition hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10">
                             <span x-text="year"></span>
                             <i class="bi bi-chevron-down text-[10px] text-indigo-400"></i>
                         </button>
                     </div>

                     <div class="flex items-center gap-1">
                         <button type="button" @click="shiftMonth(-1)" aria-label="{{ __('Previous month') }}"
                             class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                             <i class="bi bi-chevron-left text-sm"></i>
                         </button>

                         <button type="button" @click="shiftMonth(1)" aria-label="{{ __('Next month') }}"
                             class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                             <i class="bi bi-chevron-right text-sm"></i>
                         </button>
                     </div>
                 </div>

                 {{-- Weekdays --}}
                 <div class="mb-1 grid grid-cols-7 text-center">
                     <template x-for="w in weekdays" :key="w">
                         <span class="py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400"
                             x-text="w"></span>
                     </template>
                 </div>

                 {{-- Days --}}
                 <div class="grid grid-cols-7 gap-y-1">
                     <template x-for="c in cells" :key="c.v">
                         <button type="button" @click="pickDay(c)" :disabled="c.disabled" :class="cls(c)"
                             class="mx-auto flex h-9 w-full max-w-[38px] items-center justify-center rounded-xl text-sm tabular-nums transition"
                             x-text="c.day"></button>
                     </template>
                 </div>
             </div>

             {{-- Month selection --}}
             <div x-show="mode === 'months'" x-cloak>
                 <div class="mb-3 flex items-center justify-between">
                     <div>
                         <p class="text-xs font-medium text-slate-400">
                             {{ __('Select month') }}
                         </p>
                         <p class="text-lg font-bold text-slate-900 dark:text-white" x-text="year"></p>
                     </div>

                     <button type="button" @click="mode = 'calendar'"
                         class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10">
                         <i class="bi bi-x-lg text-sm"></i>
                     </button>
                 </div>

                 <div class="grid grid-cols-3 gap-2">
                     <template x-for="m in months" :key="m.value">
                         <button type="button" @click="selectMonth(m.value)" :disabled="isMonthDisabled(m.value)"
                             class="rounded-xl px-2 py-3 text-sm font-medium transition"
                             :class="isMonthDisabled(m.value) ?
                                 'cursor-not-allowed text-slate-300 dark:text-slate-700' :
                                 month === m.value ?
                                 'bg-indigo-600 text-white shadow-sm' :
                                 'bg-slate-50 text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300'"
                             x-text="m.full"></button>
                     </template>
                 </div>
             </div>

             {{-- Year selection --}}
             <div x-show="mode === 'years'" x-cloak>
                 <div class="mb-3 flex items-center justify-between">
                     <div>
                         <p class="text-xs font-medium text-slate-400">
                             {{ __('Select year') }}
                         </p>
                         <p class="text-lg font-bold text-slate-900 dark:text-white" x-text="yearTitle"></p>
                     </div>

                     <div class="flex items-center gap-1">
                         <button type="button" @click="shiftYearGroup(-1)" aria-label="{{ __('Previous years') }}"
                             class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                             <i class="bi bi-chevron-left text-sm"></i>
                         </button>

                         <button type="button" @click="shiftYearGroup(1)" aria-label="{{ __('Next years') }}"
                             class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                             <i class="bi bi-chevron-right text-sm"></i>
                         </button>

                         <button type="button" @click="mode = 'calendar'"
                             class="ml-1 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10">
                             <i class="bi bi-x-lg text-sm"></i>
                         </button>
                     </div>
                 </div>

                 <div class="grid grid-cols-3 gap-2">
                     <template x-for="y in years" :key="y">
                         <button type="button" @click="selectYear(y)" :disabled="isYearDisabled(y)"
                             class="rounded-xl px-2 py-3 text-sm font-semibold tabular-nums transition"
                             :class="isYearDisabled(y) ?
                                 'cursor-not-allowed text-slate-300 dark:text-slate-700' :
                                 year === y ?
                                 'bg-indigo-600 text-white shadow-sm' :
                                 'bg-slate-50 text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300'"
                             x-text="y"></button>
                     </template>
                 </div>
             </div>
         </div>

         {{-- Footer --}}
         <div
             class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-white/10 dark:bg-white/[0.02]">
             <span class="text-xs text-slate-500 dark:text-slate-400">
                 <span x-show="value" x-text="fmt(value)"></span>
                 <span x-show="!value">
                     {{ __('No date selected') }}
                 </span>
             </span>

             <button type="button" @click="clear()"
                 class="text-xs font-semibold text-rose-500 transition hover:text-rose-600">
                 {{ __('Clear date') }}
             </button>
         </div>
     </div>
 </div>
