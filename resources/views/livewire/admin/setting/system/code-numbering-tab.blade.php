@php
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2
                   dark:focus-visible:ring-offset-slate-900 disabled:opacity-50';
    $btnSubtle = 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 ring-1 ring-slate-200/80 transition
                  hover:bg-slate-200/70 dark:bg-white/[0.06] dark:text-slate-200 dark:ring-white/10 dark:hover:bg-white/10';
@endphp

<div class="space-y-4">
    {{-- Top action bar: Expand All / Collapse All + Save --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="expandAll" class="{{ $btnSubtle }}">
                <i class="bi bi-arrows-expand"></i> {{ __('Expand all') }}
            </button>
            <button type="button" wire:click="collapseAll" class="{{ $btnSubtle }}">
                <i class="bi bi-arrows-collapse"></i> {{ __('Collapse all') }}
            </button>
        </div>

        <button type="button" wire:click="save" wire:loading.attr="disabled" class="{{ $btnPrimary }}">
            <i class="bi bi-check2-circle"></i> {{ __('Save code settings') }}
        </button>
    </div>

    @if ($errors->any())
        <div
            class="rounded-xl bg-rose-50 px-4 py-3 text-xs font-medium text-rose-600 ring-1 ring-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/20">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Document cards --}}
    <div class="space-y-3">
        @foreach ($rows as $type => $row)
            @php $isCollapsed = (bool) ($collapsed[$type] ?? false); @endphp

            <div wire:key="seq-{{ $type }}"
                class="overflow-hidden rounded-2xl bg-slate-50/70 ring-1 ring-slate-200/80 transition dark:bg-white/[0.02] dark:ring-white/10">

                {{-- Card Header (click to toggle collapse/expand) --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                    <button type="button" wire:click="toggleCollapse('{{ $type }}')"
                        class="flex min-w-0 flex-1 items-center gap-3 text-left">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-base text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <i class="bi {{ $row['icon'] }}"></i>
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                    {{ __($row['label']) }}
                                </span>
                                <span
                                    class="hidden rounded-md bg-white px-2 py-0.5 text-[11px] font-medium text-slate-500 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-white/10 sm:inline">
                                    {{ $this->humanFormat($row) }}
                                </span>
                            </div>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ __($row['desc']) }}
                            </p>
                        </div>
                    </button>

                    <div class="flex items-center gap-2.5">
                        <div class="text-right">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                {{ __('Next code') }}
                            </span>
                            <span
                                class="inline-block rounded-lg bg-indigo-50 px-2.5 py-1 font-mono text-xs font-bold text-indigo-600 ring-1 ring-indigo-500/20 dark:bg-indigo-500/15 dark:text-indigo-300">
                                {{ $this->previewCode($row) }}
                            </span>
                        </div>

                        <button type="button" wire:click="toggleCollapse('{{ $type }}')"
                            aria-label="{{ $isCollapsed ? __('Expand') : __('Collapse') }}"
                            class="rounded-xl p-2 text-slate-400 transition hover:bg-white hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                            <i class="bi {{ $isCollapsed ? 'bi-chevron-down' : 'bi-chevron-up' }}"></i>
                        </button>
                    </div>
                </div>

                @unless ($isCollapsed)
                    <div
                        class="space-y-4 border-t border-slate-200/70 bg-white/60 p-4 dark:border-white/10 dark:bg-slate-950/30 sm:p-5">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                            <div>
                                <label class="{{ $label }}">{{ __('Prefix (Short code)') }}</label>
                                <input type="text" wire:model.live="rows.{{ $type }}.prefix"
                                    placeholder="{{ $row['default_prefix'] }}"
                                    class="{{ $input }} uppercase font-semibold">
                                <span class="mt-1 block text-[11px] text-slate-400">
                                    {{ __('Example: TK, INV, PO') }}
                                </span>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="{{ $label }}">{{ __('Number format') }}</label>
                                <input type="text" wire:model.live="rows.{{ $type }}.pattern"
                                    placeholder="{PREFIX}-{YEAR}-{SEQ:4}" class="{{ $input }} font-mono">

                                {{-- Easy format presets --}}
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-medium text-slate-400">{{ __('Quick style:') }}</span>
                                    <button type="button"
                                        wire:click="applyStyle('{{ $type }}', '{PREFIX}-{YEAR}-{SEQ:4}')"
                                        class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-700 transition-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-indigo-300">
                                        {{ __('Prefix + Year + 0001') }}
                                    </button>
                                    <button type="button"
                                        wire:click="applyStyle('{{ $type }}', '{PREFIX}-{YY}{MONTH}-{SEQ:4}')"
                                        class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-700 transition-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-indigo-300">
                                        {{ __('Prefix + YYMM + 0001') }}
                                    </button>
                                    <button type="button"
                                        wire:click="applyStyle('{{ $type }}', '{PREFIX}-{SEQ:4}')"
                                        class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-700 transition-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-indigo-300">
                                        {{ __('Prefix + 0001') }}
                                    </button>
                                </div>

                                {{-- Clickable parts to build custom format without memorizing syntax --}}
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-medium text-slate-400">{{ __('Add part:') }}</span>
                                    @foreach (['{PREFIX}' => __('Prefix'), '{YEAR}' => __('Year'), '{MONTH}' => __('Month'), '{SEQ:4}' => __('Number')] as $token => $partLabel)
                                        <button type="button"
                                            wire:click="appendToken('{{ $type }}', '{{ $token }}')"
                                            class="rounded-md bg-indigo-50/80 px-2 py-0.5 text-[11px] font-semibold text-indigo-600 transition   dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25">
                                            + {{ $partLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="{{ $label }}">{{ __('Reset counter') }}</label>
                                <select wire:model.live="rows.{{ $type }}.reset_period"
                                    class="{{ $input }}">
                                    <option value="never">{{ __('Never (keep running)') }}</option>
                                    <option value="yearly">{{ __('Every year') }}</option>
                                    <option value="monthly">{{ __('Every month') }}</option>
                                </select>
                                <span class="mt-1 block text-[11px] text-slate-400">
                                    {{ __('Start back at 1 on new period') }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="{{ $label }}">{{ __('Last used #') }}</label>
                                    <input type="number" min="0"
                                        wire:model.live="rows.{{ $type }}.last_number"
                                        class="{{ $input }} tabular-nums">
                                    <span class="mt-1 block text-[11px] text-slate-400">
                                        {{ __('0 = starts at 1') }}
                                    </span>
                                </div>
                                <div>
                                    <label class="{{ $label }}">{{ __('Zero digits') }}</label>
                                    <input type="number" min="1" max="10"
                                        wire:model.live="rows.{{ $type }}.pad_length"
                                        class="{{ $input }} tabular-nums">
                                    <span class="mt-1 block text-[11px] text-slate-400">
                                        {{ __('4 = 0001') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
        @endforeach
    </div>
</div>
