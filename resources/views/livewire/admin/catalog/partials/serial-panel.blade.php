<div class="space-y-4 p-5">
    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
        {{ collect([$serialVariant->color?->name_en, $serialVariant->size?->name_en, $serialVariant->sku])->filter()->implode(' / ') }}
    </p>

    {{-- Stock per location --}}
    <div class="flex flex-wrap gap-2">
        @forelse ($serialStocks as $s)
            <span
                class="rounded-xl bg-white px-3 py-2 text-xs ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10">
                <span class="font-semibold">{{ $serialLocationNames[$s->location_id] ?? '—' }}</span>:
                {{ __(':done of :total recorded', ['done' => $serialRecorded[$s->location_id] ?? 0, 'total' => $s->quantity]) }}
            </span>
        @empty
            <span class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
                {{ __('No stock yet. Receive stock first, then add serial numbers.') }}
            </span>
        @endforelse
    </div>

    @if ($serialStocks->where('quantity', '>', 0)->isNotEmpty())
        <form wire:submit="saveSerials"
            class="grid gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10 sm:grid-cols-[minmax(0,1fr)_14rem]">
            <div>
                <label for="s_numbers" class="{{ $label }}">{{ __('Scan or type, one per line') }}</label>
                <textarea id="s_numbers" rows="4" wire:model="s_numbers" class="{{ $input }} font-mono"></textarea>
                @error('s_numbers')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-3">
                <div>
                    <label for="s_location_id" class="{{ $label }}">{{ __('Location') }}</label>
                    <select id="s_location_id" wire:model="s_location_id" class="{{ $input }}">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($serialStocks->where('quantity', '>', 0) as $s)
                            <option value="{{ $s->location_id }}">{{ $serialLocationNames[$s->location_id] ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                    @error('s_location_id')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="s_warranty" class="{{ $label }}">{{ __('Warranty until (optional)') }}</label>
                    <input id="s_warranty" type="date" wire:model="s_warranty" class="{{ $input }}">
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveSerials" class="pf-btn w-full">
                    {{ __('Add serial numbers') }}
                </button>
            </div>
        </form>
    @endif

    <input type="search" wire:model.live.debounce.300ms="s_search" placeholder="{{ __('Search serial number…') }}"
        class="{{ $input }}">

    <div
        class="divide-y divide-slate-100 rounded-2xl bg-white ring-1 ring-slate-200 dark:divide-white/5 dark:bg-slate-900 dark:ring-white/10">
        @forelse ($serials as $sn)
            @php
                $statusLabel =
                    [__('In stock'), __('Reserved'), __('Sold'), __('Returned'), __('Damaged')][$sn->status] ?? '—';
            @endphp
            <div wire:key="sn-{{ $sn->id }}" class="flex items-center gap-3 px-4 py-2.5">
                <span
                    class="min-w-0 flex-1 truncate font-mono text-sm text-slate-900 dark:text-white">{{ $sn->serial_number }}</span>
                <span class="text-xs text-slate-400">{{ $serialLocationNames[$sn->location_id] ?? '' }}</span>
                @if ($sn->warranty_expires_at)
                    <span class="hidden text-xs text-slate-400 sm:inline">{{ __('Warranty') }}
                        {{ $sn->warranty_expires_at->format('d M Y') }}</span>
                @endif
                <span
                    class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $sn->status === 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $statusLabel }}</span>
                @if ($sn->status === 0)
                    <button type="button" wire:click="confirmDeleteSerial('{{ $sn->id }}')"
                        aria-label="{{ __('Delete') }}" class="p-1 text-slate-400 hover:text-rose-600"><i
                            class="bi bi-trash3"></i></button>
                @endif
            </div>
        @empty
            <p class="px-4 py-6 text-center text-xs text-slate-400">{{ __('No serial numbers found.') }}</p>
        @endforelse
    </div>
    @if ($serialTotal > $serials->count())
        <p class="text-xs text-slate-400">
            {{ __('Showing the newest :count. Search to find others.', ['count' => $serials->count()]) }}</p>
    @endif
</div>
