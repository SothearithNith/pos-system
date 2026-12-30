                @php $product = $catalog['product']; @endphp
                <div class="{{ $card }} space-y-4 p-5">
                    <div class="flex items-start gap-4">
                        @if ($product->image)
                            <img src="{{ $product->image }}" alt=""
                                class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
                        @else
                            <span
                                class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-300 dark:bg-white/5"><i
                                    class="bi bi-image"></i></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ collect([$product->category?->name_en, $product->brand?->name_en])->filter()->join(' · ') }}
                            </p>
                            <h2 class="truncate text-lg font-bold text-slate-900 dark:text-white">
                                {{ $product->name_en }}</h2>
                            <p class="text-xs text-slate-400">
                                {{ $product->variants->count() }} {{ __('variants') }}
                                @if ($product->name_kh)
                                    · {{ $product->name_kh }}
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="backToProducts" class="{{ $soft }} !px-3.5 !py-2">
                            <i class="bi bi-arrow-left"></i> {{ __('Back') }}
                        </button>
                    </div>

                    <div class="space-y-2.5 border-y border-slate-100 py-3 dark:border-white/10">
                        <div class="relative">
                            <i
                                class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" wire:model.live.debounce.250ms="variantSearch" id=""
                                placeholder="{{ __('Search size, color, SKU, or barcode…') }}"
                                class="{{ $input }} pl-10">
                        </div>

                        @if ($variantColors->isNotEmpty())
                            <div class="-mx-1 flex gap-1.5 overflow-x-auto px-1 py-0.5">
                                <button type="button" wire:click="$set('variantColorId', '')"
                                    class="{{ $pill($variantColorId === '') }}">
                                    {{ __('All colors') }} ({{ $product->variants->count() }})
                                </button>
                                @foreach ($variantColors as $c)
                                    <button type="button" wire:key="vcol-{{ $c->id }}"
                                        wire:click="$set('variantColorId', '{{ $c->id }}')"
                                        class="{{ $pill($variantColorId === (string) $c->id) }} inline-flex items-center gap-1.5">
                                        @if ($hex($c->code))
                                            <span class="h-3 w-3 shrink-0 rounded-full ring-1 ring-black/20"
                                                style="background-color: {{ $hex($c->code) }}"></span>
                                        @endif
                                        {{ $c->name_en }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($variantGroups->isEmpty())
                        <div class="py-10 text-center text-sm text-slate-400">
                            <i class="bi bi-search text-2xl"></i>
                            <p class="mt-2 font-medium text-slate-600 dark:text-slate-300">
                                {{ __('No variants match your search.') }}</p>
                        </div>
                    @else
                        <div class="max-h-[60vh] space-y-5 overflow-y-auto pr-1">
                            @foreach ($variantGroups as $colorKey => $groupVariants)
                                @php
                                    $groupColor = $groupVariants->first()->color;
                                    $groupHex = $hex($groupColor?->code);
                                @endphp
                                <div wire:key="vgroup-{{ $colorKey }}" class="space-y-2.5">
                                    @if ($variantGroups->count() > 1 || $groupColor)
                                        <div class="flex items-center gap-2">
                                            @if ($groupHex)
                                                <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/15"
                                                    style="background-color: {{ $groupHex }}"></span>
                                            @endif
                                            <h3
                                                class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                {{ $groupColor?->name_en ?? __('Other') }}
                                            </h3>
                                            <span
                                                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500 dark:bg-white/10 dark:text-slate-400">
                                                {{ $groupVariants->count() }}
                                            </span>
                                        </div>
                                    @endif

                                    <div
                                        class="mt-3 mb-3 ml-2 mr-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
                                        @foreach ($groupVariants as $v)
                                            @php
                                                $inCart =
                                                    collect($items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0;
                                                $vOut = $v->available_stock !== null && $v->available_stock <= 0;
                                            @endphp
                                            <button type="button" wire:key="variant-{{ $v->id }}"
                                                wire:click="addItem('{{ $v->id }}')"
                                                @disabled($vOut)
                                                class="relative flex items-center gap-3 overflow-hidden rounded-2xl bg-slate-50/70 p-2.5 text-left ring-1 transition dark:bg-slate-800/40
                                                       {{ $vOut
                                                           ? 'cursor-not-allowed opacity-50 ring-slate-200 dark:ring-white/10'
                                                           : ($inCart
                                                               ? 'bg-indigo-50/60 ring-2 ring-indigo-500 dark:bg-indigo-500/15'
                                                               : 'ring-slate-200/80 hover:bg-white hover:shadow-md hover:ring-indigo-300 dark:ring-white/10 dark:hover:bg-slate-800') }}">
                                                <div
                                                    class="relative h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                                                    @if ($v->image)
                                                        <img src="{{ $v->image }}" alt="" loading="lazy"
                                                            class="h-full w-full object-cover {{ $vOut ? 'grayscale' : '' }}">
                                                    @else
                                                        <span
                                                            class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"><i
                                                                class="bi bi-image"></i></span>
                                                    @endif
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span
                                                            class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                                            {{ $v->size?->name_en ?: $v->name_en }}
                                                        </span>
                                                        @if ($inCart)
                                                            <span
                                                                class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-indigo-600 px-1.5 text-[10px] font-bold text-white">
                                                                {{ $inCart }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="truncate font-mono text-[10px] text-slate-400">
                                                        {{ $v->sku }}</p>
                                                    <div
                                                        class="mt-0.5 flex items-center justify-between gap-1 text-xs">
                                                        <span
                                                            class="font-bold tabular-nums text-indigo-600 dark:text-indigo-400">{{ $money($v->price) }}</span>
                                                        @if ($vOut)
                                                            <span
                                                                class="rounded bg-rose-50 px-1 py-0.5 text-[9px] font-bold uppercase text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">{{ __('Out') }}</span>
                                                        @elseif ($v->available_stock !== null)
                                                            <span
                                                                class="text-[10px] tabular-nums {{ $v->available_stock <= 5 ? 'font-bold text-amber-600 dark:text-amber-400' : 'text-slate-400' }}">
                                                                {{ $v->available_stock }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
