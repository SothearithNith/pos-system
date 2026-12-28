@php
    $events = [
        'created' => [
            'icon' => 'bi-plus-circle',
            'tone' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        'updated' => [
            'icon' => 'bi-pencil-square',
            'tone' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        ],
        'deleted' => [
            'icon' => 'bi-trash3',
            'tone' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        ],
        'login' => [
            'icon' => 'bi-box-arrow-in-right',
            'tone' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        'logout' => [
            'icon' => 'bi-box-arrow-right',
            'tone' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        ],
    ];
    $fallback = ['icon' => 'bi-activity', 'tone' => $events['logout']['tone']];

    $show = fn($v) => match (true) {
        $v === null || $v === '' => '—',
        is_bool($v) => $v ? 'true' : 'false',
        is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE),
        default => (string) $v,
    };

    $filtered = $search !== '' || $event !== '' || $from !== '' || $to !== '';
@endphp

<div class="space-y-4">
    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('See who did what, and when.') }}</p>

    {{-- Filters --}}
    <div class="space-y-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search user or record...') }}"
                    class="w-full rounded-xl border-0 bg-slate-50 py-2.5 pl-10 pr-3.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800 dark:focus:ring-indigo-400">
            </div>

            <div class="w-full lg:w-72">
                <x-date-range from="from" to="to" />
            </div>

            @if ($filtered)
                <button type="button" wire:click="clear"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                    <i class="bi bi-x-lg text-xs"></i> {{ __('Clear') }}
                </button>
            @endif
        </div>

        <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Action') }}">
            @foreach (['', 'created', 'updated', 'deleted', 'login', 'logout'] as $e)
                <button type="button" wire:click="$set('event', '{{ $e }}')"
                    aria-pressed="{{ $event === $e ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:focus-visible:ring-indigo-400
                           {{ $event === $e ? 'bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-white/15 dark:hover:text-white' }}">
                    @if ($e === '')
                        {{ __('All actions') }}
                    @else
                        <i class="bi {{ $events[$e]['icon'] }}"></i> {{ __(ucfirst($e)) }}
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- Timeline, grouped by day --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div wire:loading.delay.short class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @forelse ($logs->getCollection()->groupBy(fn($l) => $l->created_at->format('Y-m-d')) as $day => $items)
            @php $date = $items->first()->created_at; @endphp
            <section wire:key="day-{{ $day }}">
                <h3
                    class="flex items-center gap-2 border-y border-slate-100 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 dark:border-white/5 dark:bg-slate-800/60 dark:text-slate-300 sm:px-5">
                    <i class="bi bi-calendar3 text-indigo-500 dark:text-indigo-400"></i>
                    {{ $date->isToday() ? __('Today') : ($date->isYesterday() ? __('Yesterday') : $date->format('d/m/Y')) }}
                </h3>

                <ol class="px-2 py-2 sm:px-3">
                    @foreach ($items as $log)
                        @php
                            $meta = $events[$log->event] ?? $fallback;
                            $old = $log->old_values ?? [];
                            $new = $log->new_values ?? [];
                            $fields = array_keys($new + $old);
                            $name = $log->user?->name_en ?? __('Unknown user');
                        @endphp
                        <li x-data="{ open: false }" wire:key="log-{{ $log->id }}"
                            class="group relative flex gap-3">
                            {{-- Timeline line and event marker --}}
                            <span
                                class="absolute bottom-0 left-[1.6rem] top-0 w-px bg-slate-200 group-first:top-6 group-last:bottom-auto group-last:h-6 dark:bg-white/10"
                                aria-hidden="true"></span>
                            <span
                                class="relative ml-2 mt-2.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full ring-4 ring-white dark:ring-slate-900">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-full {{ $meta['tone'] }}">
                                        <i class="bi {{ $meta['icon'] }}"></i>
                                    </span>
                                </span>
                            </span>

                            <div class="my-1 min-w-0 flex-1 rounded-xl transition"
                                :class="open && 'bg-slate-50 ring-1 ring-slate-200 dark:bg-white/5 dark:ring-white/10'">
                                @if ($fields)
                                    <button type="button" @click="open = ! open" :aria-expanded="open"
                                        class="flex w-full items-start gap-3 rounded-xl px-3 py-2 text-left transition hover:bg-indigo-50/60 active:bg-indigo-100/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-white/5 dark:active:bg-white/10">
                                    @else
                                        <div class="flex w-full items-start gap-3 px-3 py-2">
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                        <span
                                            class="font-semibold text-slate-900 dark:text-white">{{ $name }}</span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $meta['tone'] }}">{{ __(ucfirst($log->event)) }}</span>
                                        @if ($log->subject_type)
                                            <span
                                                class="text-slate-700 dark:text-slate-200">{{ __(class_basename($log->subject_type)) }}
                                                <span
                                                    class="font-mono text-xs text-slate-500 dark:text-slate-400">#{{ $log->subject_id }}</span></span>
                                        @endif
                                    </span>

                                    <span
                                        class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                        <span class="tabular-nums"><i class="bi bi-clock"></i>
                                            {{ $log->created_at->format('H:i') }}</span>
                                        @if ($log->ip_address)
                                            <span class="font-mono"><i class="bi bi-globe2"></i>
                                                {{ $log->ip_address }}</span>
                                        @endif
                                    </span>

                                    @if ($fields)
                                        <span class="mt-1.5 flex flex-wrap gap-1">
                                            @foreach (array_slice($fields, 0, 4) as $field)
                                                <span
                                                    class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ $field }}</span>
                                            @endforeach
                                            @if (count($fields) > 4)
                                                <span
                                                    class="px-1 py-0.5 text-[11px] font-semibold text-indigo-600 dark:text-indigo-300">+{{ count($fields) - 4 }}</span>
                                            @endif
                                        </span>
                                    @endif
                                </span>

                                @if ($fields)
                                    <i class="bi bi-chevron-down mt-1 text-xs text-slate-500 transition-transform dark:text-slate-400"
                                        :class="open && 'rotate-180'"></i>
                                @endif
                                @if ($fields)
                                    </button>
                                @else
                            </div>
                    @endif

                    @if ($fields)
                        <div x-show="open" x-cloak class="border-t border-slate-200 px-3 py-2 dark:border-white/10">
                            @foreach ($fields as $field)
                                <div class="grid gap-1 py-1.5 text-xs sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-3">
                                    <span
                                        class="font-semibold text-slate-700 dark:text-slate-200">{{ $field }}</span>
                                    <span class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        @if (array_key_exists($field, $old))
                                            <span
                                                class="break-all rounded-md bg-rose-50 px-1.5 py-0.5 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300"><span
                                                    class="sr-only">{{ __('Before') }}:</span>
                                                {{ $show($old[$field]) }}</span>
                                        @endif
                                        @if (array_key_exists($field, $old) && array_key_exists($field, $new))
                                            <i class="bi bi-arrow-right text-slate-400"></i>
                                        @endif
                                        @if (array_key_exists($field, $new))
                                            <span
                                                class="break-all rounded-md bg-emerald-50 px-1.5 py-0.5 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><span
                                                    class="sr-only">{{ __('After') }}:</span>
                                                {{ $show($new[$field]) }}</span>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
    </div>
    </li>
    @endforeach
    </ol>
    </section>
@empty
    <div class="flex flex-col items-center px-6 py-16 text-center">
        <span
            class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                class="bi bi-clock-history"></i></span>
        <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No activity yet') }}</p>
        @if ($filtered)
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Try changing your search or filters.') }}
            </p>
        @endif
    </div>
    @endforelse
</div>

@if ($logs->total() > 0)
    <x-pill-pagination :paginator="$logs" />
@endif
</div>
