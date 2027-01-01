@php
    $compact = $compact ?? false;
    $field =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:focus:bg-slate-800';
    $cur = $summary['currency'];
    $due = $summary['due'];
    $balance = $summary['balance'];
    $fmt = fn($v) => \App\Support\Money::format(abs((float) $v), $cur, $symbol);

    $typeIcon = [
        'cash' => 'bi-cash-stack',
        'bank' => 'bi-bank',
        'qr' => 'bi-qr-code',
        'card' => 'bi-credit-card',
        'wallet' => 'bi-wallet2',
        'credit' => 'bi-receipt',
    ];
    $iconOf = fn($m) => $typeIcon[$m?->type] ?? ($m?->is_cash ? 'bi-cash-stack' : 'bi-three-dots');
    $payment = $payments[0] ?? null;
    $selected = $payment ? $methods->firstWhere('id', $payment['payment_method_id']) : null;
    $isCash = (bool) $selected?->is_cash;
    $rate = $this->khrRate;
    $twoInputs = $isCash && $cur === 'USD' && $rate > 0;
    $quick = $isCash && $cur === 'USD' ? [5, 10, 20, 50, 100] : [];
@endphp

<div class="space-y-5">
    @if ($methods->isEmpty())
        <div
            class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
            <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
            <p>{{ __('No payment method is set up for this client. Add one in settings, then come back to complete the sale.') }}
            </p>
        </div>
    @else
        <div role="radiogroup" aria-label="{{ __('Payment method') }}">
            <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Pay with') }}</p>
            <div class="grid gap-2 {{ $compact ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3' }}">
                @foreach ($methods as $method)
                    @php $picked = $selected && $selected->id === $method->id; @endphp
                    <button type="button" role="radio" aria-checked="{{ $picked ? 'true' : 'false' }}"
                        wire:key="method-{{ $method->id }}"
                        wire:click="pay('{{ $method->id }}', {{ $due }})"
                        class="flex w-full items-center gap-3 rounded-2xl px-3.5 py-3 text-left ring-1 transition
                        {{ $picked ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/10' : 'bg-white ring-slate-200 hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10 dark:hover:ring-indigo-500/50' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg {{ $picked ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300' }}">
                            <i class="bi {{ $iconOf($method) }}"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-semibold leading-snug text-slate-900 dark:text-white">{{ db_translation($method, 'name') }}</span>
                            <span
                                class="block text-xs text-slate-500 dark:text-slate-400">{{ __(ucfirst($method->type ?: ($method->is_cash ? 'cash' : 'other'))) }}</span>
                        </span>
                        <span
                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] {{ $picked ? 'bg-indigo-600 text-white' : 'ring-2 ring-inset ring-slate-300 dark:ring-white/20' }}">
                            @if ($picked)
                                <i class="bi bi-check-lg"></i>
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($payment)
        <div wire:key="payment-0"
            class="space-y-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
            <div class="grid gap-3 {{ $twoInputs && !$compact ? 'sm:grid-cols-2' : 'grid-cols-1' }}">
                {{-- USD (or the sale currency) --}}
                <div>
                    <label for="pay-amount" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        {{ $isCash ? __('Received') : __('Amount') }} ({{ __($cur) }})
                    </label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl font-semibold text-slate-400 dark:text-slate-500">
                            {{ $cur === 'USD' ? $symbol : $cur }}
                        </span>
                        <x-number-input id="pay-amount" :decimals="$cur === 'KHR' ? 0 : 2"
                            wire:model.live.debounce.400ms="payments.0.amount"
                            placeholder="{{ $cur === 'KHR' ? '0' : '0.00' }}"
                            class="{{ $field }} !bg-white dark:!bg-slate-900 py-3.5 pl-12 text-right text-2xl font-bold tabular-nums" />
                    </div>
                </div>

                {{-- KHR: cash only --}}
                @if ($twoInputs)
                    <div wire:key="khr-input">
                        <label for="pay-khr"
                            class="mb-1 flex justify-between text-sm font-semibold text-slate-700 dark:text-slate-200">
                            <span>{{ __('Received') }} {{ __('(KHR)') }}</span>
                            <span class="text-xs font-normal text-slate-500 dark:text-slate-400">$1 =
                                {{ number_format($rate) }}៛</span>
                        </label>
                        <div class="relative">
                            <span
                                class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl font-semibold text-slate-400 dark:text-slate-500">៛</span>
                            <x-number-input id="pay-khr" :decimals="0"
                                wire:model.live.debounce.400ms="khrReceived" placeholder="0"
                                class="{{ $field }} !bg-white dark:!bg-slate-900 py-3.5 pl-12 text-right text-2xl font-bold tabular-nums" />
                        </div>
                    </div>
                @endif
            </div>

            @if ($isCash && $cur === 'USD' && $rate <= 0)
                <p class="text-xs text-amber-600 dark:text-amber-400">{{ __('Set an exchange rate to accept riel.') }}
                </p>
            @endif

            <div class="flex flex-wrap gap-1.5">
                <button type="button" wire:click="setAmount(0, {{ $summary['usd_needed'] }})"
                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-indigo-500">
                    {{ __('Exact') }} {{ $fmt($summary['usd_needed']) }}
                </button>
                @if ($due > 1)
                    <button type="button" wire:click="setAmount(0, {{ round($due / 2, 2) }})"
                        class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 ring-1 ring-amber-200/70 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20">
                        {{ __('Half') }} {{ $fmt(round($due / 2, 2)) }}
                    </button>
                @endif
                @foreach ($quick as $q)
                    <button type="button" wire:click="setAmount(0, {{ $q }})"
                        class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition-colors hover:bg-slate-100 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10 dark:hover:bg-slate-800">
                        {{ $symbol }}{{ $q }}
                    </button>
                @endforeach
                @if ($twoInputs)
                    <button type="button" wire:click="payRestInKhr({{ $due }}, '{{ $cur }}')"
                        class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ __('Rest in riel') }}
                    </button>
                    <button type="button" wire:click="payAllInKhr({{ $due }}, '{{ $cur }}')"
                        class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ __('All in riel') }}
                    </button>
                @endif
            </div>

            @if (!$isCash)
                <input type="text" wire:model="payments.0.reference_no" maxlength="100"
                    placeholder="{{ __('Reference (optional)') }}" class="{{ $field }}">
            @endif
        </div>
    @endif

    @if ($errors->any())
        <ul
            class="space-y-0.5 rounded-xl bg-rose-50 px-3.5 py-2.5 text-xs text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
            @foreach ($errors->all() as $error)
                <li>{{ __($error) }}</li>
            @endforeach
        </ul>
    @endif

    @if ($payment)
        @php $short = $balance > 0; @endphp
        <div
            class="flex items-center justify-between rounded-2xl px-4 py-3 {{ $short ? 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-200' : 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200' }}">
            <span class="flex items-center gap-2 text-sm font-semibold">
                <i class="bi {{ $short ? 'bi-hourglass-split' : 'bi-check-circle-fill' }}"></i>
                {{ $short ? __('Remaining due') : ($balance < 0 ? __('Change to give') : __('Paid in full')) }}
            </span>
            <span class="text-right text-xl font-bold tabular-nums">
                @if ($balance < 0 && $isCash && $rate > 0)
                    ${{ number_format($summary['change_split']['usd']) }} +
                    {{ number_format($summary['change_split']['khr']) }}៛
                @else
                    {{ $fmt($balance) }}
                    @if ($short && $rate > 0 && $cur === 'USD')
                        <small class="block text-xs">≈
                            {{ number_format(ceil(round($balance * $rate, 2) / 100) * 100) }}៛</small>
                    @endif
                @endif
            </span>
        </div>
        @if ($balance < 0 && $isCash && $rate > 0)
            @php $back = $summary['change_split']; @endphp
            <div wire:key="change-box"
                class="space-y-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                <div class="flex justify-between text-sm font-semibold text-slate-700 dark:text-slate-200">
                    <span>{{ __('Give back') }} {{ $fmt($balance) }}</span>
                    <span class="text-xs font-normal text-slate-500 dark:text-slate-400">$1 =
                        {{ number_format($rate) }}៛</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ __('USD') }}
                        <x-number-input wire:model.live.debounce.400ms="changeUsd" placeholder="{{ $back['usd'] }}"
                            class="{{ $field }} mt-1 text-right text-xl font-bold tabular-nums" />
                    </label>

                    <label class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ __('KHR') }}
                        <x-number-input :decimals="0" wire:model.live.debounce.400ms="changeKhr"
                            placeholder="{{ number_format($back['khr']) }}"
                            class="{{ $field }} mt-1 text-right text-xl font-bold tabular-nums" />
                    </label>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="changeIn('USD')"
                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white">{{ __('Change in USD') }}</button>
                    <button type="button" wire:click="changeIn('KHR')"
                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">{{ __('Change in riel') }}</button>
                </div>
                <p
                    class="text-sm font-semibold {{ $back['ok'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-300' }}">
                    @if ($back['ok'])
                        ✓ ${{ $back['usd'] }} + {{ number_format($back['khr']) }}៛
                    @else
                        {{ $back['diff'] > 0 ? __('Still to give') : __('Too much') }}
                        {{ number_format(abs($back['diff'])) }}៛
                    @endif
                </p>
            </div>
        @endif
        @if ($short && $summary['paid'] > 0)
            <p class="px-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Completing now records a partial payment; the rest stays as due balance.') }}
            </p>
        @endif
    @endif
</div>
