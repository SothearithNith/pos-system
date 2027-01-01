@php
    $images = app(\App\Services\ImageUploadService::class);
    // An uploaded file (image_url) wins over an external link (image_link).
    $srcOf = fn($m) => $m->image_url ? $images->url($m->image_url) : ($m->image_link ?: null);

    $used = collect($comboItems)->flatMap(fn($l) => array_column($l['options'], 'variant_id'))->all();
    $value = collect($comboItems)->sum(fn($l) => max(array_column($l['options'], 'price')) * (int) $l['quantity']);
    // null = the line has a service, so stock never limits it
    $lineSets = collect($comboItems)->map(
        fn($l) => collect($l['options'])->contains(fn($o) => $o['service'] ?? false)
            ? null
            : intdiv(
                (int) collect($l['options'])->sum(fn($o) => $setStock[$o['variant_id']] ?? 0),
                max(1, (int) $l['quantity']),
            ),
    );
    $sellable = $lineSets->min(); // null = nothing in the set is counted

    $panel = 'flex max-h-[32rem] min-w-0 flex-col overflow-hidden rounded-2xl ring-1 ring-slate-200 dark:ring-white/10';
    $head =
        'flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-white/10 dark:bg-white/[0.035]';
    $step =
        'flex h-8 w-8 items-center justify-center text-slate-500 transition hover:bg-slate-100 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-30 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-indigo-300';
    $noImage = 'flex shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-white/10';
@endphp

