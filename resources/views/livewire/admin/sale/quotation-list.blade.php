<div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
    <ul wire:loading.class="pointer-events-none opacity-60"
        wire:target="search,invoice,from,to,gotoPage,nextPage,previousPage"
        class="divide-y divide-slate-100 transition-opacity dark:divide-white/5">
        @forelse ($quotations as $q)
            @php
                $badge = match ($q->status) {
                    'open' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
                    'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
                    default => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
                };
            @endphp
            <li wire:key="q-{{ $q->id }}"
                class="flex flex-col gap-3 px-4 py-3.5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:hover:bg-white/5">
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                        <i class="bi bi-file-earmark-text"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                {{ db_translation($q, 'name') ?: __('Walk-in') }}
                            </p>
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $badge }}">
                                {{ __(ucfirst($q->status)) }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ $q->quote_no }} · {{ __('valid until') }} {{ $q->valid_until }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-between gap-4 pl-13 sm:justify-end sm:pl-0">
                    <b class="text-base tabular-nums text-slate-900 dark:text-white">
                        {{ \App\Support\Money::format($q->total, 'USD', $symbol) }}
                    </b>
                    @if ($q->status === 'open' && $this->scopedClientId)
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="askCancel({{ $q->id }})"
                                wire:loading.attr="disabled" wire:target="askCancel({{ $q->id }})"
                                class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                                {{ __('Cancel') }}
                                <span wire:loading wire:target="askCancel({{ $q->id }})"
                                    class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                            </button>
                            <a href="{{ route('admin.sales.create', ['quotation' => $q->id]) }}"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500">
                                {{ __('Sell') }}
                            </a>
                        </div>
                    @endif
                </div>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">
                <i class="bi bi-file-earmark-text mb-2 block text-3xl text-slate-300 dark:text-slate-600"></i>
                {{ __('No quotations yet. Save one from the selling screen.') }}
            </li>
        @endforelse
    </ul>

    @if ($quotations->hasPages())
        <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-3 dark:border-white/5 dark:bg-white/5">
            <x-pill-pagination :paginator="$quotations" />
        </div>
    @endif
</div>
