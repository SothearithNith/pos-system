@php
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $btn =
        'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition active:scale-[.99] disabled:cursor-wait disabled:opacity-60 ';
    $primary =
        $btn .
        'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25 hover:brightness-110';
    $success =
        $btn .
        'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25 hover:brightness-110';
    $plain =
        $btn .
        'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $chip =
        'inline-flex min-w-[2.75rem] items-center justify-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold tabular-nums ';
    $green = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300';
    $blue = 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300';
    $red = 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300';
    $muted = 'text-slate-500 dark:text-slate-400';
    $strong = 'text-slate-900 dark:text-white';
    $gray = 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300';
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    $cols = 'lg:grid-cols-[2.75rem_minmax(0,1fr)_5rem_13rem_6rem]';

    $signed = fn($v) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v));

    $thumb = function (?string $url, string $name) {
        $box = 'flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl';
        if (!$url) {
            return '<span class="' .
                $box .
                ' bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">' .
                e(mb_strtoupper(mb_substr($name ?: '?', 0, 2))) .
                '</span>';
        }
        $data = \Illuminate\Support\Js::from(['src' => $url, 'name' => $name]);

        return '<button type="button" tabindex="-1" aria-label="' .
            e(__('Preview image')) .
            '" @click="preview = ' .
            $data .
            '" class="group relative ' .
            $box .
            ' ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10"><img src="' .
            e($url) .
            '" alt="" loading="lazy" class="h-full w-full object-cover"><span class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i class="bi bi-arrows-fullscreen text-xs"></i></span></button>';
    };

    $check = $stockCheck;
    $counting = $check->status === 'counting';
    $editable = in_array($check->status, ['draft', 'counting'], true);
    $s = $this->stats;
    $rows = $this->pageLines;
    $groups = $this->groupStats;
    $hasNext = $page < $this->lastPage();

    $tiles = $counting
        ? [
            ['all', __('All items'), number_format($s['total']), 'bi-grid', $blue],
            [
                'pending',
                __('Not counted'),
                number_format($s['pending']),
                'bi-hourglass-split',
                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
            ],
            ['matched', __('Matching'), number_format($s['matched']), 'bi-check2-circle', $green],
            ['diff', __('Differences'), number_format($s['diff']), 'bi-exclamation-diamond', $red],
        ]
        : [
            [
                null,
                $check->status === 'completed' ? __('Items adjusted') : __('Saved counts'),
                number_format($s['total']),
                'bi-boxes',
                $gray,
            ],
            [null, __('Stock added'), $signed($s['plus']), 'bi-arrow-down-circle', $blue],
            [null, __('Stock removed'), $signed($s['minus']), 'bi-arrow-up-circle', $red],
            [null, __('Net change'), $signed($s['net']), 'bi-plus-slash-minus', $green],
        ];
@endphp

