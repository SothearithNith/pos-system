<div x-data="{ activeColor: @js((string) ($variants->first()?->color_id ?? 0)), link: false }">

    <div class="space-y-5 p-4 sm:p-6">

        @php
            $colorGroups = $variants->groupBy(fn($v) => $v->color_id ?? 0);
            $stockOf = fn($v) => $variantStocks->get($v->id, collect());
            $isLow = fn($rows) => $rows->contains(fn($s) => $s->min_quantity > 0 && $s->quantity <= $s->min_quantity);
        @endphp

        @if ($colorGroups->isNotEmpty())

            {{-- Color Tabs (scroll sideways on small screens) --}}
            <div class="-mx-1 flex gap-2.5 overflow-x-auto px-1 py-1 sm:flex-wrap">
                @foreach ($colorGroups as $colorId => $sameColor)
                    @php
                        $tabColor = $sameColor->first()->color;
                        $tabHex = $isHex($tabColor?->code) ? $tabColor->code : null;
                    @endphp

                    <button type="button" wire:key="color-tab-{{ $colorId }}"
                        @click="activeColor = @js((string) $colorId); link = false"
                        :aria-pressed="activeColor === @js((string) $colorId)"
                        :class="activeColor === @js((string) $colorId) ?
                            'border-indigo-500 bg-indigo-50 text-indigo-700 ring-2 ring-indigo-500/20 dark:border-indigo-400 dark:bg-indigo-500/15 dark:text-indigo-200' :
                            'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-white/20 dark:hover:bg-slate-800'"
                        class="inline-flex shrink-0 items-center gap-2.5 rounded-xl border px-4 py-2.5 text-sm font-semibold transition active:scale-[.98]">

                        @if ($tabHex)
                            <span class="h-4 w-4 rounded-full ring-1 ring-black/10 dark:ring-white/20"
                                style="background-color: {{ $tabHex }}"></span>
                        @endif

                        {{ $tabColor?->name_en ?? __('All sizes') }}

                        <span
                            class="min-w-[1.5rem] rounded-md bg-slate-100 px-1.5 py-0.5 text-center text-[11px] font-bold text-slate-500 dark:bg-white/10 dark:text-slate-300">
                            {{ $sameColor->count() }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Selected Color --}}
            @foreach ($colorGroups as $colorId => $sameColor)
                @php
                    $color = $sameColor->first()->color;
                    $photo = $sameColor->map($variantImg)->filter()->first();
                    $hex = $isHex($color?->code) ? $color->code : null;

                    $minPrice = $sameColor->min('price');
                    $maxPrice = $sameColor->max('price');
                    $totalQty = (int) $sameColor->sum(fn($v) => $stockOf($v)->sum('quantity'));
                    $alerts = $sameColor
                        ->filter(fn($v) => $stockOf($v)->sum('quantity') <= 0 || $isLow($stockOf($v)))
                        ->count();
                @endphp

                <section x-show="activeColor === @js((string) $colorId)" x-cloak
                    wire:key="color-panel-{{ $colorId }}"
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">

                    {{-- Color Information --}}
                    <div class="space-y-4 border-b border-slate-100 p-4 sm:p-5 dark:border-white/10">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">

                            <div class="flex min-w-0 flex-1 items-center gap-4">
                                @if ($photo)
                                    <button type="button"
                                        @click="preview = { src: @js($photo), name: @js($color?->name_en ?? $variantProduct->name_en) }"
                                        class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10 dark:hover:ring-indigo-400">
                                        <img src="{{ $photo }}" alt=""
                                            class="h-full w-full object-cover">
                                    </button>
                                @else
                                    <div
                                        class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-dashed border-slate-300 text-2xl text-slate-400 dark:border-white/15">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        @if ($hex)
                                            <span
                                                class="h-4 w-4 shrink-0 rounded-full ring-1 ring-black/10 dark:ring-white/20"
                                                style="background-color: {{ $hex }}"></span>
                                        @endif
                                        <h3 class="truncate text-lg font-bold text-slate-900 dark:text-white">
                                            {{ $color?->name_en ?? __('All sizes') }}
                                        </h3>
                                    </div>
                                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $sameColor->count() }} {{ __('variants available') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <label
                                    class="pf-btn-soft cursor-pointer bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700">
                                    <i class="bi bi-camera" wire:loading.remove
                                        wire:target="colorPhotos.{{ $colorId }}"></i>
                                    <i class="bi bi-arrow-repeat animate-spin" wire:loading
                                        wire:target="colorPhotos.{{ $colorId }}"></i>
                                    {{ $photo ? __('Change photo') : __('Add photo') }}
                                    <input type="file" wire:model="colorPhotos.{{ $colorId }}"
                                        accept="image/jpeg,image/png,image/webp" class="sr-only">
                                </label>

                                <button type="button" @click="link = !link" :aria-expanded="link"
                                    class="pf-btn-soft bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700">
                                    <i class="bi bi-link-45deg"></i>
                                    {{ __('Image URL') }}
                                </button>
                            </div>
                        </div>

                        @error("colorPhotos.$colorId")
                            <p class="text-xs text-rose-500 dark:text-rose-400">{{ $message }}</p>
                        @enderror

                        <div x-show="link" x-cloak x-transition class="flex flex-col gap-2 sm:flex-row">
                            <input type="url" wire:model="colorLinks.{{ $colorId }}"
                                wire:keydown.enter.prevent="saveColorLink({{ (int) $colorId }})"
                                placeholder="https://example.com/photo.jpg" class="pf-input min-w-0 flex-1">

                            <button type="button" wire:click="saveColorLink({{ (int) $colorId }})"
                                wire:loading.attr="disabled" class="pf-btn">
                                {{ __('Save') }}
                            </button>
                        </div>

                        @error("colorLinks.$colorId")
                            <p class="text-xs text-rose-500 dark:text-rose-400">{{ $message }}</p>
                        @enderror

                        {{-- Summary --}}
                        <dl
                            class="flex flex-wrap gap-x-8 gap-y-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/[0.035]">
                            <div>
                                <dt class="text-[11px] font-medium text-slate-400">{{ __('Price') }}</dt>
                                <dd class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                    ${{ $money($minPrice) }}@if ($minPrice != $maxPrice)
                                        – ${{ $money($maxPrice) }}
                                    @endif
                                </dd>
                            </div>
                            @if ($tracksStock)
                                <div>
                                    <dt class="text-[11px] font-medium text-slate-400">{{ __('Total stock') }}</dt>
                                    <dd class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $totalQty }} {{ $unit?->short_name }}
                                    </dd>
                                </div>
                                @if ($alerts)
                                    <div>
                                        <dt class="text-[11px] font-medium text-slate-400">{{ __('Needs restock') }}
                                        </dt>
                                        <dd
                                            class="mt-0.5 text-sm font-bold tabular-nums text-amber-600 dark:text-amber-400">
                                            <i class="bi bi-exclamation-triangle-fill"></i> {{ $alerts }}
                                        </dd>
                                    </div>
                                @endif
                            @endif
                        </dl>
                    </div>

                    {{-- Variant Grid --}}
                    <div class="p-4 sm:p-5">

                        <div class="mb-5">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Available sizes') }}
                            </h4>
                            <p class="mt-1 text-xs text-slate-400">{{ __('Manage price, stock and status') }}</p>
                        </div>

                        <div class="grid grid-cols-[repeat(auto-fill,minmax(15rem,1fr))] gap-4">

                            @foreach ($sameColor as $v)
                                @php
                                    $rows = $stockOf($v);
                                    $qty = (int) $rows->sum('quantity');
                                    $low = $isLow($rows);
                                    $recorded = $serialCounts[$v->id] ?? 0;
                                @endphp

                                <div wire:key="variant-{{ $v->id }}"
                                    class="flex flex-col rounded-2xl border p-4 transition hover:border-indigo-300 hover:shadow-md hover:shadow-slate-900/5 dark:hover:border-indigo-500/50 dark:hover:bg-white/[0.02]
                                    {{ $v->is_active ? 'border-slate-200 dark:border-white/10' : 'border-dashed border-slate-300 bg-slate-50/60 dark:border-white/15 dark:bg-white/[0.02]' }}">

                                    {{-- Variant Header --}}
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-base font-bold text-slate-900 dark:text-white">
                                                {{ $v->size?->name_en ?? __('One version') }}
                                            </p>
                                            <p class="mt-1 break-all font-mono text-xs text-slate-400">
                                                {{ $v->sku }}</p>
                                        </div>

                                        @if ($tracksStock && $qty <= 0)
                                            <span
                                                class="shrink-0 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">{{ __('Out of stock') }}</span>
                                        @elseif ($tracksStock && $low)
                                            <span
                                                class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">{{ __('Low stock') }}</span>
                                        @endif
                                    </div>

                                    {{-- Price & Stock --}}
                                    <div class="mt-4 grid gap-3 {{ $tracksStock ? 'grid-cols-2' : 'grid-cols-1' }}">
                                        <div class="rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/[0.035]">
                                            <p class="text-[11px] font-medium text-slate-400">{{ __('Selling price') }}
                                            </p>
                                            <p
                                                class="mt-1 text-lg font-bold tabular-nums text-slate-900 dark:text-white">
                                                ${{ $money($v->price) }}</p>
                                        </div>

                                        @if ($tracksStock)
                                            <div class="rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/[0.035]">
                                                <p class="text-[11px] font-medium text-slate-400">
                                                    {{ __('Stock quantity') }}</p>
                                                <p
                                                    class="mt-1 text-lg font-bold tabular-nums {{ $qty <= 0 ? 'text-rose-600 dark:text-rose-400' : ($low ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white') }}">
                                                    {{ $qty }}
                                                    <span
                                                        class="text-xs font-medium text-slate-400">{{ $unit?->short_name }}</span>
                                                </p>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($hasSerial)
                                        <button type="button" wire:click="openSerials('{{ $v->id }}')"
                                            class="pf-btn-soft mt-3 w-full justify-center !rounded-xl !py-2 !text-xs hover:bg-slate-100 dark:hover:bg-white/10 {{ $recorded !== $qty ? '!text-amber-600 dark:!text-amber-400' : '' }}">
                                            <i class="bi bi-upc-scan"></i>
                                            {{ __('Serial numbers') }} {{ $recorded }}/{{ $qty }}
                                        </button>
                                    @endif

                                    {{-- Actions (pinned to the bottom so cards line up) --}}
                                    <div class="mt-auto pt-4">
                                        <div
                                            class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-white/10">
                                            <button type="button" wire:click="toggleVariant('{{ $v->id }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleVariant('{{ $v->id }}')" role="switch"
                                                aria-checked="{{ $v->is_active ? 'true' : 'false' }}"
                                                class="group inline-flex items-center gap-2.5 disabled:opacity-60">
                                                <span
                                                    class="relative h-5 w-9 shrink-0 rounded-full transition group-hover:brightness-95 {{ $v->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                                    <span
                                                        class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $v->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                                </span>
                                                <span
                                                    class="text-xs font-semibold {{ $v->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                                    {{ $v->is_active ? __('Active') : __('Inactive') }}
                                                </span>
                                            </button>

                                            <div class="flex items-center gap-1.5">
                                                <button type="button"
                                                    wire:click="editVariant('{{ $v->id }}')"
                                                    title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                                                    class="pf-icon-btn hover:!bg-indigo-50 hover:!text-indigo-600 dark:hover:!bg-indigo-500/15 dark:hover:!text-indigo-300">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button"
                                                    wire:click="confirmDeleteVariant('{{ $v->id }}')"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"
                                                    class="pf-icon-btn !text-rose-500 hover:!bg-rose-50 dark:!text-rose-400 dark:hover:!bg-rose-500/15">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                        </div>
                    </div>
                </section>
            @endforeach
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-16 text-center dark:border-white/10">
                <i class="bi bi-box-seam text-4xl text-slate-400"></i>
                <p class="mt-4 text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('No variants yet') }}
                </p>
            </div>
        @endif

    </div>

    {{-- Add Variant (stays at the bottom of the modal) --}}
    <div class="pf-foot">
        <button type="button" wire:click="newVariant"
            class="pf-btn w-full justify-center !py-3.5 transition hover:brightness-110 active:scale-[.99]">
            <i class="bi bi-plus-lg"></i>
            {{ __('Add colors / sizes') }}
        </button>
    </div>

</div>
