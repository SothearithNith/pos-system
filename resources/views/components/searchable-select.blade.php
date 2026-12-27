@props([
    'allLabel' => null,
    'options' => [],
    'valueKey' => 'id',
    'labelKey' => 'name_en',
    'subLabelKey' => null,
    'placeholder' => __('Select an option'),
    'searchPlaceholder' => __('Search…'),
    'emptyText' => __('No results found'),
    'disabled' => false,
    'clearable' => true,
])

@php
    $items = collect($options)
        ->map(
            fn($item) => [
                'value' => (string) data_get($item, $valueKey),
                'label' => (string) data_get($item, $labelKey),
                'sub' => $subLabelKey ? (string) data_get($item, $subLabelKey) : '',
            ],
        )
        ->values()
        ->all();
@endphp

<div x-data="{
    open: false,
    search: '',
    value: @entangle($attributes->wire('model')),
    items: @js($items),
    style: '',
    get filtered() {
        const q = this.search.trim().toLowerCase();
        if (!q) return this.items;
        return this.items.filter(i =>
            i.label.toLowerCase().includes(q) ||
            (i.sub && i.sub.toLowerCase().includes(q))
        );
    },
    get selectedLabel() {
        const found = this.items.find(i => i.value === String(this.value ?? ''));
        return found ? found.label : '';
    },
    position() {
        const rect = this.$refs.trigger.getBoundingClientRect();
        const width = Math.max(rect.width, 260); // minimum dropdown width in px
        const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
        const spaceBelow = window.innerHeight - rect.bottom;
        const dropUp = spaceBelow < 260 && rect.top > spaceBelow;
        const vertical = dropUp ?
            `bottom:${window.innerHeight - rect.top + 6}px;` :
            `top:${rect.bottom + 6}px;`;

        this.style = `position:fixed; left:${left}px; ${vertical} width:${width}px; z-index:9999;`;
    },
    toggle() {
        if (@js($disabled)) return;
        this.open = !this.open;
        if (this.open) {
            this.position();
            this.$nextTick(() => this.$refs.searchInput?.focus());
        }
    },
    choose(val) {
        this.value = val;
        this.open = false;
        this.search = '';
    },
    clear() {
        this.value = '';
        this.search = '';
    }
}" x-effect="items = @js($items)" @resize.window="if (open) position()"
    @scroll.window.capture="if (open) position()" @keydown.escape.window="open = false" class="relative">
    {{-- Trigger button --}}
    <button x-ref="trigger" type="button" @click="toggle()" @disabled($disabled)
        class="flex w-full items-center justify-between gap-2 rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-left text-sm ring-1 ring-slate-200/80 transition
               focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60
               dark:bg-slate-800/60 dark:ring-white/10 dark:focus:bg-slate-800">
        <span class="truncate"
            :class="selectedLabel ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'"
            x-text="selectedLabel || @js($placeholder)"></span>

        <span class="flex shrink-0 items-center gap-1.5 text-slate-400">
            @if ($clearable)
                <span x-show="value !== '' && value !== null && !@js($disabled)" x-cloak
                    @click.stop="clear()"
                    class="rounded p-0.5 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                    <i class="bi bi-x text-sm"></i>
                </span>
            @endif
            <i class="bi bi-chevron-down text-xs transition-transform duration-150" :class="open && 'rotate-180'"></i>
        </span>
    </button>

    {{-- Teleported dropdown (floats above modals, never clipped) --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak :style="style"
            @click.outside="if (!$refs.trigger.contains($event.target)) open = false"
            x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
            class="overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/15">
            {{-- Search input --}}
            <div class="border-b border-slate-100 p-2 dark:border-white/10">
                <div class="relative">
                    <i
                        class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input x-ref="searchInput" x-model="search" type="search" placeholder="{{ $searchPlaceholder }}"
                        class="w-full rounded-lg border-0 bg-slate-50 py-1.5 pl-8 pr-2.5 text-xs text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400   focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10">
                </div>
            </div>

            {{-- Options list --}}
            <ul class="max-h-56 overflow-y-auto py-1 text-sm">
                <template x-for="item in filtered" :key="item.value">
                    <li>
                        <button type="button" @click="choose(item.value)"
                            class="flex w-full items-center justify-between gap-2 px-3.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/10"
                            :class="String(value ?? '') === item.value ?
                                'bg-indigo-50/70 font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' :
                                'text-slate-700 dark:text-slate-200'">
                            <span class="min-w-0 flex-1 truncate">
                                <span x-text="item.label"></span>
                                <span x-show="item.sub" class="ml-1.5 text-xs text-slate-400" x-text="item.sub"></span>
                            </span>
                            <i x-show="String(value ?? '') === item.value"
                                class="bi bi-check-lg shrink-0 text-indigo-600 dark:text-indigo-400"></i>
                        </button>
                    </li>
                </template>

                <li x-show="filtered.length === 0" class="px-3.5 py-4 text-center text-xs text-slate-400">
                    {{ $emptyText }}
                </li>
                @if ($allLabel)
                    <li>
                        <button type="button" @click="choose('')"
                            class="flex w-full items-center justify-between gap-2 px-3.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/10"
                            :class="!value ?
                                'bg-indigo-50/70 font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' :
                                'text-slate-700 dark:text-slate-200'">
                            <span>{{ $allLabel }}</span>
                            <i x-show="!value" class="bi bi-check-lg shrink-0 text-indigo-600 dark:text-indigo-400"></i>
                        </button>
                    </li>
                @endif
            </ul>
        </div>
    </template>
</div>
