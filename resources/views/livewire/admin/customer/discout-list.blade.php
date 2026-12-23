@php
    $img = app(\App\Services\ImageUploadService::class);
    $productImg = fn($p) => $p->image_url
        ? (str_starts_with($p->image_url, 'http')
            ? $p->image_url
            : $img->url($p->image_url))
        : null;
    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $card = 'rounded-2xl p-4 ring-1 ring-slate-200/70 dark:ring-white/10 sm:p-5';
    $heading = 'mb-4 text-sm font-bold text-slate-900 dark:text-white';
    $chip =
        'rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-indigo-500/15';
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $money = fn($v) => number_format((float) $v, 2);
    $num = fn($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $date = fn($d) => \Illuminate\Support\Carbon::parse($d)->format('d M Y');

    // scope => label, icon, tone
    $scopes = [
        'order' => [__('Whole order'), 'bi-receipt', 'indigo'],
        'product' => [__('Products'), 'bi-box-seam', 'sky'],
        'category' => [__('Categories'), 'bi-grid', 'violet'],
    ];
    $scopeNames = array_map(fn($s) => $s[0], $scopes);
    // state => label, tone, dot colour
    $states = [
        'live' => [__('Live'), 'emerald', 'bg-emerald-500'],
        'scheduled' => [__('Scheduled'), 'sky', 'bg-sky-500'],
        'expired' => [__('Expired'), 'rose', 'bg-rose-500'],
        'inactive' => [__('Inactive'), 'slate', 'bg-slate-400'],
    ];
    $stateOf = function ($d) {
        $now = now();
        if (!$d->is_active) {
            return 'inactive';
        }
        if (($d->ends_at && $d->ends_at < $now) || ($d->usage_limit && $d->used_count >= $d->usage_limit)) {
            return 'expired';
        }
        if ($d->starts_at && $d->starts_at > $now) {
            return 'scheduled';
        }
        return 'live';
    };
    $valueText = fn($d) => $d->type === 'percent' ? $num($d->value) . '%' : $money($d->value);
    $period = function ($d) use ($date) {
        if (!$d->starts_at && !$d->ends_at) {
            return __('Always');
        }
        if ($d->starts_at && !$d->ends_at) {
            return __('From :d', ['d' => $date($d->starts_at)]);
        }
        if (!$d->starts_at) {
            return __('Until :d', ['d' => $date($d->ends_at)]);
        }
        return $date($d->starts_at) . ' → ' . $date($d->ends_at);
    };

    $tiles = [
        [
            'key' => '',
            'label' => __('All discounts'),
            'value' => $stats['total'],
            'icon' => 'bi-percent',
            'tone' => 'indigo',
        ],
        [
            'key' => 'live',
            'label' => __('Live now'),
            'value' => $stats['live'],
            'icon' => 'bi-lightning-charge',
            'tone' => 'emerald',
        ],
        [
            'key' => 'scheduled',
            'label' => __('Scheduled'),
            'value' => $stats['scheduled'],
            'icon' => 'bi-calendar-event',
            'tone' => 'sky',
        ],
        [
            'key' => 'expired',
            'label' => __('Expired'),
            'value' => $stats['expired'],
            'icon' => 'bi-hourglass-bottom',
            'tone' => 'rose',
        ],
        [
            'key' => 'inactive',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-pause-circle',
            'tone' => 'slate',
        ],
    ];
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Coupons and automatic discounts for whole orders, products or categories.') }}</p>
        <button type="button" wire:click="create"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
                   text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
            <i class="bi bi-plus-lg"></i> {{ __('New discount') }}
        </button>
    </div>

    {{-- Summary tiles (double as state filters) --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ($tiles as $tile)
            @php $selected = $state === $tile['key']; @endphp
            <button type="button" wire:click="$set('state', '{{ $tile['key'] }}')"
                class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition hover:shadow-md hover:shadow-slate-900/5 dark:bg-slate-900
                       {{ $selected ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}"><i
                        class="bi {{ $tile['icon'] }}"></i></span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                    <span
                        class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by code or name…') }}" class="{{ $input }} pl-10">
            </div>

            <select wire:model.live="scopeFilter" aria-label="{{ __('Filter by scope') }}"
                class="{{ $input }} lg:w-48">
                <option value="">{{ __('All scopes') }}</option>
                @foreach ($scopes as $key => [$sLabel])
                    <option value="{{ $key }}">{{ $sLabel }}</option>
                @endforeach
            </select>

            @if ($state !== '')
                <button type="button" wire:click="$set('state', '')"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ $states[$state][0] ?? '' }} <i class="bi bi-x-lg"></i>
                </button>
            @endif
        </div>

        <div wire:loading.delay.short wire:target="search,state,scopeFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($discounts->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                        class="bi bi-percent"></i></span>
                <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No discounts found') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            @php $n = $discounts->firstItem() - 1; @endphp

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Discount') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Value') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Applies to') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Period') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Usage') }}</th>
                            <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($discounts as $d)
                            @php
                                $n++;
                                [$sLabel, $sIcon, $sTone] = $scopes[$d->scope] ?? $scopes['order'];
                                $st = $stateOf($d);
                                [$stLabel, $stTone, $stDot] = $states[$st];
                                $pct = $d->usage_limit ? min(100, round(($d->used_count / $d->usage_limit) * 100)) : 0;
                                $targets =
                                    $d->scope === 'product'
                                        ? $d->products_count
                                        : ($d->scope === 'category'
                                            ? $d->categories_count
                                            : null);
                            @endphp
                            <tr wire:key="di-{{ $d->id }}"
                                class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                                <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                                    {{ $n }}</td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$sTone] }}"><i
                                                class="bi {{ $sIcon }}"></i></span>
                                        <div class="min-w-0">
                                            <button type="button" wire:click="edit({{ $d->id }})"
                                                class="block max-w-[15rem] truncate text-left font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">{{ $d->name_en }}</button>
                                            <p
                                                class="flex items-center gap-1.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                                @if ($d->code)
                                                    <button type="button" title="{{ __('Copy code') }}"
                                                        @click="navigator.clipboard?.writeText(@js($d->code)); toast = { type: 'success', message: @js(__('Code copied')) }; clearTimeout(t); t = setTimeout(() => toast = null, 2000)"
                                                        class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600 dark:bg-white/10 dark:text-slate-300">
                                                        {{ $d->code }} <i class="bi bi-copy text-[10px]"></i>
                                                    </button>
                                                @else
                                                    <span>{{ __('Automatic') }}</span>
                                                @endif
                                                @if ($d->name_kh)
                                                    <span class="truncate">· {{ $d->name_kh }}</span>
                                                @endif
                                                @if ($isMaster && isset($clientNames[$d->client_id]))
                                                    <span
                                                        class="truncate rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300"><i
                                                            class="bi bi-building"></i>
                                                        {{ $clientNames[$d->client_id] }}</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p
                                        class="text-lg font-bold leading-none tracking-tight text-slate-900 dark:text-white">
                                        {{ $valueText($d) }}</p>
                                    <p
                                        class="mt-1 max-w-[11rem] truncate text-[11px] text-slate-500 dark:text-slate-400">
                                        @if ($d->min_order_amount > 0)
                                            {{ __('Min :a', ['a' => $money($d->min_order_amount)]) }}
                                        @endif
                                        @if ($d->max_discount_amount > 0)
                                            {{ $d->min_order_amount > 0 ? '·' : '' }}
                                            {{ __('Cap :a', ['a' => $money($d->max_discount_amount)]) }}
                                        @endif
                                        @if (!($d->min_order_amount > 0) && !($d->max_discount_amount > 0))
                                            {{ $d->type === 'percent' ? __('off the price') : __('fixed amount') }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold {{ $tones[$sTone] }}">
                                        {{ $sLabel }}@if ($targets !== null)
                                            · {{ $targets }}
                                        @endif
                                    </span>
                                    @if ($d->group)
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"><i
                                                class="bi bi-award"></i> {{ $d->group->name_en }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-xs text-slate-600 dark:text-slate-300">{{ $period($d) }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="text-xs font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                                        {{ (int) $d->used_count }}@if ($d->usage_limit)
                                            <span class="font-normal text-slate-400">/ {{ $d->usage_limit }}</span>
                                        @endif
                                    </p>
                                    @if ($d->usage_limit)
                                        <div
                                            class="mt-1 h-1 w-20 overflow-hidden rounded-full bg-slate-200/80 dark:bg-white/10">
                                            <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-rose-500' : 'bg-indigo-500' }}"
                                                style="width: {{ $pct }}%"></div>
                                        </div>
                                    @else
                                        <p class="text-[11px] text-slate-400">{{ __('Unlimited') }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <button type="button" wire:click="toggleStatus({{ $d->id }})"
                                        role="switch" aria-checked="{{ $d->is_active ? 'true' : 'false' }}"
                                        title="{{ __('Toggle status') }}" class="flex items-center gap-2.5">
                                        <span
                                            class="relative h-6 w-11 shrink-0 rounded-full transition {{ $d->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                            <span
                                                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all {{ $d->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $tones[$stTone] }}">
                                            <span
                                                class="h-1.5 w-1.5 rounded-full {{ $stDot }}"></span>{{ $stLabel }}
                                        </span>
                                    </button>
                                </td>
                                <td class="py-3.5 pl-3 pr-5">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $d->id }})"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"><i
                                                class="bi bi-pencil-square"></i></button>
                                        <button type="button" wire:click="confirmDelete({{ $d->id }})"
                                            title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><i
                                                class="bi bi-trash3"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
                @foreach ($discounts as $d)
                    @php
                        [$sLabel, $sIcon, $sTone] = $scopes[$d->scope] ?? $scopes['order'];
                        $st = $stateOf($d);
                        [$stLabel, $stTone, $stDot] = $states[$st];
                    @endphp
                    <div wire:key="di-m-{{ $d->id }}" class="space-y-3 p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$sTone] }}"><i
                                    class="bi {{ $sIcon }}"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $d->name_en }}
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400"><span
                                        class="font-mono">{{ $d->code ?: __('Automatic') }}</span> ·
                                    {{ $period($d) }}</p>
                            </div>
                            <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $valueText($d) }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold {{ $tones[$stTone] }}"><span
                                    class="h-1.5 w-1.5 rounded-full {{ $stDot }}"></span>{{ $stLabel }}</span>
                            <span
                                class="rounded-full px-2.5 py-1 font-semibold {{ $tones[$sTone] }}">{{ $sLabel }}</span>
                            <span class="text-slate-500 dark:text-slate-400">{{ __('Used') }}
                                {{ (int) $d->used_count }}{{ $d->usage_limit ? ' / ' . $d->usage_limit : '' }}</span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $d->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                            <button type="button" wire:click="toggleStatus({{ $d->id }})"
                                class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $d->is_active ? __('Deactivate') : __('Activate') }}</button>
                            <button type="button" wire:click="confirmDelete({{ $d->id }})"
                                aria-label="{{ __('Delete') }}"
                                class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                    class="bi bi-trash3"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$discounts" />
            </div>
        @endif
    </div>

    {{-- Create / edit modal --}}
    @if ($showForm)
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
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit discount') : __('New discount') }}</h2>
                        @if ($this->editing)
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Used :n times', ['n' => (int) $this->editing->used_count]) }}</p>
                        @endif
                    </div>
                    <button type="button" @click="close()" aria-label="{{ __('Close') }}"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="flex min-h-0 flex-1 flex-col" x-data="{
                    scope: $wire.entangle('scope'),
                    type: $wire.entangle('type'),
                    names: @js($scopeNames),
                    iso(d) {
                        const p = n => String(n).padStart(2, '0');
                        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
                    },
                    lasts(days) {
                        const start = $wire.starts_at || this.iso(new Date());
                        const end = new Date(start + 'T00:00:00');
                        end.setDate(end.getDate() + days - 1);
                        $wire.starts_at = start;
                        $wire.ends_at = this.iso(end);
                    },
                    randomCode() {
                        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                        $wire.code = Array.from(crypto.getRandomValues(new Uint32Array(8)), v => chars[v % chars.length]).join('');
                    },
                    get summary() {
                        const v = Number($wire.value || 0);
                        const amount = this.type === 'percent' ? v + '%' : v.toFixed(2);
                        return `${amount} · ${this.names[this.scope] ?? ''}`;
                    },
                }">
                    {{-- Body: one scroll on mobile, two independent columns on desktop --}}
                    <div
                        class="min-h-0 flex-1 overflow-y-auto lg:grid lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-1 lg:overflow-hidden">

                        {{-- Main column --}}
                        <div class="space-y-5 p-4 sm:p-6 lg:min-h-0 lg:overflow-y-auto">

                            @if ($errors->any())
                                <div role="alert"
                                    class="rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                                    <p class="font-semibold"><i class="bi bi-exclamation-triangle"></i>
                                        {{ __('Please fix these before saving:') }}</p>
                                    <ul class="mt-1 list-inside list-disc text-xs">
                                        @foreach ($errors->all() as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Details --}}
                            <section class="{{ $card }}">
                                <h3 class="{{ $heading }}">{{ __('Details') }}</h3>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    @if ($isMaster)
                                        <div class="sm:col-span-2">
                                            <label for="client_id" class="{{ $label }}">{{ __('Client') }}
                                                <span class="text-rose-500">*</span></label>
                                            <select id="client_id" wire:model.live="client_id"
                                                @disabled($editingId) class="{{ $input }}">
                                                <option value="">{{ __('Select a client…') }}</option>
                                                @foreach ($clientNames as $cid => $cname)
                                                    <option value="{{ $cid }}">{{ $cname }}</option>
                                                @endforeach
                                            </select>
                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ __('The discount, its customer group, products and categories all belong to this client.') }}
                                            </p>
                                            @error('client_id')
                                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @endif
                                    <div>
                                        <label for="name_en" class="{{ $label }}">{{ __('Name') }}
                                            <span class="text-rose-500">*</span></label>
                                        <input id="name_en" type="text" wire:model="name_en"
                                            class="{{ $input }}" autofocus>
                                        @error('name_en')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="name_kh"
                                            class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                                        <input id="name_kh" type="text" wire:model="name_kh"
                                            class="{{ $input }}">
                                        @error('name_kh')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="code"
                                            class="{{ $label }}">{{ __('Coupon code') }}</label>
                                        <div class="flex gap-2">
                                            <input id="code" type="text" wire:model="code" maxlength="30"
                                                placeholder="SUMMER10"
                                                class="{{ $input }} font-mono uppercase">
                                            <button type="button" @click="randomCode()"
                                                class="{{ $chip }} shrink-0"><i class="bi bi-shuffle"></i>
                                                {{ __('Generate') }}</button>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ __('Leave empty to apply the discount automatically.') }}</p>
                                        @error('code')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- Discount --}}
                            <section class="{{ $card }}">
                                <h3 class="{{ $heading }}">{{ __('Discount') }}</h3>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <span class="{{ $label }}">{{ __('Discount type') }} <span
                                                class="text-rose-500">*</span></span>
                                        <div class="inline-flex w-full rounded-xl bg-slate-100 p-1 dark:bg-white/10"
                                            role="radiogroup">
                                            @foreach (['percent' => [__('Percent'), 'bi-percent'], 'fixed' => [__('Fixed amount'), 'bi-cash']] as $key => [$tLabel, $tIcon])
                                                <label
                                                    class="relative flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-500 transition has-[:checked]:bg-white has-[:checked]:text-indigo-600 has-[:checked]:shadow-sm dark:text-slate-400 dark:has-[:checked]:bg-slate-800 dark:has-[:checked]:text-indigo-300">
                                                    <input type="radio" x-model="type"
                                                        value="{{ $key }}" class="sr-only">
                                                    <i class="bi {{ $tIcon }}"></i> {{ $tLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('type')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="value" class="{{ $label }}">{{ __('Value') }}
                                            <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input id="value" type="number" step="0.01" min="0"
                                                x-bind:max="type === 'percent' ? 100 : null" wire:model="value"
                                                class="{{ $input }} pr-10" placeholder="0">
                                            <span
                                                class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400"
                                                x-text="type === 'percent' ? '%' : '#'"></span>
                                        </div>
                                        <div class="mt-2 flex flex-wrap gap-1.5" x-show="type === 'percent'">
                                            @foreach ([5, 10, 15, 20, 50] as $q)
                                                <button type="button" @click="$wire.value = {{ $q }}"
                                                    class="{{ $chip }}">{{ $q }}%</button>
                                            @endforeach
                                        </div>
                                        @error('value')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="min_order_amount"
                                            class="{{ $label }}">{{ __('Minimum order amount') }}</label>
                                        <input id="min_order_amount" type="number" step="0.01" min="0"
                                            wire:model="min_order_amount" class="{{ $input }}"
                                            placeholder="{{ __('No minimum') }}">
                                        @error('min_order_amount')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="max_discount_amount"
                                            class="{{ $label }}">{{ __('Maximum discount amount') }}</label>
                                        <input id="max_discount_amount" type="number" step="0.01" min="0"
                                            wire:model="max_discount_amount" class="{{ $input }}"
                                            placeholder="{{ __('No cap') }}">
                                        @error('max_discount_amount')
                                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- Applies to --}}
                            <section class="{{ $card }}">
                                <h3 class="{{ $heading }}">{{ __('Applies to') }}</h3>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ($scopes as $key => [$sLabel, $sIcon])
                                        <label wire:key="scope-{{ $key }}"
                                            class="relative flex cursor-pointer flex-col items-center gap-1.5 rounded-xl bg-slate-50 px-2 py-4 text-xs font-semibold text-slate-500 ring-1 ring-slate-200 transition hover:ring-indigo-300 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500 dark:bg-slate-800/60 dark:text-slate-400 dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/15 dark:has-[:checked]:text-indigo-200">
                                            <input type="radio" x-model="scope" value="{{ $key }}"
                                                class="sr-only">
                                            <i class="bi {{ $sIcon }} text-xl"></i> {{ $sLabel }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('scope')
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror

                                {{-- Product picker --}}
                                <div x-show="scope === 'product'" x-cloak x-transition.opacity.duration.200ms>
                                    <div class="mt-4 space-y-3">
                                        <div class="relative">
                                            <i
                                                class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                            <input type="search" wire:model.live.debounce.250ms="productSearch"
                                                @keydown.enter.prevent
                                                placeholder="{{ __('Search by product name, SKU or barcode…') }}"
                                                class="{{ $input }} pl-10" autocomplete="off">
                                        </div>

                                        {{-- Results sit in the page flow so the column never clips them --}}
                                        @if (mb_strlen(trim($productSearch)) >= 2)
                                            <div
                                                class="max-h-72 overflow-y-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                                                @forelse ($this->productResults as $p)
                                                    @php $pi = $productImg($p); @endphp
                                                    <button type="button" wire:key="pr-{{ $p->id }}"
                                                        wire:click="addProduct('{{ $p->id }}')"
                                                        wire:loading.class="opacity-50 pointer-events-none"
                                                        wire:target="addProduct('{{ $p->id }}')"
                                                        x-data="{ gone: false }" x-show="! gone" @click="gone = true"
                                                        class="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left transition hover:bg-indigo-50 dark:hover:bg-white/10">
                                                        <span
                                                            class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-400 dark:bg-white/10">
                                                            @if ($pi)
                                                                <img src="{{ $pi }}" alt=""
                                                                    loading="lazy" class="h-full w-full object-cover">
                                                            @else
                                                                <i class="bi bi-box-seam"></i>
                                                            @endif
                                                        </span>
                                                        <span class="min-w-0 flex-1">
                                                            <span
                                                                class="block truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $p->name_en }}
                                                                @if ($p->name_kh)
                                                                    <span class="font-normal text-slate-400">·
                                                                        {{ $p->name_kh }}</span>
                                                                @endif
                                                            </span>
                                                            <span
                                                                class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $p->category?->name_en ?? __('No category') }}</span>
                                                        </span>
                                                        <span
                                                            class="shrink-0 text-xs font-semibold tabular-nums text-slate-500 dark:text-slate-400">{{ $money($p->base_price) }}</span>
                                                        <i class="bi bi-plus-circle shrink-0 text-indigo-500"></i>
                                                    </button>
                                                @empty
                                                    <p class="px-3 py-3 text-sm text-slate-500 dark:text-slate-400">
                                                        {{ __('No matching active products.') }}</p>
                                                @endforelse
                                            </div>
                                        @endif

                                        <div>
                                            <div class="mb-1.5 flex items-center justify-between">
                                                <span
                                                    class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Selected products') }}
                                                    <span
                                                        class="ml-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] text-sky-600 dark:bg-sky-500/15 dark:text-sky-300">{{ count($product_ids) }}</span></span>
                                                @if ($product_ids)
                                                    <button type="button" wire:click="clearProducts"
                                                        class="text-[11px] font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400">{{ __('Clear all') }}</button>
                                                @endif
                                            </div>
                                            @if ($this->selectedProducts->isEmpty())
                                                <p
                                                    class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400 dark:border-white/10">
                                                    {{ __('No products selected yet. Search above to add some.') }}
                                                </p>
                                            @else
                                                <ul
                                                    class="max-h-64 divide-y divide-slate-100 overflow-y-auto rounded-xl ring-1 ring-slate-200/70 dark:divide-white/5 dark:ring-white/10">
                                                    @foreach ($this->selectedProducts as $p)
                                                        @php $pi = $productImg($p); @endphp
                                                        <li wire:key="sp-{{ $p->id }}"
                                                            x-data="{ gone: false }" x-show="! gone"
                                                            x-transition.opacity.duration.150ms
                                                            class="flex items-center gap-3 px-3 py-2">
                                                            <span
                                                                class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-400 dark:bg-white/10">
                                                                @if ($pi)
                                                                    <img src="{{ $pi }}" alt=""
                                                                        loading="lazy"
                                                                        class="h-full w-full object-cover">
                                                                @else
                                                                    <i class="bi bi-box-seam text-sm"></i>
                                                                @endif
                                                            </span>
                                                            <span class="min-w-0 flex-1">
                                                                <span
                                                                    class="block truncate text-[13px] font-medium text-slate-800 dark:text-slate-100">{{ $p->name_en }}</span>
                                                                <span
                                                                    class="block truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $p->category?->name_en ?? __('No category') }}</span>
                                                            </span>
                                                            <span
                                                                class="text-xs tabular-nums text-slate-500 dark:text-slate-400">{{ $money($p->base_price) }}</span>
                                                            <button type="button"
                                                                wire:click="removeProduct('{{ $p->id }}')"
                                                                @click="gone = true"
                                                                aria-label="{{ __('Remove') }}"
                                                                class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"><i
                                                                    class="bi bi-x-lg text-xs"></i></button>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                        @error('product_ids')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                        @error('product_ids.*')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Category picker --}}
                                <div x-show="scope === 'category'" x-cloak x-transition.opacity.duration.200ms>
                                    <div class="mt-4 space-y-2" x-data="{
                                        groups: @js(collect($this->categoryTree)->map(fn($g) => ['id' => (string) $g['root']->id, 'ids' => array_map('strval', $g['ids'])])->values()),
                                        open: [],
                                        init() {
                                            // open groups that already contain a selected category
                                            this.open = this.groups
                                                .filter(g => g.ids.some(i => this.selected().includes(i)))
                                                .map(g => g.id);
                                        },
                                        selected() { return ($wire.category_ids || []).map(String) },
                                        isOpen(id) { return this.open.includes(id) },
                                        toggleGroup(id) { this.open = this.isOpen(id) ? this.open.filter(i => i !== id) : [...this.open, id] },
                                        expandAll() { this.open = this.groups.map(g => g.id) },
                                        collapseAll() { this.open = [] },
                                        get allOpen() { return this.groups.length > 0 && this.open.length === this.groups.length },
                                        count(ids) { const sel = this.selected(); return ids.filter(i => sel.includes(i)).length },
                                        toggle(ids) {
                                            const cur = this.selected();
                                            const all = ids.every(i => cur.includes(i));
                                            $wire.category_ids = all ? cur.filter(i => !ids.includes(i)) : [...new Set([...cur, ...ids])];
                                        },
                                    }">

                                        @if (count($this->categoryTree) > 0)
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                                    {{ __('Selected categories') }}
                                                    <span
                                                        class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-[11px] tabular-nums text-violet-600 dark:bg-violet-500/15 dark:text-violet-300"
                                                        x-text="selected().length">{{ count($category_ids) }}</span>
                                                </span>
                                                <button type="button" @click="allOpen ? collapseAll() : expandAll()"
                                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-indigo-600 transition hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-white/10">
                                                    <i class="bi"
                                                        :class="allOpen ? 'bi-chevron-bar-contract' : 'bi-chevron-bar-expand'"></i>
                                                    <span
                                                        x-text="allOpen ? @js(__('Close all')) : @js(__('Open all'))">{{ __('Open all') }}</span>
                                                </button>
                                            </div>
                                        @endif

                                        @forelse ($this->categoryTree as $group)
                                            <div wire:key="cg-{{ $group['root']->id }}" x-data="{ ids: @js(array_map('strval', $group['ids'])), gid: @js((string) $group['root']->id) }"
                                                class="rounded-2xl bg-slate-50 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                                                <div class="flex items-center justify-between gap-2 p-3">
                                                    <button type="button" @click="toggleGroup(gid)"
                                                        :aria-expanded="isOpen(gid)"
                                                        class="flex min-w-0 flex-1 items-center gap-2 text-left text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                        <i class="bi bi-chevron-right text-[10px] text-slate-400 transition-transform duration-200"
                                                            :class="isOpen(gid) && 'rotate-90'"></i>
                                                        <i class="bi bi-grid text-violet-500"></i>
                                                        <span class="truncate">{{ $group['root']->name_en }}</span>
                                                        <span
                                                            class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] tabular-nums text-violet-600 dark:bg-violet-500/15 dark:text-violet-300"
                                                            x-text="count(ids) + '/' + ids.length"></span>
                                                    </button>
                                                    @if (count($group['ids']) > 1)
                                                        <button type="button"
                                                            @click="toggle(ids); if (! isOpen(gid)) toggleGroup(gid)"
                                                            class="shrink-0 text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-300"
                                                            x-text="count(ids) === ids.length ? @js(__('Clear')) : @js(__('Select with sub-categories'))">{{ __('Select with sub-categories') }}</button>
                                                    @endif
                                                </div>

                                                <div class="grid transition-[grid-template-rows] duration-300 ease-out"
                                                    :class="isOpen(gid) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                                                    <div class="min-h-0 overflow-hidden">
                                                        <div class="flex flex-col items-start gap-1.5 px-3 pb-3">
                                                            @foreach ($group['items'] as $row)
                                                                <label wire:key="cat-{{ $row['cat']->id }}"
                                                                    style="margin-left: {{ $row['depth'] * 1.25 }}rem"
                                                                    class="relative inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-slate-200 transition hover:ring-violet-300 has-[:checked]:bg-violet-600 has-[:checked]:text-white has-[:checked]:ring-violet-600 dark:bg-slate-800/60 dark:text-slate-300 dark:ring-white/10">
                                                                    <input type="checkbox" wire:model="category_ids"
                                                                        value="{{ $row['cat']->id }}"
                                                                        class="sr-only">
                                                                    @if ($row['depth'] > 0)
                                                                        <i
                                                                            class="bi bi-arrow-return-right text-[11px] opacity-60"></i>
                                                                    @endif
                                                                    <i
                                                                        class="bi bi-check2 hidden text-[11px] [label:has(:checked)_&]:inline"></i>
                                                                    {{ $row['cat']->name_en }}@if ($row['cat']->name_kh)
                                                                        <span class="opacity-60">·
                                                                            {{ $row['cat']->name_kh }}</span>
                                                                    @endif
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <p
                                                class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400 dark:border-white/10">
                                                {{ __('No active categories yet.') }}</p>
                                        @endforelse

                                        @error('category_ids')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                        @error('category_ids.*')
                                            <p class="text-xs text-rose-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>
                        </div>

                        {{-- Side column --}}
                        <aside
                            class="space-y-5 border-t border-slate-100 bg-slate-50/50 p-4 dark:border-white/10 dark:bg-white/[0.02] sm:p-6 lg:min-h-0 lg:overflow-y-auto lg:border-l lg:border-t-0">

                            <label
                                class="relative flex cursor-pointer items-center gap-3 rounded-2xl bg-white px-4 py-3 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Active') }}</span>
                                    <span
                                        class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Turn off to pause this discount without deleting it.') }}</span>
                                </span>
                                <input type="checkbox" wire:model="is_active" class="peer sr-only">
                                <span
                                    class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600"></span>
                            </label>

                            {{-- Schedule. Escape inside a calendar closes only the calendar. --}}
                            <div class="space-y-3">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Schedule') }}
                                </h3>

                                <div @keydown.escape.stop wire:key="starts-{{ $editingId ?? 'new' }}">
                                    <span class="{{ $label }}">{{ __('Start date') }}</span>
                                    <x-date-picker wire:model="starts_at" :placeholder="__('Starts now')" />
                                    @error('starts_at')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div @keydown.escape.stop wire:key="ends-{{ $editingId ?? 'new' }}">
                                    <span class="{{ $label }}">{{ __('End date') }}</span>
                                    <x-date-picker wire:model="ends_at" :placeholder="__('No end date')" />
                                    @error('ends_at')
                                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <p x-cloak x-show="$wire.starts_at && $wire.ends_at && $wire.ends_at < $wire.starts_at"
                                    class="text-xs text-rose-500">{{ __('The end date is before the start date.') }}
                                </p>

                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ([1 => __('1 day'), 7 => __('7 days'), 30 => __('30 days')] as $days => $text)
                                        <button type="button" @click="lasts({{ $days }})"
                                            class="{{ $chip }}">{{ $text }}</button>
                                    @endforeach
                                    <button type="button" @click="$wire.starts_at = ''; $wire.ends_at = ''"
                                        class="{{ $chip }}">{{ __('Always') }}</button>
                                </div>
                            </div>

                            <div>
                                <label for="customer_group_id"
                                    class="{{ $label }}">{{ __('Customer group') }}</label>
                                <select id="customer_group_id" wire:model="customer_group_id"
                                    class="{{ $input }}">
                                    <option value="">{{ __('Everyone') }}</option>
                                    @foreach ($this->groups as $g)
                                        <option value="{{ $g->id }}">
                                            {{ $g->name_en }}@unless ($g->is_active)
                                            ({{ __('inactive') }})
                                        @endunless
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_group_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="usage_limit"
                                class="{{ $label }}">{{ __('Usage limit') }}</label>
                            <input id="usage_limit" type="number" min="1" step="1"
                                wire:model="usage_limit" class="{{ $input }}"
                                placeholder="{{ __('Unlimited') }}">
                            @error('usage_limit')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </aside>
                </div>

                {{-- Footer with live summary --}}
                <div
                    class="flex shrink-0 flex-col gap-3 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-bold text-slate-900 dark:text-white" x-text="summary"></p>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <button type="button" @click="close()"
                            class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                            {{ $editingId ? __('Save changes') : __('Create discount') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endif

{{-- Delete confirmation --}}
@if ($confirmingDeleteId)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data="{
        open: false,
        close() {
            this.open = false;
            setTimeout(() => $wire.set('confirmingDeleteId', null), 150)
        }
    }"
        x-init="$nextTick(() => open = true)" @keydown.escape.window="close()">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" @click="close()"
            x-show="open" x-transition.opacity.duration.150ms></div>
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <span
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i
                    class="bi bi-exclamation-triangle"></i></span>
            <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this discount?') }}
            </h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('This cannot be undone. To pause it instead, turn it off.') }}</p>
            <div class="mt-5 flex gap-2">
                <button type="button" @click="close()"
                    class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Cancel') }}</button>
                <button type="button" wire:click="delete" wire:loading.attr="disabled"
                    class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
            </div>
        </div>
    </div>
@endif

{{-- Toast --}}
<div x-show="toast" x-cloak x-transition
    class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl dark:bg-white dark:text-slate-900">
    <i class="bi"
        :class="toast?.type === 'error' ? 'bi-exclamation-triangle-fill text-rose-400 dark:text-rose-600' :
            'bi-check-circle-fill text-emerald-400 dark:text-emerald-600'"></i>
    <span x-text="toast?.message"></span>
</div>
</div>
