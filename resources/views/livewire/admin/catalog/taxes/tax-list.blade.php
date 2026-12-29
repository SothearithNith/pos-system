@php
    use App\Livewire\Admin\Catalog\Taxes\TaxForm;

    $img = app(\App\Services\ImageUploadService::class);
    $isPlatform = !$this->scopedClientId;
    $canManage = fn($t) => $isPlatform || (int) $t->client_id === $this->scopedClientId;
    $percent = fn($rate) => rtrim(rtrim((string) $rate, '0'), '.') . '%';
    $typeTone = fn($type) => $type === 'inclusive'
        ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300'
        : 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300';

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200/80 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800 dark:focus:ring-indigo-400';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';

    $scopeOptions = collect([['id' => 'shared', 'name_en' => __('Shared taxes')]]);
    if ($isPlatform) {
        $scopeOptions = $scopeOptions->merge(
            $this->filterClients->map(fn($c) => ['id' => (string) $c->id, 'name_en' => $c->name_en]),
        );
    } else {
        $scopeOptions->push(['id' => 'mine', 'name_en' => __('My taxes')]);
    }

    $tiles = [
        [
            'click' => "\$set('status', '')",
            'selected' => $status === '',
            'label' => __('All taxes'),
            'value' => $stats['total'],
            'icon' => 'bi-percent',
            'tone' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        ],
        [
            'click' => "\$set('status', '1')",
            'selected' => $status === '1',
            'label' => __('Active'),
            'value' => $stats['active'],
            'icon' => 'bi-check2-circle',
            'tone' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        ],
        [
            'click' => "\$set('status', '0')",
            'selected' => $status === '0',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-pause-circle',
            'tone' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        ],
        [
            'click' => "\$set('scopeFilter', '" . ($scopeFilter === 'shared' ? '' : 'shared') . "')",
            'selected' => $scopeFilter === 'shared',
            'label' => __('Shared taxes'),
            'value' => $stats['shared'],
            'icon' => 'bi-globe2',
            'tone' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
        ],
    ];
@endphp

