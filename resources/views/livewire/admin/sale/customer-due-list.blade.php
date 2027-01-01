<div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
    <div
        class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:border-white/10">
        <div class="flex items-center gap-3">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="bi bi-cash-coin"></i>
            </span>
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Total to collect') }}</p>
                <p class="text-2xl font-bold tabular-nums text-amber-600 dark:text-amber-400">
                    {{ \App\Support\Money::format($totalDue, 'USD', $symbol) }}
                </p>
            </div>
        </div>

        <div class="relative w-full sm:w-80">
            <i class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="search" wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Invoice, customer or phone') }}" class="pf-input pl-10">
        </div>
    </div>

    <ul wire:loading.class="pointer-events-none opacity-60" wire:target="search,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 transition-opacity dark:divide-white/5">
        @forelse ($sales as $sale)
            <li wire:key="due-{{ $sale->id }}"
                class="flex flex-col gap-3 px-4 py-3.5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:hover:bg-white/5">
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300">
                        <i class="bi bi-receipt"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900 dark:text-white">
                            {{ db_translation($sale->customer, 'name') ?: __('Walk-in') }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            <span class="font-mono">{{ $sale->invoice_no }}</span> ·
                            {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->diffForHumans() }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-between gap-4 sm:justify-end">
                    <b class="text-base tabular-nums text-slate-900 dark:text-white">
                        {{ \App\Support\Money::format($sale->total - $sale->paid_amount, $sale->currency, $symbol) }}
                    </b>
                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                        class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">
                        {{ __('Collect') }}
                    </a>
                </div>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">
                <i class="bi bi-check-circle mb-2 block text-3xl text-emerald-400"></i>
                {{ __('No unpaid invoices.') }}
            </li>
        @endforelse
    </ul>

    @if ($sales->hasPages())
        <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <x-pill-pagination :paginator="$sales" />
        </div>
    @endif
</div>