<div class="space-y-6" data-stock-check data-counting="{{ $counting ? 1 : 0 }}" data-total="{{ $s['total'] }}"
    data-has-next="{{ $hasNext ? 1 : 0 }}" x-data="{
        preview: null,
        dirty: false,
        root() { return document.querySelector('[data-stock-check]') },
        get total() { return Number(this.root()?.dataset.total || 0) },
        get counted() {
            return Object.values(this.$wire.entries || {}).filter(e => e?.qty !== null && e?.qty !== undefined && e?.qty !== '').length;
        },
        get percent() { return this.total ? Math.min(100, Math.floor(this.counted / this.total * 100)) : 0 },
        inputs() { return [...document.querySelectorAll('[data-count-input]')] },
        focusInput(el) {
            if (el) {
                el.focus();
                el.select()
            }
        },
        move(el, by) { this.focusInput(this.inputs()[this.inputs().indexOf(el) + by]) },
        next(el) {
            const n = this.inputs()[this.inputs().indexOf(el) + 1];
            if (n) return this.focusInput(n);
            if (this.$wire.search) {
                this.$wire.set('search', '').then(() => document.querySelector('[data-search]')?.focus());
            } else if (this.root()?.dataset.hasNext === '1') {
                this.$wire.nextPage().then(() => this.$nextTick(() => this.focusInput(this.inputs()[0])));
            }
        },
    }" x-init="window.__scCleanup?.();
    window.__scSkipGuard = false;
    const beforeUnload = e => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = ''
        }
    };
    const onNavigate = e => {
        if (window.__scSkipGuard || !dirty || !root()) return;
        e.preventDefault();
        $wire.askLeave(String(e.detail.url));
    };
    const timer = setInterval(() => {
        if (dirty && !document.hidden && root()?.dataset.counting === '1') $wire.autosave();
    }, 60000);
    window.addEventListener('beforeunload', beforeUnload);
    document.addEventListener('livewire:navigate', onNavigate);
    window.__scCleanup = () => {
        window.removeEventListener('beforeunload', beforeUnload);
        document.removeEventListener('livewire:navigate', onNavigate);
        clearInterval(timer);
    };
    $wire.$watch('page', () => $nextTick(() => $refs.list?.scrollIntoView({ behavior: 'smooth' })));"
    @input="if ($event.target.closest('[data-entry]')) dirty = true" @counts-saved.window="dirty = false"
    @counts-dirty.window="dirty = true"
    @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 's' && root()?.dataset.counting === '1') { $event.preventDefault(); $wire.save() }">

    <div wire:loading.flex wire:target="complete,saveAndExit" role="status" aria-live="polite"
        class="fixed inset-0 z-[10000] cursor-wait items-center justify-center bg-slate-900/40 backdrop-blur-[2px]">
        <div class="{{ $card }} flex items-center gap-3 px-6 py-4 text-sm font-semibold {{ $strong }}">
            <span class="h-6 w-6 animate-spin rounded-full border-[3px] border-indigo-600 border-t-transparent"></span>
            {{ __('Processing…') }}
        </div>
    </div>

    <a href="{{ route('admin.stock-checks') }}" wire:navigate class="{{ $plain }} !px-3 !py-1.5 !text-xs">
        <i class="bi bi-arrow-left"></i> {{ __('All stock checks') }}
    </a>

    <div class="{{ $card }} overflow-hidden">
        <div
            class="flex flex-wrap items-center gap-4 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-5 py-4 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
            @if ($counting)
                <div class="relative h-16 w-16 shrink-0">
                    <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90" fill="none" stroke-width="3.5">
                        <circle cx="18" cy="18" r="16" class="stroke-slate-100 dark:stroke-white/10" />
                        <circle cx="18" cy="18" r="16" pathLength="100" stroke-linecap="round"
                            class="stroke-indigo-500 transition-all" :stroke-dasharray="`${percent} 100`" />
                    </svg>
                    <span
                        class="absolute inset-0 flex items-center justify-center text-xs font-bold {{ $strong }}"
                        x-text="percent + '%'"></span>
                </div>
            @else
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                    <i class="bi bi-clipboard-check"></i>
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-xl font-bold {{ $strong }}">{{ $check->check_no }}</h1>
                    @include('livewire.admin.inventory.partials.status-badge', [
                        'status' => $check->status,
                    ])
                </div>
                <p class="mt-1 text-xs {{ $muted }}">
                    <i class="bi bi-geo-alt"></i> {{ $check->location?->name_en ?? '—' }}
                    · {{ __('Created') }} {{ $check->created_at?->format('d M Y H:i') }}
                    @if ($check->completed_at)
                        · {{ __('Completed') }} {{ $check->completed_at->format('d M Y H:i') }}
                    @endif
                </p>
            </div>
            @if ($editable)
                <button type="button" wire:click="askCancel" wire:loading.attr="disabled" class="{{ $plain }}">
                    <i class="bi bi-x-circle"></i> {{ __('Cancel check') }}
                </button>
            @endif
        </div>

        <div class="border-t border-slate-100 px-5 py-3 dark:border-white/10">
            @if ($editingNote)
                <form wire:submit="saveNote" class="flex flex-col gap-2 sm:flex-row">
                    <input type="text" wire:model="headerNote" maxlength="1000" class="{{ $input }}"
                        autofocus>
                    <button type="submit" class="{{ $primary }}">{{ __('Save') }}</button>
                    <button type="button" wire:click="$set('editingNote', false)"
                        class="{{ $plain }}">{{ __('Cancel') }}</button>
                </form>
            @else
                <div class="flex items-center gap-2 text-sm {{ $muted }}">
                    <i class="bi bi-sticky text-amber-500"></i>
                    <span class="flex-1">{{ $check->note ?: __('No note') }}</span>
                    @if ($editable)
                        <button type="button" wire:click="$set('editingNote', true)"
                            class="font-semibold text-indigo-600 dark:text-indigo-300">{{ __('Edit') }}</button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($check->status === 'draft')
        <div class="{{ $card }} flex flex-col items-center px-6 py-20 text-center">
            <span
                class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                <i class="bi bi-box-seam"></i>
            </span>
            <p class="mt-4 font-semibold {{ $strong }}">
                {{ $this->stockCount ? __('Ready to count') : __('Nothing to count yet') }}</p>
            @if ($this->stockCount)
                <p class="mt-1 text-sm {{ $muted }}">
                    {{ __(':n items at this location', ['n' => number_format($this->stockCount)]) }}</p>
                <button type="button" wire:click="askStart" wire:loading.attr="disabled"
                    class="{{ $primary }} mt-5">
                    <i class="bi bi-play-fill"></i> {{ __('Start counting') }}
                </button>
            @endif
        </div>
    @else
        {{-- Summary tiles --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($tiles as [$key, $label, $value, $icon, $tone])
                <button type="button" wire:key="tile-{{ $loop->index }}"
                    @if ($key) wire:click="$set('filter', '{{ $key }}')" @else disabled @endif
                    class="{{ $card }} flex items-center gap-3.5 p-4 text-left transition {{ $key && $filter === $key ? '!ring-2 !ring-indigo-500' : '' }}">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tone }}">
                        <i class="bi {{ $icon }}"></i>
                    </span>
                    <span class="min-w-0">
                        <span
                            class="block truncate text-2xl font-bold leading-none tabular-nums {{ $strong }}">{{ $value }}</span>
                        <span
                            class="mt-1 block truncate text-xs font-medium {{ $muted }}">{{ $label }}</span>
                    </span>
                </button>
            @endforeach
        </div>

        <div x-ref="list" class="scroll-mt-4 space-y-3">
            <div class="{{ $card }} flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <i
                        class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" data-search wire:model.live.debounce.300ms="search"
                        @if ($counting) @keydown.enter.prevent="$wire.set('search', $el.value).then(() => $nextTick(() => focusInput(inputs()[0])))" @endif
                        class="{{ $input }} pl-10 pr-10"
                        placeholder="{{ __('Scan barcode or search product, SKU, color, size…') }}">
                    <span wire:loading wire:target="search"
                        class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
                </div>

                <div class="sm:w-64">
                  <x-searchable-select wire:model.live="category" :options="$this->categories" subLabelKey="name_alt"
    :placeholder="__('All categories')" />
                </div>
                @if ($counting && $s['pending'] > 0)
                    <button type="button" wire:click="askMatch" wire:loading.attr="disabled"
                        class="{{ $plain }}">
                        <i class="bi bi-check2-all"></i> {{ __('Mark uncounted as matching') }}
                    </button>
                @endif
            </div>
            @if ($counting)
                <p class="text-xs {{ $muted }}">
                    {{ __('Enter: next · =: same as system · ↑↓: move · Ctrl+S: save · Autosaves every minute') }}</p>
            @endif

            <div class="space-y-3 transition-opacity" wire:loading.class="opacity-50"
                wire:target="search,filter,gotoPage,nextPage,previousPage,perPage,showAll">
                @forelse ($rows->groupBy('product_id') as $pid => $items)
                    @php
                        $first = $items->first();
                        $g = $groups[$pid];
                    @endphp
                    <section wire:key="group-{{ $pid }}" class="{{ $card }} overflow-hidden">
                        <header
                            class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-white/10 dark:bg-white/[0.02]">
                            {!! $thumb($first['product_image'], $first['name']) !!}
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-sm font-bold {{ $strong }}">{{ $first['name'] }}</h3>
                                <p class="truncate text-xs {{ $muted }}">{{ $first['name_kh'] }}</p>
                            </div>
                            @if ($counting)
                                <span
                                    class="{{ $chip }} {{ $g['counted'] === $g['total'] ? $green : $gray }}">{{ $g['counted'] }}/{{ $g['total'] }}</span>
                            @endif
                        </header>

                        <div class="space-y-2 p-3">
                            @foreach ($items as $line)
                                @php
                                    $id = $line['variant_id'];
                                    $title = trim($line['name'] . ' · ' . $line['meta'], ' ·');
                                @endphp
                                <div wire:key="line-{{ $id }}"
                                    class="grid grid-cols-[2.75rem_minmax(0,1fr)] items-center gap-x-4 gap-y-2 rounded-2xl border-l-4 border-transparent bg-slate-50 p-3 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10 {{ $cols }}"
                                    @if ($counting) data-entry
                                        x-data="{
                                            sys: {{ $line['system_qty'] }},
                                            noteOpen: {{ filled($entries[$id]['note'] ?? null) ? 'true' : 'false' }},
                                            get c() {
                                                const v = this.$wire.entries?.['{{ $id }}']?.qty;
                                                return v === null || v === undefined || v === '' ? null : Number(v);
                                            },
                                            get d() { return this.c === null ? null : this.c - this.sys },
                                            set(v) {
                                                this.$refs.qty.value = v;
                                                this.$refs.qty.dispatchEvent(new Event('input', { bubbles: true }));
                                                this.$dispatch('counts-dirty');
                                            },
                                            step(by) { this.set(Math.max(0, (this.c ?? this.sys) + by)) },
                                            fill() { this.set(this.sys); this.next(this.$refs.qty) },
                                        }"
                                        :class="d === null ? '' : (d === 0 ? '!border-emerald-400' : '!border-amber-400 !bg-amber-50/60 dark:!bg-amber-500/5')" @endif>
                                    {!! $thumb($line['image'], $title) !!}

                                    <div class="min-w-0">
                                        <p
                                            class="flex items-center gap-1.5 text-sm font-semibold {{ $strong }}">
                                            @if ($line['color_code'])
                                                <span class="h-3 w-3 rounded-full ring-1 ring-slate-300"
                                                    style="background-color: {{ $line['color_code'] }}"></span>
                                            @endif
                                            <span class="truncate">{{ $line['meta'] ?: __('Standard') }}</span>
                                            @if ($counting)
                                                <button type="button" tabindex="-1"
                                                    aria-label="{{ __('Add a note') }}" @click="noteOpen = !noteOpen"
                                                    class="text-slate-300 hover:text-amber-500"><i
                                                        class="bi bi-sticky"></i></button>
                                            @endif
                                        </p>
                                        <p class="truncate font-mono text-[11px] {{ $muted }}">
                                            {{ $line['sku'] }} {{ $line['barcode'] ? '· ' . $line['barcode'] : '' }}
                                        </p>
                                        @if ($counting)
                                            <input x-show="noteOpen" x-cloak type="text" maxlength="255"
                                                wire:model="entries.{{ $id }}.note"
                                                placeholder="{{ __('Note, e.g. 2 damaged') }}"
                                                class="{{ $input }} mt-2 !py-1.5 !text-xs">
                                        @elseif ($line['note'])
                                            <p class="mt-1 text-xs {{ $muted }}"><i
                                                    class="bi bi-sticky text-amber-500"></i> {{ $line['note'] }}</p>
                                        @endif
                                    </div>

                                    <p
                                        class="col-span-2 text-sm font-semibold tabular-nums lg:col-span-1 lg:text-right {{ $muted }}">
                                        <span class="text-xs">{{ __('System') }}:</span>
                                        {{ number_format($line['system_qty']) }}
                                    </p>

                                    @if ($counting)
                                        <div class="col-span-2 lg:col-span-1">
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button" tabindex="-1" @click="step(-1)"
                                                    aria-label="{{ __('Less') }}"
                                                    class="{{ $plain }} h-10 w-10 !px-0">−</button>
                                                <input type="number" min="0" step="1"
                                                    inputmode="numeric" data-count-input x-ref="qty"
                                                    wire:model="entries.{{ $id }}.qty" placeholder="—"
                                                    aria-label="{{ __('Counted quantity') }}"
                                                    @keydown.enter.prevent="next($el)"
                                                    @keydown.arrow-down.prevent="move($el, 1)"
                                                    @keydown.arrow-up.prevent="move($el, -1)"
                                                    @keydown.equal.prevent="fill()" @focus="$el.select()"
                                                    class="{{ $input }} h-10 !w-20 text-center font-bold @error("entries.$id.qty") !ring-rose-500 @enderror">
                                                <button type="button" tabindex="-1" @click="step(1)"
                                                    aria-label="{{ __('More') }}"
                                                    class="{{ $plain }} h-10 w-10 !px-0">+</button>
                                                <button type="button" tabindex="-1" @click="fill()"
                                                    title="{{ __('Same as system') }}"
                                                    class="{{ $btn }}{{ $green }} h-10 w-10 !px-0">=</button>
                                            </div>
                                            @error("entries.$id.qty")
                                                <p class="mt-1 text-right text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div class="col-span-2 text-right lg:col-span-1">
                                            <span x-show="d === 0" x-cloak
                                                class="{{ $chip }} {{ $green }}"><i
                                                    class="bi bi-check2"></i>{{ __('Match') }}</span>
                                            <span x-show="d !== null && d !== 0" x-cloak class="{{ $chip }}"
                                                x-text="(d > 0 ? '+' : '') + d"
                                                :class="d > 0 ? '{{ $blue }}' : '{{ $red }}'"></span>
                                        </div>
                                    @else
                                        <p class="text-sm font-bold lg:text-right {{ $strong }}">
                                            <span
                                                class="text-xs font-medium {{ $muted }}">{{ __('Counted') }}:</span>
                                            {{ $line['counted_qty'] === null ? '—' : number_format($line['counted_qty']) }}
                                        </p>
                                        <div class="text-right">
                                            <span
                                                class="{{ $chip }} {{ $line['difference_qty'] > 0 ? $blue : ($line['difference_qty'] < 0 ? $red : $green) }}">{{ $signed($line['difference_qty']) }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="{{ $card }} px-6 py-14 text-center text-sm {{ $muted }}">
                        <i class="bi bi-inbox text-3xl"></i>
                        <p class="mt-2">
                            {{ $search !== '' || $filter !== 'all' ? __('No items match this view.') : ($check->status === 'completed' ? __('All counts matched the system. Nothing was adjusted.') : __('No counts to show.')) }}
                        </p>
                        @if ($search !== '' || $filter !== 'all')
                            <button type="button" wire:click="showAll"
                                class="{{ $plain }} mt-3">{{ __('Show all items') }}</button>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($rows->isNotEmpty())
                <div class="{{ $card }} p-4">
                    <x-pill-pagination :paginator="$this->paginator" />
                </div>
            @endif
        </div>

        @if ($counting)
            <div
                class="{{ $card }} sticky bottom-3 z-30 flex flex-wrap items-center justify-between gap-3 p-3 !shadow-xl">
                <div class="text-sm">
                    <p class="font-bold tabular-nums {{ $strong }}"
                        x-text="`${counted.toLocaleString()} / ${total.toLocaleString()} {{ __('counted') }}`"></p>
                    <p x-show="dirty" x-cloak class="text-xs font-semibold text-amber-600">●
                        {{ __('Unsaved changes') }}</p>
                    <p x-show="!dirty" class="text-xs {{ $muted }}">
                        {{ $savedAt ? __('Draft saved :time', ['time' => $savedAt]) : __('Nothing to save yet') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="saveAndExit" wire:loading.attr="disabled"
                        class="{{ $plain }}">{{ __('Save & exit') }}</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="{{ $primary }}">
                        <i class="bi bi-floppy" wire:loading.remove wire:target="save"></i>
                        <span wire:loading wire:target="save" class="{{ $spinner }}"></span>
                        {{ __('Save draft') }}
                    </button>
                    @if ($this->canApprove)
                        <button type="button" wire:click="askComplete" wire:loading.attr="disabled"
                            class="{{ $success }}"><i class="bi bi-check2-circle"></i>
                            {{ __('Review & complete') }}</button>
                    @else
                        <span class="self-center text-xs {{ $muted }}"><i class="bi bi-lock"></i>
                            {{ __('A manager must complete this check') }}</span>
                    @endif
                </div>
            </div>
        @endif
    @endif

    {{-- Complete modal --}}
    @if ($showComplete && $counting)
        @php $diffs = $this->differencePreview; @endphp
        @teleport('body')
            <div wire:key="modal-complete"
                class="fixed inset-0 z-[9999] flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 pt-6 backdrop-blur-sm sm:pt-10"
                @keydown.escape.window="$wire.set('showComplete', false)">
                <div role="dialog" aria-modal="true"
                    class="{{ $card }} flex max-h-[88vh] w-full max-w-lg flex-col overflow-hidden !shadow-2xl sm:!rounded-3xl">
                    <div
                        class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white">
                            <i class="bi bi-clipboard-check"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold {{ $strong }}">{{ __('Complete stock check') }}</h2>
                            <p class="text-xs {{ $muted }}">
                                {{ __('Stock at :loc will be updated. This cannot be undone.', ['loc' => $check->location?->name_en]) }}
                            </p>
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-6 py-4">
                        <p class="text-sm {{ $muted }}">
                            {{ __('Added') }} <b class="text-indigo-600">{{ $signed($s['plus']) }}</b> ·
                            {{ __('Removed') }} <b class="text-rose-600">{{ $signed($s['minus']) }}</b> ·
                            {{ __('Value change') }} <b
                                class="{{ $strong }}">{{ number_format($s['value'], 2) }}</b>
                        </p>
                        @if ($s['pending'] > 0)
                            <p
                                class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                {{ __(':n items were not counted. They will keep their current system quantity.', ['n' => number_format($s['pending'])]) }}
                            </p>
                        @endif

                        <div class="mt-4 space-y-2">
                            @forelse ($diffs->take(10) as $p)
                                <div
                                    class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-white/[0.03] {{ $strong }}">
                                    <span class="truncate">{{ $p['name'] }} <span
                                            class="text-xs {{ $muted }}">{{ $p['meta'] }}</span></span>
                                    <span
                                        class="{{ $chip }} {{ $p['diff'] > 0 ? $blue : $red }}">{{ $signed($p['diff']) }}</span>
                                </div>
                            @empty
                                <p class="py-3 text-center text-sm text-emerald-600">
                                    {{ __('No differences. Stock will not change.') }}</p>
                            @endforelse
                            @if ($diffs->count() > 10)
                                <p class="py-2 text-center text-xs {{ $muted }}">
                                    {{ __('and :n more', ['n' => $diffs->count() - 10]) }}</p>
                            @endif
                        </div>
                    </div>

                    <div
                        class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                        <button type="button" wire:click="$set('showComplete', false)" wire:loading.attr="disabled"
                            class="{{ $plain }}">{{ __('Keep counting') }}</button>
                        <button type="button" wire:click="complete" wire:loading.attr="disabled" wire:target="complete"
                            class="{{ $success }}">{{ __('Complete & update stock') }}</button>
                    </div>
                </div>
            </div>
        @endteleport
    @endif

    {{-- Image preview --}}
    @teleport('body')
        <div x-show="preview" x-cloak x-transition.opacity @click="preview = null"
            @keydown.escape.window="preview = null" role="dialog" aria-modal="true"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm">
            <figure class="relative max-w-3xl" @click.stop>
                <img :src="preview?.src" :alt="preview?.name"
                    class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl">
                <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name">
                </figcaption>
                <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
                    class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white">
                    <i class="bi bi-x-lg"></i>
                </button>
            </figure>
        </div>
    @endteleport
</div>
