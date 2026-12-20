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
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="$set('collapsed', false)" class="{{ $btnSubtle }}">
                <i class="bi bi-arrows-expand"></i> {{ __('Expand') }}
            </button>
            <button type="button" wire:click="$set('collapsed', true)" class="{{ $btnSubtle }}">
                <i class="bi bi-arrows-collapse"></i> {{ __('Collapse') }}
            </button>
        </div>

        <button type="button" wire:click="save" wire:loading.attr="disabled" class="{{ $btnPrimary }}">
            <i class="bi bi-check2-circle"></i> {{ __('Save exchange rate') }}
        </button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 px-4 py-3 text-xs font-medium text-rose-600 ring-1 ring-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/20">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl bg-slate-50/70 ring-1 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/10">
        <div class="flex items-center justify-between px-4 py-3.5 sm:px-5">
            <button type="button" wire:click="$toggle('collapsed')" class="flex flex-1 items-center gap-3 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-base text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <i class="bi bi-currency-exchange"></i>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Currency & rate') }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Set default currency and conversion rate for POS & payments') }}
                    </p>
                </div>
            </button>

            <button type="button" wire:click="$toggle('collapsed')"
                class="rounded-xl p-2 text-slate-400 transition hover:bg-white hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi {{ $collapsed ? 'bi-chevron-down' : 'bi-chevron-up' }}"></i>
            </button>
        </div>

        @unless ($collapsed)
            <div class="space-y-4 border-t border-slate-200/70 bg-white/60 p-4 dark:border-white/10 dark:bg-slate-950/30 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="{{ $label }}">{{ __('Base currency') }}</label>
                        <select wire:model.live="baseCurrency" class="{{ $input }}">
                            <option value="USD">USD ($)</option>
                            <option value="KHR">KHR (៛)</option>
                            <option value="THB">THB (฿)</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $label }}">{{ __('Secondary currency') }}</label>
                        <select wire:model.live="secondaryCurrency" class="{{ $input }}">
                            <option value="KHR">KHR (៛)</option>
                            <option value="USD">USD ($)</option>
                            <option value="THB">THB (฿)</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $label }}">
                            {{ __('Rate (1 :base = ? :sec)', ['base' => $baseCurrency, 'sec' => $secondaryCurrency]) }}
                        </label>
                        <input type="number" step="0.0001" min="0.0001" wire:model.live="exchangeRate"
                            class="{{ $input }} font-semibold tabular-nums">
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ([4000, 4050, 4100] as $presetRate)
                                <button type="button" wire:click="setPresetRate({{ $presetRate }})"
                                    class="rounded-lg bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-indigo-300">
                                    {{ number_format($presetRate) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="{{ $label }}">{{ __('KHR rounding') }}</label>
                        <select wire:model.live="khmerDecimals" class="{{ $input }}">
                            <option value="0">{{ __('Whole Riel (4,100 ៛)') }}</option>
                            <option value="2">{{ __('2 decimals (4,100.00 ៛)') }}</option>
                        </select>
                    </div>
                </div>

                @php
                    $rateVal = max((float) $exchangeRate, 0.0001);
                    $converted = $baseCurrency === 'USD' && $secondaryCurrency === 'KHR'
                        ? number_format(10 * $rateVal, (int) $khmerDecimals) . ' ៛'
                        : number_format(10 * $rateVal, 2) . ' ' . $secondaryCurrency;
                @endphp

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 dark:bg-slate-900/70 dark:ring-white/10">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <i class="bi bi-calculator"></i>
                        </span>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                {{ __('Live preview') }}
                            </p>
                            <p class="text-sm font-bold text-slate-900 dark:text-white tabular-nums">
                                10 {{ $baseCurrency }} = {{ $converted }}
                            </p>
                        </div>
                    </div>

                    <span class="rounded-lg bg-emerald-50 px-3 py-1 font-mono text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        1 {{ $baseCurrency }} = {{ rtrim(rtrim(number_format($rateVal, 4), '0'), '.') }} {{ $secondaryCurrency }}
                    </span>
                </div>
            </div>
        @endunless
    </div>
</div>
