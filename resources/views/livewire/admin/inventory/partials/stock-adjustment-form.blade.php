@php
    $plain =
        'inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:hover:bg-white/15 disabled:opacity-50 dark:bg-white/10 dark:text-slate-200';
    $box = 'rounded-2xl bg-white p-4 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $strong = 'text-slate-900 dark:text-white';
@endphp

@teleport('body')
    <div class="fixed inset-0 z-[65] flex items-start justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4"
        wire:key="modal-form" @keydown.escape.window="$wire.closeForm()">
        <form wire:submit="save" role="dialog" aria-modal="true" x-data="{
            valid(r) { return r.qty !== '' && r.qty !== null && Number.isFinite(Number(r.qty)) },
                get rows() { return Object.values(this.$wire.items || {}).filter(r => this.valid(r)) },
                get changed() { return this.rows.filter(r => Number(r.qty) !== Number(r.system)).length },
                get net() { return this.rows.reduce((s, r) => s + Number(r.qty) - Number(r.system), 0) },
        }"
            class="flex h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-slate-50 shadow-2xl dark:bg-slate-950">

            {{-- Header --}}
            <div
                class="flex items-center gap-4 border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg text-white shadow-md shadow-indigo-500/25">
                    <i class="bi bi-sliders"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $editingId ? __('Edit adjustment') : __('New adjustment') }}</h2>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Saved as a draft. Stock only changes when it is approved.') }}</p>
                </div>
                <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 text-sm">
                {{-- Details --}}
                <div class="{{ $box }} relative z-20 space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <div wire:key="form-location">
                                <x-searchable-select wire:model.live="formLocationId" :options="$this->locations" :placeholder="__('Select location') . ' *'" />
                            </div>
                            @error('formLocationId')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <input type="text" wire:model="formNote" class="{{ $input }}"
                                placeholder="{{ __('Note') }}">
                            @error('formNote')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['damaged', 'expired', 'lost', 'found', 'other'] as $key)
                            @php [$text, $icon, $tone] = $reasonOf[$key]; @endphp
                            <button type="button" wire:key="reason-{{ $key }}"
                                wire:click="$set('formReason', '{{ $key }}')"
                                class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold transition {{ $formReason === $key ? 'bg-indigo-600 text-white shadow' : $tone }}">
                                <i class="bi {{ $icon }}"></i>{{ $text }}
                            </button>
                        @endforeach
                    </div>
                    @error('formReason')
                        <p class="{{ $err }}">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Product picker --}}
                @php $ap = $this->activeProduct; @endphp
                <div class="{{ $box }} space-y-3">
                    @if ($formLocationId === '')
                        <p class="text-center text-xs text-amber-600 dark:text-amber-300"><i class="bi bi-info-circle"></i>
                            {{ __('Select a location first.') }}</p>
                    @elseif (!$ap)
                        <input type="search" wire:model.live.debounce.300ms="productSearch"
                            @keydown.enter.prevent="$wire.addByCode()" class="{{ $input }}" id=""
                            placeholder="{{ __('Scan barcode or search product…') }}">
                        <div class="max-h-56 overflow-y-auto">
                            @forelse ($this->productResults as $pr)
                                <button type="button" wire:key="pr-{{ $pr['id'] }}"
                                    wire:click="selectProduct('{{ $pr['id'] }}')"
                                    class="flex w-full items-center gap-3 rounded-xl p-2 text-left hover:bg-indigo-50 dark:hover:bg-white/5">
                                    {!! $pthumb($pr['image'], $pr['name'], 'h-10 w-10') !!}
                                    <span
                                        class="min-w-0 flex-1 truncate font-semibold {{ $strong }}">{{ $pr['name'] }}</span>
                                    @if ($pr['added'])
                                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-300"><i
                                                class="bi bi-check2"></i> {{ $pr['added'] }}</span>
                                    @endif
                                    <i class="bi bi-chevron-right text-slate-400"></i>
                                </button>
                            @empty
                                <p class="py-4 text-center text-xs text-slate-400">{{ __('No products found') }}</p>
                            @endforelse
                        </div>
                    @else
                        @php $variants = $this->variantResults; @endphp
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="clearProduct" class="{{ $plain }}"
                                aria-label="{{ __('Change') }}"><i class="bi bi-arrow-left"></i></button>
                            <p class="min-w-0 flex-1 truncate font-bold {{ $strong }}">{{ $ap->name_en }}</p>
                            <button type="button" wire:click="addAllVariants" class="{{ $plain }}"
                                @disabled($variants->where('added', false)->isEmpty())><i class="bi bi-check2-all"></i> {{ __('Add all') }}</button>
                        </div>
                        <input type="search" wire:model.live.debounce.250ms="variantSearch" @keydown.enter.prevent
                            class="{{ $input }}" placeholder="{{ __('Filter by SKU, barcode, color or size…') }}" id="">
                        <div class="grid max-h-56 grid-cols-2 gap-2 lg:grid-cols-4 overflow-y-auto p-0.5">
                            @forelse ($variants as $v)
                                <button type="button" wire:key="v-{{ $v['variant_id'] }}"
                                    wire:click="toggleVariant('{{ $v['variant_id'] }}')"
                                    class="flex items-center gap-2 rounded-xl p-2 text-left ring-1 transition {{ $v['added'] ? 'bg-emerald-50 ring-emerald-400 dark:bg-emerald-500/10' : 'ring-slate-200 hover:ring-indigo-400 dark:ring-white/10' }}">
                                    {!! $thumb($v['image'], $v['name'], 'h-10 w-10', false) !!}
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="flex items-center gap-1 text-xs font-bold {{ $strong }}">{!! $swatch($v['color_code']) !!}<span
                                                class="truncate">{{ $v['meta'] ?: $v['sku'] }}</span></span>
                                        <span class="text-[11px] text-slate-400">{{ __('On hand') }}
                                            {{ $num($v['system']) }}</span>
                                    </span>
                                    <i
                                        class="bi {{ $v['added'] ? 'bi-check-circle-fill text-emerald-500' : 'bi-plus-circle text-slate-400' }}"></i>
                                </button>
                            @empty
                                <p class="col-span-full py-4 text-center text-xs text-slate-400">
                                    {{ __('No variants match.') }}</p>
                            @endforelse
                        </div>
                    @endif
                </div>

                {{-- Quantities --}}
                @error('items')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
                @forelse (collect($items)->groupBy('product_id') as $pid => $lines)
                    <div wire:key="group-{{ $pid }}" class="{{ $box }}">
                        <div class="flex items-center gap-3">
                            {!! $pthumb($lines->first()['product_image'], $lines->first()['product_name'], 'h-10 w-10') !!}
                            <p class="min-w-0 flex-1 truncate font-bold {{ $strong }}">
                                {{ $lines->first()['product_name'] }}</p>
                            <button type="button" wire:click="askRemoveProduct('{{ $pid }}')"
                                class="{{ $plain }}" aria-label="{{ __('Remove') }}"><i
                                    class="bi bi-trash3"></i></button>
                        </div>

                        @foreach ($lines as $item)
                            @php $id = $item['variant_id']; @endphp
                            <div wire:key="item-{{ $id }}"
                                class="mt-3 border-t border-slate-100 pt-3 dark:border-white/10" x-data="{
                                    more: {{ filled($item['cost']) || filled($item['note']) ? 'true' : 'false' }},
                                    get d() {
                                        const r = $wire.items?.['{{ $id }}'];
                                        return !r || r.qty === '' || r.qty === null ? 0 : Number(r.qty) - Number(r.system);
                                    },
                                    step(by) {
                                        const r = $wire.items['{{ $id }}'];
                                        $wire.set('items.{{ $id }}.qty', String(Math.max(0, Number(r.qty === '' ? r.system : r.qty) + by)), false);
                                    },
                                }">
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="min-w-[8rem] flex-1">
                                        <p class="flex items-center gap-1.5 font-semibold {{ $strong }}">
                                            {!! $swatch($item['color_code']) !!}{{ $item['meta'] ?: $item['sku'] }}</p>
                                        <p class="text-[11px] text-slate-400">{{ __('On hand') }}
                                            {{ $num($item['system']) }}</p>
                                    </div>
                                    <span class="w-12 rounded-full py-0.5 text-center text-xs font-bold"
                                        :class="d > 0 ?
                                            'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300' :
                                            (d < 0 ? 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300' :
                                                'bg-slate-100 dark:bg-white/10 text-slate-400')"
                                        x-text="d > 0 ? '+' + d : d"></span>
                                    <button type="button" @click="step(-1)"
                                        class="{{ $plain }} h-10 w-10">−</button>
                                    <input type="number" min="0" inputmode="numeric"
                                        wire:model.blur="items.{{ $id }}.qty" @focus="$el.select()"
                                        @keydown.enter.prevent="$el.blur()" aria-label="{{ __('Counted') }}"
                                        class="{{ $input }} !w-20 text-center font-bold">
                                    <button type="button" @click="step(1)"
                                        class="{{ $plain }} h-10 w-10">+</button>
                                    <button type="button" @click="more = !more" class="{{ $plain }} h-10 w-10"
                                        aria-label="{{ __('Note') }}"><i class="bi bi-three-dots"></i></button>
                                    <button type="button" wire:click="removeVariant('{{ $id }}')"
                                        class="{{ $plain }} h-10 w-10 hover:!text-rose-600"
                                        aria-label="{{ __('Remove') }}"><i class="bi bi-x-lg"></i></button>
                                </div>
                                <div x-show="more" x-cloak class="mt-2 flex gap-2">
                                    <input type="number" min="0" step="any"
                                        wire:model.blur="items.{{ $id }}.cost"
                                        class="{{ $input }} !w-32" placeholder="{{ __('Unit cost') }}">
                                    <input type="text" maxlength="255"
                                        wire:model.blur="items.{{ $id }}.note" class="{{ $input }}"
                                        placeholder="{{ __('Note') }}">
                                </div>
                                @foreach ($errors->get("items.$id.*") as $messages)
                                    <p class="{{ $err }}">{{ $messages[0] }}</p>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div
                        class="rounded-2xl border-2 border-dashed border-slate-200 py-10 text-center text-xs text-slate-400 dark:border-white/10">
                        <i class="bi bi-box-seam text-2xl"></i>
                        <p class="mt-2">{{ __('No products added yet.') }}</p>
                    </div>
                @endforelse
            </div>

            {{-- Footer --}}
            <footer
                class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-3 dark:border-white/10 dark:bg-slate-900">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    <b class="{{ $strong }}" x-text="changed"></b> {{ __('changed') }} ·
                    {{ __('Net') }} <b class="{{ $strong }}" x-text="net > 0 ? '+' + net : net"></b>
                </p>
                <div class="flex gap-2">
                    <button type="button" wire:click="closeForm"
                        class="{{ $plain }}">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="{{ $primary }}">
                        <i class="bi bi-floppy"></i> {{ $editingId ? __('Save changes') : __('Save draft') }}
                    </button>
                </div>
            </footer>
        </form>
    </div>
@endteleport
