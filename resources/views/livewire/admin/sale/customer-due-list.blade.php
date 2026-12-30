<div class="space-y-4">
    @include('livewire.admin.sale.partials.nav')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">{{ __('Total to collect') }}</p>
            <p class="text-3xl font-bold tabular-nums text-amber-600">
                {{ \App\Support\Money::format($totalDue, 'USD', $symbol) }}</p>
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Invoice, customer or phone') }}"
            class="w-full rounded-xl border-0 bg-white px-4 py-2.5 text-sm ring-1 ring-slate-200 sm:w-80 dark:bg-slate-900 dark:text-white dark:ring-white/10">
    </div>

    <ul wire:loading.class="pointer-events-none opacity-60"
        wire:target="search,invoice,from,to,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 rounded-2xl bg-white ring-1 ring-slate-200 dark:divide-white/5 dark:bg-slate-900 dark:ring-white/10">
        @forelse ($sales as $sale)
            <li wire:key="due-{{ $sale->id }}" class="flex items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                        {{ db_translation($sale->customer, 'name') ?? __('Walk-in') }}</p>
                    <p class="text-xs text-slate-500">{{ $sale->invoice_no }},
                        {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->diffForHumans() }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <b
                        class="tabular-nums text-slate-900 dark:text-white">{{ \App\Support\Money::format($sale->total - $sale->paid_amount, $sale->currency, $symbol) }}</b>
                    <a href="{{ route('admin.sales.show', $sale->id) }}" wire:navigate
                        class="rounded-lg bg-amber-500 px-3 py-2 text-xs font-bold text-white">{{ __('Collect') }}</a>
                </div>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">{{ __('No unpaid invoices.') }}</li>
        @endforelse
    </ul>
    <x-pill-pagination :paginator="$sales" />
</div>
