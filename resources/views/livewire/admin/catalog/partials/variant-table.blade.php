<div>
    <ul class="divide-y divide-slate-100 dark:divide-white/5">
        @forelse ($variants->groupBy(fn($v) => $v->color_id ?? 0) as $colorId => $sameColor)
            @php
                $color = $sameColor->first()->color;
                $photo = $sameColor->map($variantImg)->filter()->first();
                $hex = $isHex($color?->code) ? $color->code : null;
            @endphp
            <li wire:key="color-{{ $colorId }}" x-data="{ link: false }"
                class="flex flex-wrap items-center gap-3 bg-slate-50 px-5 py-3 dark:bg-white/5">
                @if ($photo)
                    <button type="button" aria-label="{{ __('Preview image') }}"
                        @click="preview = { src: @js($photo), name: @js($color?->name_en ?? $variantProduct->name_en) }"
                        class="h-14 w-14 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10"><img
                            src="{{ $photo }}" alt="" class="h-full w-full object-cover"></button>
                @else
                    <span
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border-2 border-dashed border-slate-300 text-slate-400 dark:border-white/20"><i
                            class="bi bi-image"></i></span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                        @if ($hex)
                            <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/20"
                                style="background-color: {{ $hex }}"></span>
                        @endif
                        {{ $color?->name_en ?? __('All sizes') }}
                    </p>
                    <p class="text-xs text-slate-500">{{ __('One photo for every size here') }}</p>
                </div>
                <label
                    class="pf-btn-soft cursor-pointer bg-white ring-1 ring-slate-200 focus-within:ring-2 focus-within:ring-indigo-500 dark:bg-slate-800 dark:ring-white/10">
                    <i class="bi bi-camera" wire:loading.remove wire:target="colorPhotos.{{ $colorId }}"></i>
                    <i class="bi bi-arrow-repeat animate-spin" wire:loading
                        wire:target="colorPhotos.{{ $colorId }}"></i>
                    {{ $photo ? __('Change photo') : __('Add photo') }}
                    <input type="file" wire:model="colorPhotos.{{ $colorId }}"
                        accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <button type="button" @click="link = ! link" :aria-expanded="link"
                    class="pf-btn-soft bg-white ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
                    <i class="bi bi-link-45deg"></i> {{ __('Link') }}
                </button>
                <div x-show="link" x-cloak class="flex w-full gap-2">
                    <input type="url" wire:model="colorLinks.{{ $colorId }}"
                        wire:keydown.enter.prevent="saveColorLink({{ (int) $colorId }})"
                        placeholder="https://example.com/photo.jpg" aria-label="{{ __('Image URL') }}"
                        class="pf-input">
                    <button type="button" wire:click="saveColorLink({{ (int) $colorId }})"
                        wire:loading.attr="disabled" class="pf-btn">{{ __('Save') }}</button>
                </div>
            </li>
            @foreach ($sameColor as $v)
                @php
                    $rows = $variantStocks->get($v->id, collect());
                    $qty = (int) $rows->sum('quantity');
                    $low = $rows->contains(fn($s) => $s->min_quantity > 0 && $s->quantity <= $s->min_quantity);
                    $recorded = $serialCounts[$v->id] ?? 0;
                @endphp
                <li wire:key="variant-{{ $v->id }}"
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                    <div class="min-w-[8rem] flex-1">
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">
                            {{ $v->size?->name_en ?? __('One version') }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $v->sku }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                            ${{ $money($v->price) }}</p>
                        @if ($tracksStock)
                            <p
                                class="text-xs tabular-nums {{ $qty <= 0 ? 'text-rose-600' : ($low ? 'text-amber-600' : 'text-slate-500') }}">
                                {{ $qty <= 0 ? __('Out of stock') : $qty . ' ' . $unit?->short_name . ' ' . __('left') }}
                            </p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        @if ($hasSerial)
                            <button type="button" wire:click="openSerials('{{ $v->id }}')"
                                class="pf-btn-soft !px-2.5 !py-1.5 !text-xs {{ $recorded !== $qty ? '!text-amber-600' : '' }}"><i
                                    class="bi bi-upc-scan"></i> {{ $recorded }}/{{ $qty }}</button>
                        @endif
                        <button type="button" wire:click="toggleVariant('{{ $v->id }}')" role="switch"
                            aria-checked="{{ $v->is_active ? 'true' : 'false' }}" aria-label="{{ __('Active') }}"
                            class="mr-1">
                            <span
                                class="relative block h-5 w-9 rounded-full {{ $v->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}"><span
                                    class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow {{ $v->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span></span>
                        </button>
                        <button type="button" wire:click="editVariant('{{ $v->id }}')"
                            aria-label="{{ __('Edit') }}" class="pf-icon-btn"><i class="bi bi-pencil"></i></button>
                        <button type="button" wire:click="confirmDeleteVariant('{{ $v->id }}')"
                            aria-label="{{ __('Delete') }}" class="pf-icon-btn"><i class="bi bi-trash3"></i></button>
                    </div>
                </li>
            @endforeach
        @empty
            <li class="px-5 py-12 text-center text-sm font-semibold text-slate-500">{{ __('No variants yet') }}</li>
        @endforelse
    </ul>
    <div class="pf-foot">
        <button type="button" wire:click="newVariant" class="pf-btn w-full"><i class="bi bi-plus-lg"></i>
            {{ __('Add colors / sizes') }}</button>
    </div>
</div>
