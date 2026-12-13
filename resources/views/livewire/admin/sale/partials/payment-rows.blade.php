@php
    $field =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10';
    $cur = $summary['currency'];
    $balance = $summary['balance'];
    $quick = $cur === 'USD' ? [5, 10, 20, 50, 100] : [];
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ($methods as $method)
            <button type="button" wire:key="method-{{ $method->id }}"
                wire:click="pay('{{ $method->id }}', {{ max($balance, 0) }})"
                class="flex flex-col items-center gap-2 rounded-2xl p-4 ring-1 ring-slate-200 transition hover:bg-indigo-50 hover:ring-indigo-400 dark:ring-white/10 dark:hover:bg-indigo-500/10">
                <i
                    class="bi {{ $method->is_cash ? 'bi-cash-stack' : 'bi-qr-code' }} text-2xl text-indigo-600 dark:text-indigo-300"></i>
                <span class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $method->name_en }}</span>
            </button>
        @endforeach
    </div>

    @foreach ($payments as $k => $payment)
        @php $method = $methods->firstWhere('id', $payment['payment_method_id']); @endphp
        <div wire:key="payment-{{ $k }}" x-data="{ more: @js($payment['currency'] !== '' || $payment['reference_no'] !== '') }"
            class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <div class="mb-2 flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $method?->name_en }}</span>
                <span class="flex gap-1">
                    <button type="button" @click="more = !more"
                        class="rounded-lg px-2 py-1 text-xs font-semibold text-indigo-600 dark:text-indigo-300">{{ __('Currency / ref') }}</button>
                    <button type="button" wire:click="removePayment({{ $k }})"
                        aria-label="{{ __('Remove') }}"
                        class="rounded-lg px-2 py-1 text-slate-400 hover:text-rose-500"><i
                            class="bi bi-x-lg"></i></button>
                </span>
            </div>
            <input type="number" step="0.01" min="0" inputmode="decimal"
                wire:model.live.debounce.400ms="payments.{{ $k }}.amount" placeholder="0.00"
                aria-label="{{ __('Amount') }}"
                class="{{ $field }} text-right text-2xl font-bold tabular-nums">

            @if ($method?->is_cash && $quick)
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($quick as $q)
                        <button type="button" wire:click="setAmount({{ $k }}, {{ $q }})"
                            class="flex-1 rounded-lg bg-slate-100 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300">{{ $symbol }}{{ $q }}</button>
                    @endforeach
                </div>
            @endif

            <div x-show="more" x-cloak class="mt-2 grid grid-cols-3 gap-2">
                <input type="text" maxlength="3"
                    wire:model.live.debounce.500ms="payments.{{ $k }}.currency"
                    placeholder="{{ $cur }}" aria-label="{{ __('Currency') }}"
                    class="{{ $field }} uppercase">
                <input type="number" step="any"
                    wire:model.live.debounce.500ms="payments.{{ $k }}.exchange_rate"
                    placeholder="{{ __('Rate') }}" class="{{ $field }}">
                <input type="text" wire:model="payments.{{ $k }}.reference_no"
                    placeholder="{{ __('Reference') }}" class="{{ $field }}">
            </div>
        </div>
    @endforeach

    @if ($errors->any())
        <ul class="rounded-xl bg-rose-50 px-3.5 py-2 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($payments)
        <div
            class="flex items-center justify-between rounded-2xl px-4 py-3 font-semibold {{ $balance > 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
            <span>{{ $balance > 0 ? __('Remaining') : __('Change') }}</span>
            <span
                class="text-xl tabular-nums">{{ $cur === 'USD' ? $symbol : '' }}{{ number_format(abs($balance), 2) }}
                {{ $cur === 'USD' ? '' : $cur }}</span>
        </div>
    @endif
</div>
