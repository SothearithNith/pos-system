@php
    $rate = $dueRate > 0 ? $dueRate : 1;
    $paid = round(
        collect($payments)->sum(function ($p) use ($dueCurrency, $rate) {
            $cur = strtoupper($p['currency'] ?: $dueCurrency);
            $payRate = $cur === $dueCurrency ? $rate : (float) $p['exchange_rate'];

            return round(((float) $p['amount'] * $payRate) / $rate, 2);
        }),
        2,
    );
    $balance = round((float) $due - $paid, 2);
@endphp

<div class="space-y-2">
    <span class="{{ $label }}">{{ __('Payment') }}</span>

    <div class="flex flex-wrap gap-2">
        @foreach ($methods as $method)
            <button type="button" wire:key="method-{{ $method->id }}"
                wire:click="pay('{{ $method->id }}', {{ max($balance, 0) }})" class="{{ $soft }}">
                <i class="bi {{ $method->is_cash ? 'bi-cash' : 'bi-credit-card' }}"></i> {{ $method->name_en }}
            </button>
        @endforeach
    </div>

    @foreach ($payments as $k => $payment)
        <div wire:key="payment-{{ $k }}" x-data="{ more: @js($payment['currency'] !== '' || $payment['reference_no'] !== '') }"
            class="rounded-2xl bg-white p-3 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
            <div class="flex items-center gap-2">
                <span
                    class="w-20 shrink-0 truncate text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $methods->firstWhere('id', $payment['payment_method_id'])?->name_en }}</span>
                <input type="number" step="0.01" min="0"
                    wire:model.live.debounce.400ms="payments.{{ $k }}.amount" placeholder="0.00"
                    aria-label="{{ __('Amount') }}" class="{{ $input }} tabular-nums">
                <button type="button" @click="more = !more" aria-label="{{ __('More') }}"
                    class="{{ $iconBtn }}"><i class="bi bi-three-dots"></i></button>
                <button type="button" wire:click="removePayment({{ $k }})"
                    aria-label="{{ __('Remove') }}" class="{{ $iconBtn }}"><i class="bi bi-x-lg"></i></button>
            </div>
            <div x-show="more" x-cloak class="mt-2 grid grid-cols-3 gap-2">
                <input type="text" maxlength="3"
                    wire:model.live.debounce.500ms="payments.{{ $k }}.currency"
                    placeholder="{{ $dueCurrency }}" aria-label="{{ __('Currency') }}"
                    class="{{ $input }} uppercase">
                <input type="number" step="any"
                    wire:model.live.debounce.500ms="payments.{{ $k }}.exchange_rate"
                    placeholder="{{ __('Rate') }}" class="{{ $input }}">
                <input type="text" wire:model="payments.{{ $k }}.reference_no"
                    placeholder="{{ __('Reference') }}" class="{{ $input }}">
            </div>
        </div>
    @endforeach

    @error('payments')
        <p class="text-xs text-rose-500">{{ $message }}</p>
    @enderror

    @if ($payments)
        <p
            class="flex justify-between rounded-xl px-3.5 py-2 text-sm font-semibold {{ $balance > 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
            <span>{{ $balance > 0 ? __('Remaining') : __('Change') }}</span>
            <span class="tabular-nums">{{ $money(abs($balance), $dueCurrency) }}</span>
        </p>
    @endif
</div>
