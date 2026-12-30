@foreach ($comboLines[$item['variant_id']] ?? [] as $group => $rows)
    @php $picked = $item['choices'][$group] ?? null; @endphp
    <fieldset wire:key="combo-{{ $item['variant_id'] }}-{{ $group }}"
        class="mt-2 rounded-xl p-2 {{ $picked ? 'bg-slate-50 dark:bg-white/5' : 'bg-amber-50 ring-1 ring-amber-300 dark:bg-amber-500/10' }}">
        <p class="mb-1.5 flex justify-between gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
            <span class="truncate">{{ $rows->first()->group_name ?: $rows->first()->variant->product->name_en }}</span>
            @unless ($picked)
                <span class="shrink-0 text-amber-700 dark:text-amber-300">{{ __('Choose one') }}</span>
            @endunless
        </p>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($rows as $row)
                <button type="button" @disabled($step !== 'shop')
                    wire:click="choose({{ $k }}, {{ $group }}, '{{ $row->variant_id }}')"
                    aria-pressed="{{ $picked === $row->variant_id ? 'true' : 'false' }}"
                    class="min-h-9 min-w-10 rounded-lg px-3 text-xs font-bold ring-1 {{ $picked === $row->variant_id ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-700 ring-slate-200 hover:ring-indigo-400 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10' }}">
                    {{ collect([db_translation($row->variant->color, 'name'), db_translation($row->variant->size, 'name')])->filter()->implode(' ') ?:db_translation($row->variant->product, 'name') }}
                </button>
            @endforeach
        </div>
    </fieldset>
@endforeach
