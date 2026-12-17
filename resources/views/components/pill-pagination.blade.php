@props(['paginator', 'showPerPage' => true])

<div
    class="flex flex-wrap items-center justify-between gap-3 rounded-full bg-white px-4 py-2.5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
    {{-- Left: Previous / Next circle buttons --}}
    <div class="flex items-center gap-2">
        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span aria-disabled="true"
                class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full text-slate-300 dark:text-slate-600">
                <i class="bi bi-chevron-left text-base"></i>
            </span>
        @else
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" aria-label="{{ __('Previous') }}"
                class="flex h-10 w-10 items-center justify-center rounded-full text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi bi-chevron-left text-base"></i>
            </button>
        @endif

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                aria-label="{{ __('Next') }}"
                class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-600 text-white shadow-sm shadow-indigo-600/30 ring-4 ring-indigo-500/20 transition hover:bg-indigo-500 active:scale-95">
                <i class="bi bi-chevron-right text-base"></i>
            </button>
        @else
            <span aria-disabled="true"
                class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full bg-slate-100 text-slate-300 dark:bg-white/5 dark:text-slate-600">
                <i class="bi bi-chevron-right text-base"></i>
            </span>
        @endif
    </div>

    {{-- Right: Results count (+ optional per-page selector) --}}
    <div class="flex items-center gap-3 pr-1">
        <p class="text-sm font-medium tabular-nums text-slate-600 dark:text-slate-300">
            {{ __('Showing :to of :total results', [
                'to' => number_format((int) ($paginator->lastItem() ?? 0)),
                'total' => number_format((int) $paginator->total()),
            ]) }}
        </p>

        @if ($showPerPage)
            <select wire:model.live="perPage" aria-label="{{ __('Rows per page') }}"
                class="rounded-full border-0 bg-slate-100 py-1.5 pl-3 pr-7 text-xs font-semibold text-slate-600 ring-1 ring-slate-200/70 transition focus:ring-2 focus:ring-indigo-500 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                @foreach ([10, 25, 50, 100] as $pageSize)
                    <option value="{{ $pageSize }}">{{ $pageSize }} / {{ __('page') }}</option>
                @endforeach
            </select>
        @endif
    </div>
</div>
