@php
    $code = strtoupper($currency ?: 'USD');
    $total = (float) ($quote['total'] ?? 0);
    $paid = $payMode === 'due' ? 0 : (float) ($summary['paid'] ?? 0);
    $change = $payMode === 'due' ? 0 : (float) ($summary['change'] ?? max(round($paid - $total, 2), 0));
    $remaining = max(round($total - $paid, 2), 0);
    $paidPct = $total > 0 ? min(100, round(($paid / $total) * 100)) : 0;
    $count = collect($items)->sum(fn($i) => (int) $i['quantity']);

    $money = fn($v, $c = 'USD') => ($c === 'USD' ? $symbol : '') .
        number_format((float) $v, 2) .
        ($c === 'USD' ? '' : ' ' . $c);
    $hex = fn($c) => preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $c) ? '#' . ltrim($c, '#') : null;
    $off = fn($type, $value) => $type === 'percent'
        ? rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%'
        : $money($value, $code);
    $sourceName = fn($src) => match ($src) {
        'group' => __('Group discount'),
        'customer' => __('Customer discount'),
        'promotion' => trim($coupon_code) !== '' ? __('Coupon') : __('Auto discount'),
        'manual' => __('Order discount'),
        default => __('Discount'),
    };
    $discountFor = function (?array $q) use ($sourceName): string {
        if (!$q) {
            return __('Discount');
        }
        $label = $q['discount_name'] ?: $sourceName($q['source'] ?? null);
        $scope = match ($q['discount_scope'] ?? null) {
            'product' => __('Product'),
            'category' => __('Category'),
            default => null,
        };
        if ($scope && !empty($q['discount_target'])) {
            return "{$label} ({$scope}: {$q['discount_target']})";
        }
        if ($scope) {
            return "{$label} ({$scope})";
        }
        return $label;
    };
    $typeBadge = fn($t) => match ((int) $t) {
        1 => ['label' => __('Service'), 'icon' => 'bi-stars', 'class' => 'bg-sky-500/90 text-white'],
        2 => ['label' => __('Combo'), 'icon' => 'bi-boxes', 'class' => 'bg-violet-600/90 text-white'],
        default => null,
    };

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $primary = 'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition
                hover:brightness-110 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none';
    $soft = 'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200
             disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $pill = fn($active) => 'shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition ' .
        ($active
            ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25'
            : 'bg-white text-slate-600 ring-1 ring-slate-200/80 hover:ring-indigo-300 dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10');

    $cdApplied =
        $customerDiscount &&
        collect($quote['applied_discounts'] ?? [])->contains('source', $customerDiscount['source']);
    $typeTabs = ['' => __('All'), '0' => __('Standard'), '1' => __('Service'), '2' => __('Combo')];
@endphp

<div class="space-y-5 pb-24 lg:pb-0">
    @include('livewire.admin.sale.partials.loading')

    @include('livewire.admin.sale.pos.header')
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_25rem]">

        {{-- LEFT PANEL --}}
        <div class="min-w-0 space-y-4">
            @if ($step === 'pay')
                @include('livewire.admin.sale.pos.payment')
            @elseif ($catalog['product'])
                @include(
                    (int) $catalog['product']->type === 2
                        ? 'livewire.admin.sale.pos.combo-picker'
                        : 'livewire.admin.sale.pos.variants')
            @else
                @include('livewire.admin.sale.pos.products')
            @endif
        </div>

        @include('livewire.admin.sale.pos.cart')
    </div>
    @include('livewire.admin.sale.pos.mobile-bar')
</div>
