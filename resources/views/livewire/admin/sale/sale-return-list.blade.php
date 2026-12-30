@php $box = 'rounded-2xl bg-white ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10 dark:text-white'; @endphp
<div class="space-y-4">
    @include('livewire.admin.sale.partials.nav')
    @if ($this->scopedClientId)
        <div class="{{ $box }} space-y-3 p-4">
            <input type="search" wire:model.live.debounce.400ms="invoice" placeholder="{{ __('Type the invoice number') }}"
                class="w-full rounded-xl border-0 bg-slate-50 text-sm ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
            @if ($sale)
                @foreach ($sale->items as $item)
                    <label wire:key="ri-{{ $item->id }}" class="flex items-center justify-between gap-3 text-sm">
                        <span>{{ $item->product_name_en }} {{ $item->variant_name_en }} <small class="text-slate-500">({{ __('sold') }} {{ $item->quantity }})</small></span>
                        <input type="number" min="0" max="{{ $item->quantity }}" wire:model="qty.{{ $item->id }}" placeholder="0"
                            class="w-20 rounded-lg border-0 bg-slate-50 text-center ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                    </label>
                @endforeach
                <input type="text" wire:model="reason" maxlength="255" placeholder="{{ __('Reason') }}"
                    class="w-full rounded-xl border-0 bg-slate-50 text-sm ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                @error('reason') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                <button type="button" wire:click="save" wire:confirm="{{ __('Return these items?') }}" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-rose-600 py-2.5 text-sm font-bold text-white">{{ __('Return items') }}</button>
            @elseif ($invoice !== '')
                <p class="text-sm text-slate-500">{{ __('No completed sale has this invoice number.') }}</p>
            @endif
        </div>
    @endif

    <ul class="{{ $box }} divide-y divide-slate-100 dark:divide-white/5">
        @forelse ($returns as $r)
            <li wire:key="r-{{ $r->id }}" class="flex justify-between gap-3 p-4 text-sm">
                <span><b>{{ $r->invoice_no }}</b> <span class="text-slate-500">{{ $r->reason }}</span></span>
                <span class="text-right tabular-nums">{{ \App\Support\Money::format($r->amount, 'USD', $symbol) }}
                    <small class="block text-slate-500">{{ __('Refunded') }} {{ \App\Support\Money::format($r->refund, 'USD', $symbol) }}</small></span>
            </li>
        @empty
            <li class="p-12 text-center text-sm text-slate-500">{{ __('No returns yet.') }}</li>
        @endforelse
    </ul>
    <x-pill-pagination :paginator="$returns" />
</div>
