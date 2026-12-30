<div class="flex items-center justify-between gap-3">
    <dt>
        <select wire:model.live="tax_id" @disabled($step !== 'shop') aria-label="{{ __('Tax') }}"
            class="rounded-lg border-0 bg-white py-1.5 pl-2 pr-8 text-xs font-semibold ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:text-slate-200 dark:ring-white/10">
            <option value="">{{ __('No tax') }}</option>
            @foreach ($taxes as $t)
                <option value="{{ $t->id }}">{{ db_translation($t, 'name') }}
                    {{ (float) $t->rate }}%{{ $t->tax_type === 'inclusive' ? ' (' . __('included') . ')' : '' }}
                </option>
            @endforeach
        </select>
    </dt>
    <dd class="tabular-nums">{{ $money($quote['tax']['tax_amount'] ?? 0, $code) }}</dd>
</div>
