<div class="space-y-4">
    @include('livewire.admin.sale.partials.nav')
    <ul wire:loading.class="pointer-events-none opacity-60"
        wire:target="search,invoice,from,to,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 rounded-2xl bg-white ring-1 ring-slate-200 dark:divide-white/5 dark:bg-slate-900 dark:ring-white/10">
        @forelse ($quotations as $q)
            <li wire:key="q-{{ $q->id }}" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold text-slate-900 dark:text-white">
                        {{ (db_translation($q, 'name') ? db_translation($q, 'name') : __('Walk-in')) ?? __('Walk-in') }}
                    </p>
                    <p class="text-xs text-slate-500">{{ $q->quote_no }}, {{ __('valid until') }} {{ $q->valid_until }},
                        {{ __(ucfirst($q->status)) }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <b
                        class="tabular-nums text-slate-900 dark:text-white">{{ \App\Support\Money::format($q->total, 'USD', $symbol) }}</b>
                    @if ($q->status === 'open' && $this->scopedClientId)
                        <a href="{{ route('admin.sales.create', ['quotation' => $q->id]) }}"
                            class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white">{{ __('Sell') }}</a>
                        <button type="button" wire:click="cancel({{ $q->id }})"
                            wire:confirm="{{ __('Cancel this quotation?') }}"
                            class="text-xs font-semibold text-rose-600">{{ __('Cancel') }}<span wire:loading
                                wire:target="cancel({{ $q->id }})"
                                class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                        </button>
                    @endif
                </div>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">
                {{ __('No quotations yet. Save one from the selling screen.') }}</li>
        @endforelse
    </ul>
    <x-pill-pagination :paginator="$quotations" />
</div>