<section class="{{ $card }} space-y-4">
    <div>
        <h2 class="{{ $title }}">{{ __('What is in the set?') }}</h2>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('A line with one item is fixed. A line with several items lets the customer choose at the sale.') }}
        </p>
    </div>

    {{-- Side by side when there is room, stacked when there is not --}}
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,20rem),1fr))] items-start gap-4">

        {{-- LEFT: pick items --}}
        @if ($noClient)
            <p
                class="flex items-center gap-2 rounded-2xl bg-amber-50 p-4 text-sm text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="bi bi-info-circle"></i> {{ __('Select a client first.') }}
            </p>
        @else
            <div class="{{ $panel }}">
                @if ($choiceLine !== null)
                    <div
                        class="flex shrink-0 items-center justify-between gap-3 bg-indigo-600 px-4 py-3 text-sm font-semibold text-white">
                        <span>{{ __('Adding choices to line :number', ['number' => $choiceLine + 1]) }}</span>
                        <button type="button" wire:click="chooseInto(null)"
                            class="shrink-0 rounded-lg bg-white/20 px-3 py-1 text-xs font-bold transition hover:bg-white/30">{{ __('Done') }}</button>
                    </div>
                @else
                    <div class="{{ $head }}">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Add items to the set') }}
                        </p>
                    </div>
                @endif

                <div class="shrink-0 p-3">
                    <div class="relative">
                        <i
                            class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" wire:model.live.debounce.300ms="variantSearch"
                            placeholder="{{ __('Search product name or SKU to add…') }}"
                            class="{{ $input }} !pl-10">
                    </div>
                    <div wire:loading.delay wire:target="variantSearch"
                        class="mt-2 h-0.5 w-full animate-pulse rounded bg-indigo-500"></div>
                </div>

                <div class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain px-3 pb-3">
                    @forelse ($comboProducts as $cp)
                        @php
                            $cover = $srcOf($cp) ?? $cp->variants->map($srcOf)->filter()->first();
                            $picked = $cp->variants->filter(fn($v) => in_array($v->id, $used))->count();
                            $isService = (int) $cp->type === 1;
                        @endphp

                        <div wire:key="cp-{{ $cp->id }}" x-data="{ open: @js($loop->first) }"
                            class="rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                            <button type="button" @click="open = ! open" :aria-expanded="open"
                                class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-slate-50 dark:hover:bg-white/5">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="" loading="lazy"
                                        class="h-11 w-11 shrink-0 rounded-lg object-cover">
                                @else
                                    <span class="{{ $noImage }} h-11 w-11"><i
                                            class="bi {{ $isService ? 'bi-stars' : 'bi-image' }}"></i></span>
                                @endif
                                <span
                                    class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{ $cp->name_en }}</span>
                                @if ($picked)
                                    <span
                                        class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <i class="bi bi-check-lg"></i> {{ $picked }}
                                    </span>
                                @endif
                                <i class="bi bi-chevron-down shrink-0 pr-1 text-slate-400 transition-transform"
                                    :class="open && 'rotate-180'"></i>
                            </button>

                            <div x-show="open" x-cloak
                                class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10">
                                @foreach ($cp->variants->groupBy(fn($v) => $v->color_id ?? 0) as $colorId => $same)
                                    @php
                                        $first = $same->first();
                                        $color = $first->color;
                                        $photo = $same->map($srcOf)->filter()->first() ?? $srcOf($cp);
                                        $many = $same->count() > 1;
                                        $allAdded = $same->every(fn($v) => in_array($v->id, $used));
                                        $stock = (int) $same->sum(fn($v) => $comboStock[$v->id] ?? 0);
                                        $name =
                                            $color?->name_en ??
                                            ($many ? __('All sizes') : $first->size?->name_en ?? $cp->name_en);
                                    @endphp

                                    <div wire:key="cp-{{ $cp->id }}-{{ $colorId }}" x-data="{ sizes: false }"
                                        class="p-2">
                                        <div class="flex items-center gap-3">
                                            @if ($photo)
                                                <img src="{{ $photo }}" alt="" loading="lazy"
                                                    class="h-14 w-14 shrink-0 rounded-lg object-cover">
                                            @else
                                                <span class="{{ $noImage }} h-14 w-14"><i
                                                        class="bi {{ $isService ? 'bi-stars' : 'bi-image' }}"></i></span>
                                            @endif

                                            <div class="min-w-0 flex-1">
                                                <p
                                                    class="flex items-center gap-1.5 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                                    @if ($isHex($color?->code))
                                                        <span
                                                            class="h-3 w-3 shrink-0 rounded-full ring-1 ring-black/20 dark:ring-white/30"
                                                            style="background-color: {{ $color->code }}"></span>
                                                    @endif
                                                    <span class="truncate">{{ $name }}</span>
                                                </p>
                                                <p
                                                    class="text-[11px] {{ $isService || $stock > 0 ? 'text-slate-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                    {{ $isService ? __('Service') : __(':count in stock', ['count' => $stock]) }}
                                                </p>
                                                @if ($many)
                                                    <button type="button" @click="sizes = ! sizes"
                                                        :aria-expanded="sizes"
                                                        class="mt-0.5 text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                                                        {{ __('One size only') }} <i class="bi"
                                                            :class="sizes ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                                                    </button>
                                                @endif
                                            </div>

                                            <button type="button"
                                                wire:click="{{ $many ? 'addComboSizes' : 'addComboItem' }}('{{ $first->id }}')"
                                                wire:loading.attr="disabled" @disabled($allAdded)
                                                class="inline-flex shrink-0 items-center gap-1 rounded-lg px-3 py-2 text-xs font-bold transition active:scale-95
                                                    {{ $allAdded
                                                        ? 'cursor-default bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                        : 'bg-indigo-600 text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400' }}">
                                                <i class="bi {{ $allAdded ? 'bi-check-lg' : 'bi-plus-lg' }}"></i>
                                                {{ $allAdded ? __('Added') : __('Add') }}
                                            </button>
                                        </div>

                                        @if ($many)
                                            <div x-show="sizes" x-cloak class="mt-2 flex flex-wrap gap-1.5">
                                                @foreach ($same as $v)
                                                    <button type="button" wire:key="pick-{{ $v->id }}"
                                                        wire:click="addComboItem('{{ $v->id }}')"
                                                        @disabled(in_array($v->id, $used))
                                                        class="min-w-[2.5rem] rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-indigo-50 hover:ring-indigo-400 disabled:opacity-40 dark:text-slate-200 dark:ring-white/10 dark:hover:bg-indigo-500/15">
                                                        {{ $v->size?->name_en ?? __('Add') }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            {{ __('No active products with variants found.') }}</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- RIGHT: the set --}}
        <div class="{{ $panel }}">
            <div class="{{ $head }}">
                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('In the set') }}</p>
                <span
                    class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200">{{ count($comboItems) }}</span>
            </div>

            <div class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain p-3">
                @forelse ($comboItems as $index => $line)
                    @php
                        $choose = count($line['options']) > 1;
                        $adding = $choiceLine === $index;
                        $qty = max(1, (int) $line['quantity']);
                        $sets = $lineSets[$index];
                        $lead = $line['options'][0];
                        $lineName = $choose
                            ? (trim($line['name']) ?:
                            __(':count choices', ['count' => count($line['options'])]))
                            : $lead['label'];
                    @endphp

                    <div wire:key="line-{{ $index }}-{{ $lead['variant_id'] }}" x-data="{ open: false }"
                        class="rounded-xl p-2.5 transition {{ $adding ? 'bg-indigo-50/60 ring-2 ring-indigo-500 dark:bg-indigo-500/10 dark:ring-indigo-400' : 'ring-1 ring-slate-200 dark:ring-white/10' }}">

                        <div class="flex items-center gap-3">
                            <span class="relative shrink-0">
                                @if ($lead['image'] ?? null)
                                    <img src="{{ $lead['image'] }}" alt="" loading="lazy"
                                        class="h-14 w-14 rounded-lg object-cover">
                                @else
                                    <span class="{{ $noImage }} h-14 w-14"><i
                                            class="bi {{ $lead['service'] ?? false ? 'bi-stars' : 'bi-image' }}"></i></span>
                                @endif
                                <span
                                    class="absolute -left-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white">{{ $loop->iteration }}</span>
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ $lineName }}</p>
                                <p
                                    class="text-[11px] {{ $sets === null || $sets > 0 ? 'text-slate-400' : 'font-semibold text-rose-600 dark:text-rose-400' }}">
                                    {{ $choose ? __('Customer chooses') : __('Fixed') }} ·
                                    {{ $sets === null ? __('No stock needed') : __('Enough for :count set(s)', ['count' => $sets]) }}
                                </p>
                            </div>

                            <button type="button" wire:click="removeComboItem({{ $index }})"
                                title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}"
                                class="pf-icon-btn shrink-0 hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/15 dark:hover:!text-rose-400">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <div
                                class="flex items-center overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
                                <button type="button" class="{{ $step }}" aria-label="{{ __('Less') }}"
                                    @disabled($qty <= 1)
                                    wire:click="$set('comboItems.{{ $index }}.quantity', {{ $qty - 1 }})"><i
                                        class="bi bi-dash-lg"></i></button>
                                <input type="number" min="1"
                                    wire:model.live.debounce.400ms="comboItems.{{ $index }}.quantity"
                                    aria-label="{{ __('Quantity') }}"
                                    class="h-8 w-12 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 focus:ring-2 focus:ring-inset focus:ring-indigo-500 dark:text-white">
                                <button type="button" class="{{ $step }}" aria-label="{{ __('More') }}"
                                    wire:click="$set('comboItems.{{ $index }}.quantity', {{ $qty + 1 }})"><i
                                        class="bi bi-plus-lg"></i></button>
                            </div>

                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="chooseInto({{ $adding ? 'null' : $index }})"
                                    class="pf-btn-soft !px-2.5 !py-1.5 !text-xs">
                                    <i class="bi {{ $adding ? 'bi-check-lg' : 'bi-plus-lg' }}"></i>
                                    {{ $adding ? __('Done') : __('Add another choice') }}
                                </button>
                                @if ($choose)
                                    <button type="button" @click="open = ! open" class="pf-icon-btn"
                                        aria-label="{{ __('Show choices') }}">
                                        <i class="bi bi-chevron-down transition-transform"
                                            :class="open && 'rotate-180'"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($choose)
                            <div x-show="open || $wire.choiceLine === {{ $index }}" x-cloak
                                class="mt-2 space-y-2 border-t border-slate-100 pt-2 dark:border-white/10">
                                <input type="text" wire:model.blur="comboItems.{{ $index }}.name"
                                    placeholder="{{ __('Name this choice, e.g. Drink or Green shirt') }}"
                                    class="{{ $input }}">

                                @foreach ($line['options'] as $option)
                                    @php $extra = max(0, $option['price'] - $line['options'][0]['price']); @endphp
                                    <div wire:key="opt-{{ $option['variant_id'] }}"
                                        class="flex items-center gap-2 rounded-lg bg-slate-50 p-1.5 dark:bg-white/5">
                                        @if ($option['image'] ?? null)
                                            <img src="{{ $option['image'] }}" alt="" loading="lazy"
                                                class="h-9 w-9 shrink-0 rounded-md object-cover">
                                        @else
                                            <span class="{{ $noImage }} h-9 w-9"><i
                                                    class="bi bi-image"></i></span>
                                        @endif

                                        <span
                                            class="min-w-0 flex-1 text-xs font-medium text-slate-700 dark:text-slate-200">{{ $option['label'] }}</span>

                                        <span
                                            class="shrink-0 text-xs font-bold {{ $extra > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                            {{ $extra > 0 ? '+$' . number_format($extra, 2) : __('Included') }}
                                        </span>

                                        <button type="button"
                                            wire:click="removeComboOption({{ $index }}, '{{ $option['variant_id'] }}')"
                                            aria-label="{{ __('Remove') }}"
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-100 hover:text-rose-600 dark:hover:bg-rose-500/20 dark:hover:text-rose-400">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-12 text-center">
                        <i class="bi bi-basket text-3xl text-slate-400"></i>
                        <p class="mt-2 text-sm font-semibold text-slate-600 dark:text-slate-300">
                            {{ __('The set is empty') }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ __('Tap Add on an item to put it here.') }}</p>
                    </div>
                @endforelse
            </div>

            @if ($comboItems)
                <div
                    class="flex shrink-0 flex-wrap justify-between gap-2 border-t border-slate-100 bg-slate-50 px-4 py-3 text-sm font-semibold dark:border-white/10 dark:bg-white/[0.035]">
                    <span class="text-slate-700 dark:text-slate-200">{{ __('Items value') }}:
                        ${{ number_format($value, 2) }}</span>
                    <span
                        class="{{ $sellable === null || $sellable > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        {{ $sellable === null ? __('No stock needed') : __(':count set(s) in stock', ['count' => $sellable]) }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    @error('comboItems')
        <p class="{{ $error }}">{{ __($message) }}</p>
    @enderror
    @error('comboItems.*')
        <p class="{{ $error }}">{{ $message }}</p>
    @enderror
</section>
