<div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <i
                            class="bi bi-upc-scan pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
                        <input type="search" wire:model.live.debounce.300ms="productSearch"
                            wire:keydown.enter="scan" autofocus id=""
                            placeholder="{{ __('Search product name, SKU, or scan barcode…') }}"
                            class="{{ $input }} !bg-white py-3 pl-12 text-sm shadow-sm dark:!bg-slate-900">
                    </div>

                    <div
                        class="inline-flex shrink-0 rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                        @foreach ($typeTabs as $tKey => $tLabel)
                            <button type="button" wire:click="selectType('{{ $tKey }}')"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $typeFilter === (string) $tKey ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                                {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($catalog['categories']->isNotEmpty())
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 py-0.5">
                        <button type="button" wire:click="selectCategory"
                            class="{{ $pill(!$categoryId) }}">{{ __('All categories') }}</button>
                        @foreach ($catalog['categories'] as $cat)
                            <button type="button" wire:key="cat-{{ $cat->id }}"
                                wire:click="selectCategory('{{ $cat->id }}')"
                                class="{{ $pill($categoryId == $cat->id) }}">{{ $cat->name_en }}</button>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @forelse ($catalog['products'] as $p)
                        @php
                            $min = $p->variants->min('price');
                            $inCartQty = collect($items)
                                ->whereIn('variant_id', $p->variants->pluck('id'))
                                ->sum('quantity');
                            $tb = $typeBadge($p->type);
                            $isOut = $p->available_stock !== null && $p->available_stock <= 0;
                            $isLow =
                                $p->available_stock !== null && $p->available_stock > 0 && $p->available_stock <= 5;
                        @endphp
                        <button type="button" wire:key="product-{{ $p->id }}"
                            wire:click="selectProduct('{{ $p->id }}')" @disabled($isOut)
                            class="group relative overflow-hidden rounded-2xl bg-white text-left ring-1 transition dark:bg-slate-900
                                   {{ $isOut ? 'cursor-not-allowed opacity-60 ring-slate-200/70 dark:ring-white/10' : 'ring-slate-200/70 hover:-translate-y-0.5 hover:shadow-lg hover:ring-indigo-300 dark:ring-white/10 dark:hover:ring-indigo-500/60' }}">
                            <span class="relative block aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-white/5">
                                @if ($p->image)
                                    <img src="{{ $p->image }}" alt="" loading="lazy"
                                        class="h-full w-full object-cover transition duration-300 {{ $isOut ? 'grayscale' : 'group-hover:scale-105' }}">
                                @else
                                    <span
                                        class="flex h-full w-full items-center justify-center text-3xl text-slate-300 dark:text-slate-600"><i
                                            class="bi bi-image"></i></span>
                                @endif

                                @if ($isOut)
                                    <span
                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/55 backdrop-blur-[1px]">
                                        <span
                                            class="rounded-full bg-rose-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white shadow">
                                            {{ __('Out of stock') }}
                                        </span>
                                    </span>
                                @endif

                                @if ($tb)
                                    <span
                                        class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase shadow-sm backdrop-blur {{ $tb['class'] }}">
                                        <i class="bi {{ $tb['icon'] }}"></i> {{ $tb['label'] }}
                                    </span>
                                @endif

                                <span
                                    class="absolute bottom-2 left-2 rounded-lg bg-white/95 px-2 py-0.5 text-sm font-bold tabular-nums text-slate-900 shadow-sm backdrop-blur dark:bg-slate-900/90 dark:text-white">
                                    {{ $money($min) }}
                                </span>

                                @if ($inCartQty)
                                    <span
                                        class="absolute right-2 top-2 flex h-7 min-w-7 items-center justify-center rounded-full bg-indigo-600 px-2 text-xs font-bold text-white shadow">
                                        {{ $inCartQty }}
                                    </span>
                                @endif
                            </span>
                            <span class="block px-3 py-2.5">
                                <span
                                    class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $p->name_en }}</span>
                                <span class="mt-0.5 flex items-center justify-between gap-2 text-xs">
                                    @if ($isOut)
                                        <span class="font-semibold text-rose-500">{{ __('0 in stock') }}</span>
                                    @elseif ($p->available_stock === null)
                                        <span class="text-sky-500">{{ __('Service') }}</span>
                                    @elseif ($isLow)
                                        <span class="font-semibold text-amber-600 dark:text-amber-400">
                                            {{ (int) $p->type === 2 ? __(':n sets left', ['n' => $p->available_stock]) : __('Only :n left', ['n' => $p->available_stock]) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">
                                            {{ (int) $p->type === 2 ? __(':n sets', ['n' => $p->available_stock]) : __(':n in stock', ['n' => $p->available_stock]) }}
                                        </span>
                                    @endif

                                    <span
                                        class="shrink-0 font-medium {{ $isOut ? 'text-slate-400' : 'text-indigo-600 dark:text-indigo-400' }}">
                                        {{ $p->variants->count() > 1 ? __(':n options', ['n' => $p->variants->count()]) : ($isOut ? __('Unavailable') : __('+ Add')) }}
                                    </span>
                                </span>
                            </span>
                        </button>
                    @empty
                        <div
                            class="{{ $card }} col-span-full flex flex-col items-center py-16 text-center text-sm text-slate-500 dark:text-slate-400">
                            <span
                                class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400 dark:bg-white/10"><i
                                    class="bi bi-search"></i></span>
                            <p class="mt-3 font-semibold text-slate-800 dark:text-slate-100">
                                {{ __('No product found') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($catalog['hasMore'])
                    <div class="text-center">
                        <button type="button" wire:click="loadMore"
                            class="{{ $soft }}">{{ __('Load more') }}</button>
                    </div>
                @endif
