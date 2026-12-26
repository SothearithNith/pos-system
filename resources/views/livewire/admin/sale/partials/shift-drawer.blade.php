@php
    $d = \App\Support\ShiftCash::expected($s);
    $riel = fn($v) => number_format((float) $v) . '៛';
    $closed = $s->status === 'closed';
    $rows = [
        [__('Opening cash'), $s->opening_cash, $s->opening_cash_khr],
        [__('Cash received'), $d['in_usd'], $d['in_khr']],
        [__('Change given'), -$d['out_usd'], -$d['out_khr']],
        [__('Expected in drawer'), $closed ? $s->expected_cash : $d['usd'], $closed ? $s->expected_cash_khr : $d['khr']],
    ];
    if ($closed) {
        $rows[] = [__('Counted cash'), $s->closing_cash, $s->closing_cash_khr];
        $rows[] = [__('Difference'), $s->difference, $s->difference_khr];
    }
@endphp
<div class="overflow-hidden rounded-2xl ring-1 ring-slate-200/70 dark:ring-white/10">
    <table class="w-full text-sm tabular-nums text-slate-700 dark:text-slate-200">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/[0.03]">
            <tr>
                <th class="px-4 py-2.5 text-left">{{ __('Cash drawer') }}</th>
                <th class="px-4 py-2.5 text-right">USD</th>
                <th class="px-4 py-2.5 text-right">KHR</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach ($rows as [$name, $usd, $khr])
                <tr>
                    <td class="px-4 py-2.5">{{ $name }}</td>
                    <td class="px-4 py-2.5 text-right font-semibold">{{ $money($usd) }}</td>
                    <td class="px-4 py-2.5 text-right font-semibold text-emerald-600">{{ $riel($khr) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
