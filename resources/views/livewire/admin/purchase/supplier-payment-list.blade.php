@php
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    $money = fn($v, $cur) => $cur === 'KHR' ? number_format((float) $v, 0) . ' ៛' : '$' . number_format((float) $v, 2);
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-2 gap-3">
        @foreach (['USD', 'KHR'] as $cur)
            <div class="pf-card !p-4">
                <p class="text-xs text-slate-500">{{ __('Paid in') }} {{ $cur }}</p>
                <p class="text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                    {{ $money($totals[$cur] ?? 0, $cur) }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3 dark:border-white/10">
            <div class="relative min-w-[12rem] flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search number or supplier…') }}" class="pf-input pl-10 pr-10">
                <span wire:loading wire:target="search"
                    class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
            </div>
            <div class="w-full sm:w-60"><x-date-range from="from" to="to" /></div>
            @if ($search !== '' || $from || $to)
                <button type="button" wire:click="clearFilters" aria-label="{{ __('Reset') }}"
                    title="{{ __('Reset') }}" class="pf-icon-btn"><i class="bi bi-arrow-counterclockwise"
                        wire:loading.remove wire:target="clearFilters"></i><span wire:loading wire:target="clearFilters"
                        class="{{ $spinner }}"></span></button>
            @endif
        </div>
        <div wire:loading.delay.short class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        <ul class="divide-y divide-slate-100 dark:divide-white/5" wire:loading.class="pointer-events-none opacity-60">
            @forelse ($payments as $payment)
                @php $po = $purchases->get($payment->{$key}); @endphp
                <li wire:key="pay-{{ $payment->id }}" class="flex flex-wrap items-center gap-3 p-4">
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15"><i
                            class="bi bi-cash-coin"></i></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                            {{ $po?->supplier?->name_en ?? '—' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $po?->purchase_no }},
                            {{ \Illuminate\Support\Carbon::parse($payment->paid_at)->format('d M Y') }},
                            {{ $payment->paymentMethod?->name_en }} {{ $payment->reference_no }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ $money($payment->amount, $payment->currency) }}</p>
                        @if ($payment->usd_to_khr)
                            <p class="text-xs text-slate-400">$1 = {{ number_format($payment->usd_to_khr) }} ៛</p>
                        @endif
                    </div>
                </li>
            @empty
                <li class="py-16 text-center text-sm text-slate-500"><i
                        class="bi bi-cash-coin mb-2 block text-3xl text-slate-300"></i>{{ __('No payments found') }}
                </li>
            @endforelse
        </ul>
        @if ($payments->isNotEmpty())
            <div class="rounded-b-2xl border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination
                    :paginator="$payments" /></div>
        @endif
    </div>
</div>
