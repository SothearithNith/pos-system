<div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
    <div
        class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:border-white/10">
        <div class="flex items-center gap-3">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="bi bi-wallet2"></i>
            </span>
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Received') }}</p>
                <p class="text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                    {{ \App\Support\Money::format($received, 'USD', $symbol) }}
                </p>
            </div>
        </div>
        <x-date-range from="from" to="to" />
    </div>

    <ul wire:loading.class="pointer-events-none opacity-60" wire:target="from,to,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 transition-opacity dark:divide-white/5">
        @forelse ($rows as $p)
            @php $sale = $saleMap[$p->sale_id] ?? null; @endphp
            <li wire:key="pay-{{ $p->id }}"
                class="flex items-center justify-between gap-3 px-4 py-3.5 transition hover:bg-slate-50 sm:px-5 dark:hover:bg-white/5">
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300">
                        <i class="bi bi-arrow-down-left"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                            {{ db_translation($sale?->customer, 'name') ?: __('Walk-in') }}
                        </p>
                        <div
                            class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <a href="{{ route('admin.sales.show', $p->sale_id) }}" wire:navigate
                                class="font-mono font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ $sale?->invoice_no }}
                            </a>
                            <span
                                class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                {{ db_translation($p->paymentMethod, 'name') }}
                            </span>
                            <span>{{ \Illuminate\Support\Carbon::parse($p->paid_at)->format('d M Y H:i') }}</span>
                        </div>
                    </div>
                </div>

                <b class="shrink-0 text-base tabular-nums text-slate-900 dark:text-white">
                    {{ \App\Support\Money::format($p->amount, $p->currency, $symbol) }}
                </b>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">
                <i class="bi bi-wallet2 mb-2 block text-3xl text-slate-300 dark:text-slate-600"></i>
                {{ __('No payments in these dates.') }}
            </li>
        @endforelse
    </ul>

    @if ($rows->hasPages())
        <div
            class="rounded-b-2xl border-t border-slate-100 bg-slate-50/60 px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <x-pill-pagination :paginator="$rows" />
        </div>
    @endif
</div>
