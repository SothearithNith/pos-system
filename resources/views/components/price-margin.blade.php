@props(['price', 'cost', 'set' => null])
<div x-data="{
        get p() { return parseFloat({{ $price }}) || 0 },
        get c() { return parseFloat({{ $cost }}) || 0 },
        get profit() { return this.p - this.c },
    }" {{ $attributes->merge(['class' => 'rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm" aria-live="polite">
        <span class="text-slate-600 dark:text-slate-300">{{ __('Profit per item') }}
            <b class="tabular-nums" :class="profit < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'" x-text="(profit < 0 ? '-$' : '$') + Math.abs(profit).toFixed(2)"></b>
        </span>
        <span class="text-slate-600 dark:text-slate-300">{{ __('Margin') }}
            <b class="tabular-nums text-slate-900 dark:text-white" x-text="p > 0 && c > 0 ? (profit / p * 100).toFixed(1) + '%' : '—'"></b>
        </span>
    </div>
    <p x-show="c > 0 && p > 0 && profit < 0" x-cloak class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">
        <i class="bi bi-exclamation-triangle"></i> {{ __('Selling price is lower than buy price.') }}
    </p>
    @if ($set)
        <div x-show="c > 0" x-cloak class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Set margin') }}
            @foreach ([20, 30, 40, 50] as $m)
                <button type="button" @click="$wire.set('{{ $set }}', (c / {{ 1 - $m / 100 }}).toFixed(2))"
                    class="rounded-lg bg-white px-2.5 py-1 font-semibold text-indigo-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-indigo-300 dark:ring-white/10">{{ $m }}%</button>
            @endforeach
        </div>
    @endif
</div>
