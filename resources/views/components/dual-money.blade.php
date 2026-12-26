@props(['usd' => 0, 'rate' => 0, 'currency' => 'USD', 'size' => 'text-sm'])
@php $riel = $currency === 'USD' ? \App\Support\Money::riel($usd, $rate) : null; @endphp
<span {{ $attributes->class('inline-flex flex-col items-end gap-0.5 tabular-nums') }}>
    <span class="{{ $size }} font-bold">{{ \App\Support\Money::format($usd, $currency) }}</span>
    @if ($riel)
        <span class="rounded-md bg-emerald-50 px-1.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">≈ {{ $riel }}</span>
    @endif
</span>
