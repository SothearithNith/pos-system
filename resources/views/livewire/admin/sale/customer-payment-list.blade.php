<div class="space-y-4">
    @include('livewire.admin.sale.partials.nav')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">{{ __('Received') }}</p>
            <p class="text-3xl font-bold tabular-nums text-emerald-600">
                {{ \App\Support\Money::format($received, 'USD', $symbol) }}</p>
        </div>
        <x-date-range from="from" to="to" />
    </div>

    <ul wire:loading.class="pointer-events-none opacity-60"
        wire:target="search,invoice,from,to,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 rounded-2xl bg-white ring-1 ring-slate-200 dark:divide-white/5 dark:bg-slate-900 dark:ring-white/10">
        @forelse ($rows as $p)
            @php $sale = $saleMap[$p->sale_id] ?? null; @endphp
            <li wire:key="pay-{{ $p->id }}" class="flex items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                        {{ db_translation($sale?->customer, 'name') ?? __('Walk-in') }}</p>
                    <p class="text-xs text-slate-500">
                        <a href="{{ route('admin.sales.show', $p->sale_id) }}" wire:navigate
                            class="text-indigo-600">{{ $sale?->invoice_no }}</a>,
                        {{ db_translation($p->paymentMethod, 'name') }},
                        {{ \Illuminate\Support\Carbon::parse($p->paid_at)->format('d M Y H:i') }}
                    </p>
                </div>
                <b
                    class="shrink-0 tabular-nums text-slate-900 dark:text-white">{{ \App\Support\Money::format($p->amount, $p->currency, $symbol) }}</b>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">{{ __('No payments in these dates.') }}</li>
        @endforelse
    </ul>
    <x-pill-pagination :paginator="$rows" />
</div>