<div class="space-y-6" x-data="{ toast: null, t: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Taxes') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $isPlatform
                    ? __('Manage shared tax rates and client-specific rates.')
                    : __('Shared taxes are ready to use. Add your own for anything missing.') }}
            </p>
        </div>

        @can('taxes.create')
            <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 active:scale-[.99]">
                <i class="bi bi-plus-lg"></i> {{ __('New tax') }}
            </button>
        @endcan
    </div>

    {{-- KPI tiles --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <button type="button" wire:click="{{ $tile['click'] }}"
                class="flex items-center gap-3.5 rounded-2xl bg-white p-4 text-left transition hover:-translate-y-0.5 hover:shadow-md hover:shadow-slate-900/5 active:translate-y-0 dark:bg-slate-900 dark:hover:bg-slate-800 {{ $tile['selected'] ? 'ring-2 ring-indigo-500 dark:ring-indigo-400' : 'ring-1 ring-slate-200/70 dark:ring-white/10' }}">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tile['tone'] }}">
                    <i class="bi {{ $tile['icon'] }}"></i>
                </span>
                <span class="min-w-0">
                    <span
                        class="block text-2xl font-bold leading-none tabular-nums tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                    <span
                        class="mt-1 block truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- List card --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">

        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search name or code…') }}" class="{{ $input }} pl-10">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="w-full sm:w-56">
                    <x-searchable-select wire:model.live="scopeFilter" :options="$scopeOptions" :placeholder="__('All owners')" />
                </div>

                @if ($status !== '' || $scopeFilter !== '' || $search !== '')
                    <button type="button" wire:click="$set('status', ''); $set('scopeFilter', ''); $set('search', '')"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 active:bg-slate-300 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-white/20 dark:active:bg-white/25">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                    </button>
                @endif
            </div>
        </div>

        <div wire:loading.delay.short wire:target="search,status,scopeFilter,perPage,gotoPage,nextPage,previousPage"
            class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

        @if ($taxes->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-20 text-center">
                <span
                    class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10">
                    <i class="bi bi-percent"></i>
                </span>
                <p class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('No taxes found') }}</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Try changing your search or filters.') }}</p>
            </div>
        @else
            {{-- One responsive list for desktop and mobile --}}
            @foreach ($groups as $groupId => $items)
                @if ($isGrouped)
                    @php $client = $items->first()->client; @endphp
                    <button type="button" wire:key="gh-{{ $groupId }}"
                        @click="closed[{{ $groupId }}] = ! closed[{{ $groupId }}]"
                        class="flex w-full items-center gap-3 border-y border-slate-100 bg-slate-50/60 px-5 py-2.5 text-left transition hover:bg-slate-100/70 active:bg-slate-100 dark:border-white/5 dark:bg-white/[0.04] dark:hover:bg-white/[0.07] dark:active:bg-white/10">
                        <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200"
                            :class="closed[{{ $groupId }}] ? '-rotate-90' : ''"></i>

                        @if ($groupId === 0)
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                                <i class="bi bi-globe2"></i>
                            </span>
                        @elseif ($client?->logo)
                            <img src="{{ $img->url($client->logo) }}" alt="" loading="lazy"
                                class="h-7 w-7 shrink-0 rounded-lg object-cover ring-1 ring-slate-200 dark:ring-white/10">
                        @else
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                                {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                            </span>
                        @endif

                        <span class="min-w-0 truncate text-sm font-semibold text-slate-900 dark:text-white">
                            {{ $groupId === 0 ? __('Shared taxes') : $client?->name_en ?? __('Unknown client') }}
                        </span>
                        <span
                            class="ml-auto rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ $items->count() }}</span>
                    </button>
                @endif

                <div wire:key="gb-{{ $groupId }}" class="divide-y divide-slate-100 dark:divide-white/5"
                    @if ($isGrouped) x-show="! closed[{{ $groupId }}]" @endif>
                    @foreach ($items as $tax)
                        @php $manage = $canManage($tax); @endphp
                        <div wire:key="tax-{{ $tax->id }}"
                            class="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-3.5 transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">

                            {{-- Rate badge --}}
                            <span
                                class="flex h-12 w-16 shrink-0 items-center justify-center rounded-xl text-sm font-bold tabular-nums {{ $tax->is_active ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}">
                                {{ $percent($tax->rate) }}
                            </span>

                            <div class="min-w-[10rem] flex-1">
                                <p
                                    class="flex flex-wrap items-center gap-2 font-semibold text-slate-900 dark:text-white">
                                    {{ $tax->name_en }}
                                    @if ($tax->is_default)
                                        <span
                                            class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                                            <i class="bi bi-star-fill"></i> {{ __('Default') }}
                                        </span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    <span class="font-mono">{{ $tax->code }}</span>
                                    @if ($tax->name_kh)
                                        · {{ $tax->name_kh }}
                                    @endif
                                </p>
                            </div>

                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeTone($tax->tax_type) }}">
                                {{ __(TaxForm::TYPES[$tax->tax_type] ?? $tax->tax_type) }}
                            </span>

                            {{-- Status --}}
                            <div class="w-24">
                                @if ($manage && auth()->user()->can('taxes.edit'))
                                    <button type="button" wire:click="toggleStatus({{ $tax->id }})"
                                        role="switch" aria-checked="{{ $tax->is_active ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2">
                                        <span
                                            class="relative h-5 w-9 shrink-0 rounded-full transition {{ $tax->is_active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                                            <span
                                                class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all {{ $tax->is_active ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                        </span>
                                        <span
                                            class="text-xs font-semibold {{ $tax->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                            {{ $tax->is_active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </button>
                                @else
                                    <span
                                        class="text-xs font-semibold {{ $tax->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                        {{ $tax->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Actions --}}
                            <div class="ml-auto flex w-28 justify-end gap-1">
                                @if ($manage)
                                    @can('taxes.edit')
                                        @unless ($tax->is_default)
                                            <button type="button" wire:click="setDefault({{ $tax->id }})"
                                                title="{{ __('Set as default') }}"
                                                class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600 active:scale-95 dark:hover:bg-amber-500/10 dark:hover:text-amber-300">
                                                <i class="bi bi-star"></i>
                                            </button>
                                        @endunless
                                        <button type="button" wire:click="edit({{ $tax->id }})"
                                            title="{{ __('Edit') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600 active:scale-95 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endcan
                                    @can('taxes.delete')
                                        <button type="button" wire:click="confirmDelete({{ $tax->id }})"
                                            title="{{ __('Delete') }}"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 active:scale-95 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    @endcan
                                @else
                                    <span class="inline-flex items-center gap-1.5 p-2 text-xs text-slate-400">
                                        <i class="bi bi-lock"></i> {{ __('Read only') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$taxes" />
            </div>
        @endif
    </div>

    {{-- Create / Edit modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" x-data="{ show: false }"
            x-init="$nextTick(() => show = true)">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                class="relative flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25">
                            <i class="bi {{ $form->tax ? 'bi-pencil-square' : 'bi-percent' }}"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $form->tax ? __('Edit tax') : __('New tax') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Set the rate used at checkout.') }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 shadow-sm ring-1 ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600 active:scale-95 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-rose-500/20 dark:hover:text-rose-300">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    @if ($isPlatform)
                        <div>
                            <label class="{{ $label }}">{{ __('Available to') }}</label>
                            <x-searchable-select wire:model="form.client_id" :options="$this->clientOptions" subLabelKey="name_kh"
                                :placeholder="__('Shared tax (every client)')" :disabled="(bool) $form->tax" />
                            @error('form.client_id')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="form.name_en"
                                class="{{ $input }}" placeholder="Value Added Tax" autofocus>
                            @error('form.name_en')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                            <input id="name_kh" type="text" wire:model="form.name_kh"
                                class="{{ $input }}">
                            @error('form.name_kh')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="code" class="{{ $label }}">{{ __('Code') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="code" type="text" wire:model="form.code"
                                class="{{ $input }} uppercase" placeholder="VAT10">
                            @error('form.code')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="rate" class="{{ $label }}">{{ __('Rate (%)') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="rate" type="number" step="0.01" min="0" max="100"
                                wire:model="form.rate" class="{{ $input }}" placeholder="10">
                            <div class="mt-1.5 flex gap-1.5">
                                @foreach (['0', '5', '10'] as $preset)
                                    <button type="button" @click="$wire.form.rate = '{{ $preset }}'"
                                        class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 active:scale-95 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-300">{{ $preset }}%</button>
                                @endforeach
                            </div>
                            @error('form.rate')
                                <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Tax type --}}
                    <div>
                        <span class="{{ $label }}">{{ __('Tax type') }}</span>
                        <div class="grid grid-cols-2 gap-2.5">
                            @foreach (TaxForm::TYPES as $value => $name)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model="form.tax_type" value="{{ $value }}"
                                        class="peer sr-only">
                                    <span
                                        class="block h-full rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 transition peer-checked:bg-indigo-50 peer-checked:ring-2 peer-checked:ring-indigo-500 peer-focus-visible:ring-2 dark:bg-slate-800/60 dark:ring-white/10 hover:bg-slate-100 dark:hover:bg-slate-800 dark:peer-checked:bg-indigo-500/10 dark:peer-checked:ring-indigo-400">
                                        <span
                                            class="block text-sm font-semibold text-slate-900 dark:text-white">{{ __($name) }}</span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">
                                            {{ $value === 'inclusive' ? __('Already in the price') : __('Added on top of the price') }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('form.tax_type')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Live price example, calculated in the browser --}}
                    <div class="grid grid-cols-3 gap-2 rounded-xl border border-dashed border-indigo-200 p-3 text-center dark:border-indigo-500/30"
                        x-data="{
                            price: 100,
                            get rate() { return parseFloat(this.$wire.form.rate) || 0 },
                            get inclusive() { return this.$wire.form.tax_type === 'inclusive' },
                            get tax() { return this.inclusive ? this.price - this.price / (1 + this.rate / 100) : this.price * this.rate / 100 },
                            get total() { return this.inclusive ? this.price : this.price + this.tax },
                        }">
                        <div>
                            <p class="text-[11px] text-slate-400">{{ __('Item price') }}</p>
                            <p class="text-sm font-bold tabular-nums text-slate-900 dark:text-white"
                                x-text="price.toFixed(2)"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">{{ __('Tax') }}</p>
                            <p class="text-sm font-bold tabular-nums text-indigo-600 dark:text-indigo-300"
                                x-text="tax.toFixed(2)"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">{{ __('Customer pays') }}</p>
                            <p class="text-sm font-bold tabular-nums text-slate-900 dark:text-white"
                                x-text="total.toFixed(2)"></p>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                        <textarea id="description" rows="2" wire:model="form.description" class="{{ $input }}"></textarea>
                        @error('form.description')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-2">
                        @foreach (['is_default' => __('Default tax'), 'is_active' => __('Tax is active')] as $field => $text)
                            <label wire:key="switch-{{ $field }}"
                                class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 hover:bg-slate-100 dark:bg-slate-800/60 dark:ring-white/10 dark:hover:bg-slate-800">
                                <span
                                    class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ $text }}</span>
                                <input type="checkbox" wire:model="form.{{ $field }}" class="peer sr-only">
                                <span
                                    class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 dark:bg-slate-600 dark:peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:after:left-[1.375rem]"></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-check2-circle"></i> {{ $form->tax ? __('Save changes') : __('Create tax') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                    <i class="bi bi-exclamation-triangle"></i>
                </span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this tax?') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('This action cannot be undone.') }}
                </p>
                <div class="mt-5 flex gap-2">
                    <button type="button" wire:click="$set('confirmingDeleteId', null)"
                        class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
                </div>
            </div>
        </div>
    @endif
 
</div>
