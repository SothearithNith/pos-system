@php
    $vpImg = $productImg($variantProduct);
    $isHex = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c);
    $unit = $units[$variantProduct->unit_id] ?? null;
    $tracksStock = (int) $variantProduct->type === 0;
    $hasSerial = $tracksStock && $variantProduct->has_serial;
    $totalOnHand = (int) $variantStocks->flatten(1)->sum('quantity');
@endphp

@php
    $screen = $showVariantForm ? ($variantId ? 'edit' : 'add') : ($serialVariant ? 'serials' : 'list');
    $back = ['edit' => 'resetVariantForm', 'add' => 'resetVariantForm', 'serials' => 'closeSerials'][$screen] ?? null;
    $heading =
        ['edit' => __('Edit variant'), 'add' => __('Add colors / sizes'), 'serials' => __('Serial numbers')][$screen] ??
        $variantProduct->name_en;
@endphp

<div wire:key="vmodal-{{ $variantProduct->id }}" x-data @keydown.escape.window="$wire.{{ $back ?? 'closeVariants' }}()"
    class="fixed inset-0 z-[60] flex items-start justify-center p-3 sm:p-6 sm:pt-10">
    <div class="absolute inset-0 bg-slate-900/40 dark:bg-black/70"></div>

    <div role="dialog" aria-modal="true" aria-label="{{ $heading }}"
        class="relative flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_-12px_rgba(15,23,42,0.45)] ring-1 ring-slate-300 dark:bg-slate-900 dark:ring-white/25">

        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10">
            @if ($back)
                <button type="button" wire:click="{{ $back }}" aria-label="{{ __('Back') }}"
                    class="pf-icon-btn"><i class="bi bi-arrow-left"></i></button>
            @elseif ($vpImg)
                <img src="{{ $vpImg }}" alt="" class="h-11 w-11 shrink-0 rounded-xl object-cover">
            @else
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">{{ $letters($variantProduct) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $heading }}</h2>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                    @if ($back)
                        {{ $variantProduct->name_en }}
                    @else
                        {{ trans_choice('{0} No variants|{1} :count variant|[2,*] :count variants', $variants->count()) }}
                        @if ($tracksStock)
                            , {{ __('On hand') }}: {{ $totalOnHand }} {{ $unit?->short_name }}
                        @endif
                    @endif
                </p>
            </div>
            <button type="button" wire:click="closeVariants" aria-label="{{ __('Close') }}" class="pf-icon-btn"><i
                    class="bi bi-x-lg"></i></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            @if ($screen === 'list')
                @include('livewire.admin.catalog.partials.variant-table')
            @elseif ($screen === 'serials')
                @include('livewire.admin.catalog.partials.serial-panel')
            @else
                @include('livewire.admin.catalog.partials.' . ($screen === 'edit' ? 'variant-form' : 'variant-quick'))
            @endif
        </div>
    </div>
</div>
