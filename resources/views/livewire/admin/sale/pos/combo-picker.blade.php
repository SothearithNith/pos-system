@php $product = $catalog['product']; @endphp
<div class="{{ $card }} space-y-5 p-5">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="truncate text-lg font-bold text-slate-900 dark:text-white">{{ db_translation($product, 'name') }}
            </h2>
            <p class="text-xs text-slate-500">{{ __('Choose the size for each combo item.') }}</p>
        </div>
        <button type="button" wire:click="backToProducts" class="{{ $soft }} !px-3.5 !py-2"><i
                class="bi bi-arrow-left"></i> {{ __('Back') }}</button>
    </div>

    @foreach ($pickerLines ?? [] as $rows)
        @php $group = $rows->first()->group_no; @endphp
        <div wire:key="pl-{{ $rows->first()->variant_id }}" class="space-y-2">
            <h3 class="text-sm font-bold text-slate-700 dark:text-slate-200">
                {{ $rows->first()->group_name ?: $rows->first()->variant->product->name_en }}
                <span class="font-normal text-slate-400">× {{ $rows->first()->quantity }}</span>
            </h3>
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
                @foreach ($rows->filter(fn($r) => (int) $r->variant->product->type === 1 || ($pickerStock[$r->variant_id] ?? 0) >= $r->quantity) as $row)
                    @php
                        $v = $row->variant;
                        $stock = (int) $v->product->type === 1 ? null : $pickerStock[$v->id] ?? 0;
                        $out = $stock !== null && $stock < $row->quantity;
                        $on = $group === null || ($picks[$group] ?? null) === $v->id;
                    @endphp
                    <button type="button" wire:key="po-{{ $v->id }}" aria-pressed="{{ $on ? 'true' : 'false' }}"
                        @if ($group !== null) wire:click="pick({{ $group }}, '{{ $v->id }}')" @endif
                        @disabled($out)
                        class="flex items-center gap-3 rounded-2xl p-2.5 text-left transition {{ $on ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/15' : 'ring-1 ring-slate-200 hover:ring-indigo-300 dark:ring-white/10' }} {{ $out ? 'cursor-not-allowed opacity-50' : '' }}">
                        @if ($pickerImages[$v->id] ?? null)
                            <img src="{{ $pickerImages[$v->id] }}" alt=""
                                class="h-12 w-12 shrink-0 rounded-xl object-cover">
                        @else
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-white/5"><i
                                    class="bi bi-image"></i></span>
                        @endif
                        <span class="min-w-0">
                            <span
                                class="block truncate text-sm font-bold text-slate-900 dark:text-white">{{ collect([db_translation($v->color, 'name'), db_translation($v->size, 'name')])->filter()->implode(' / ') ?:db_translation($v->product, 'name') }}</span>
                            <span class="block truncate text-[11px] text-slate-400">{{ $v->sku }}</span>
                            @if ($stock !== null)
                                <span
                                    class="block text-xs {{ $out ? 'font-bold text-rose-600' : 'text-slate-500' }}">{{ $out ? __('Out of stock') : __(':n in stock', ['n' => $stock]) }}</span>
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endforeach

    <button type="button" wire:click="addCombo" wire:loading.attr="disabled"
        class="{{ $primary }} w-full">{{ __('Add to order') }}<span wire:loading wire:target="addCombo"
            class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
    </button>
</div>
