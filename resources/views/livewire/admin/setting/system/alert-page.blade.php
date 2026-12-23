@php
    $card = 'rounded-2xl bg-white p-5 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10 sm:p-6';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 dark:bg-slate-800 dark:text-white dark:ring-white/10 dark:[color-scheme:dark]';
    $label = 'mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200';
    $title = 'text-base font-bold text-slate-900 dark:text-white';
    $sub = 'text-sm text-slate-500 dark:text-slate-400';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 disabled:opacity-60';
    $chip =
        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-sky-50 hover:text-sky-700 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/10';
    $switch =
        'relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500 dark:bg-slate-600';
    $iconBox = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg';
    $soft = 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300';
    $error = 'mt-1 text-xs text-rose-500';

    // group => [icon, [field => [label, explanation, icon]]]
    $groups = [
        __('Sales') => [
            'bi-cart3',
            [
                'allow_sale' => [__('New sale'), __('When a sale is completed'), 'bi-bag-check'],
                'allow_sale_void' => [__('Cancelled sale'), __('When a sale is voided'), 'bi-x-circle'],
                'allow_refund' => [__('Refund'), __('When money is returned'), 'bi-arrow-counterclockwise'],
            ],
            [
                'text' => 'text-sky-600',
                'box' => 'peer-checked:bg-sky-500',
                'card' => 'has-[:checked]:bg-sky-50/60 has-[:checked]:ring-sky-300 dark:has-[:checked]:bg-sky-500/10',
            ],
        ],
        __('Money') => [
            'bi-cash-stack',
            [
                'allow_purchase' => [__('Purchase'), __('When you buy from a supplier'), 'bi-truck'],
                'allow_payment' => [__('Payment'), __('When a payment is recorded'), 'bi-credit-card'],
                'allow_expense' => [__('Expense'), __('When an expense is added'), 'bi-receipt'],
            ],
            [
                'text' => 'text-emerald-600',
                'box' => 'peer-checked:bg-emerald-500',
                'card' =>
                    'has-[:checked]:bg-emerald-50/60 has-[:checked]:ring-emerald-300 dark:has-[:checked]:bg-emerald-500/10',
            ],
        ],
        __('Stock') => [
            'bi-box-seam',
            [
                'allow_stock_transfer' => [__('Stock transfer'), __('When stock is moved'), 'bi-arrow-left-right'],
                'allow_stock_adjustment' => [__('Stock adjustment'), __('When quantities are corrected'), 'bi-sliders'],
                'allow_stock_count' => [__('Stock count'), __('When stock is counted'), 'bi-clipboard-check'],
                'allow_low_stock' => [__('Low stock'), __('When a product is running out'), 'bi-exclamation-triangle'],
            ],
            [
                'text' => 'text-amber-600',
                'box' => 'peer-checked:bg-amber-500',
                'card' =>
                    'has-[:checked]:bg-amber-50/60 has-[:checked]:ring-amber-300 dark:has-[:checked]:bg-amber-500/10',
            ],
        ],
    ];
    $types = array_merge(...array_values(array_column($groups, 1)));

    $presets = [
        __('Everything') => ['bi-check2-all', array_keys($types)],
        __('Sales only') => ['bi-cart3', ['allow_sale', 'allow_sale_void', 'allow_refund']],
        __('Warnings only') => [
            'bi-shield-exclamation',
            ['allow_sale_void', 'allow_refund', 'allow_stock_adjustment', 'allow_low_stock'],
        ],
        __('Nothing') => ['bi-slash-circle', []],
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    @if (!$hasClient)
        <div
            class="rounded-2xl bg-amber-50 p-5 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
            <i class="bi bi-info-circle"></i>
            {{ __('Telegram notifications are set up by each client. Sign in as a client user to manage them.') }}
        </div>
    @else
        <header class="flex items-center gap-4">
            <span
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sky-500 text-xl text-white"><i
                    class="bi bi-telegram"></i></span>
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Telegram alerts') }}</h1>
                <p class="{{ $sub }}">
                    {{ __('Get a message on your phone when something happens in your shop.') }}</p>
            </div>
        </header>

        @php
            $activeCount = $routes->where('is_active', true)->count();
            $stats = [
                [
                    __('Bot'),
                    $setting?->is_active ? __('Ready') : __('Needs setup'),
                    'bi-robot',
                    (bool) $setting?->is_active,
                ],
                [__('Active locations'), $activeCount . ' / ' . $routes->count(), 'bi-geo-alt', $activeCount > 0],
                [
                    __('Alerts'),
                    $setting?->is_active && $activeCount ? __('Sending') : __('Not sending'),
                    'bi-send',
                    $setting?->is_active && $activeCount,
                ],
            ];
        @endphp
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ($stats as [$name, $value, $icon, $good])
                <div class="{{ $card }} !p-4 flex items-center gap-3">
                    <span
                        class="{{ $iconBox }} {{ $good ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $name }}</p>
                        <p class="text-lg font-bold text-slate-900 dark:text-white">{{ $value }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)]">
            {{-- Left: bot and saved locations --}}
            <aside class="space-y-5">
                <section class="{{ $card }} !p-5" x-data="{ open: @js(!$setting) }">
                    <div class="flex items-center gap-3">
                        <span
                            class="{{ $iconBox }} {{ $setting?->is_active ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15' : $soft }}"><i
                                class="bi bi-robot"></i></span>
                        <div class="min-w-0 flex-1">
                            <h2 class="{{ $title }}">{{ __('Your bot') }}</h2>
                            <p class="{{ $sub }}">
                                {{ $setting ? ($setting->is_active ? __('Turned on') : __('Turned off')) : __('Not connected') }}
                            </p>
                        </div>
                        <button type="button" @click="open = !open" :aria-expanded="open" class="{{ $chip }}"
                            aria-label="{{ __('Bot settings') }}">
                            <i class="bi" :class="open ? 'bi-x-lg' : 'bi-gear'"></i>
                        </button>
                    </div>

                    <form wire:submit="saveBot" x-show="open" x-cloak
                        class="mt-4 space-y-4 border-t border-slate-100 pt-4 dark:border-white/10">
                        <ol class="list-decimal space-y-1 pl-4 {{ $sub }}">
                            <li>{{ __('In Telegram, search for @BotFather and send /newbot.') }}</li>
                            <li>{{ __('Copy the token it gives you and paste it below.') }}</li>
                            <li>{{ __('Add your new bot to your Telegram group.') }}</li>
                        </ol>
                        <div x-data="{ show: false }">
                            <label for="bot_token" class="{{ $label }}">{{ __('Bot token') }}</label>
                            <div class="flex gap-2">
                                <input id="bot_token" type="password" :type="show ? 'text' : 'password'"
                                    wire:model="bot_token" autocomplete="new-password"
                                    placeholder="{{ $setting ? __('Leave blank to keep it') : '123456789:AAH...' }}"
                                    class="{{ $input }}">
                                <button type="button" @click="show = !show" class="{{ $chip }}"
                                    aria-label="{{ __('Show or hide token') }}">
                                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                                </button>
                            </div>
                            @error('bot_token')
                                <p class="{{ $error }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <label
                            class="flex cursor-pointer items-center justify-between gap-3 text-sm text-slate-700 dark:text-slate-200">
                            {{ __('Send Telegram messages') }}
                            <input type="checkbox" wire:model="is_active" class="peer sr-only">
                            <span class="{{ $switch }}"></span>
                        </label>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveBot"
                            class="{{ $primary }} w-full">{{ __('Save bot') }}</button>
                    </form>
                </section>

                <section class="{{ $card }} !p-3">
                    <div class="flex items-center justify-between px-2 py-2">
                        <h2 class="{{ $title }}">{{ __('Your locations') }} ({{ $routes->count() }})</h2>
                        <button type="button" wire:click="resetRouteForm" class="{{ $chip }}"><i
                                class="bi bi-plus-lg"></i> {{ __('New') }}</button>
                    </div>

                    @forelse ($routes as $route)
                        <article wire:key="route-{{ $route->id }}"
                            class="mt-1 flex items-center gap-2 rounded-xl p-2 {{ $editingRouteId === $route->id ? 'bg-sky-50 ring-1 ring-sky-300 dark:bg-sky-500/10 dark:ring-sky-500/40' : 'hover:bg-slate-50 dark:hover:bg-white/5' }}">
                            <span
                                class="{{ $iconBox }} {{ $route->is_active ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}"><i
                                    class="bi bi-geo-alt-fill"></i></span>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ $route->location?->name_en ?? __('Unknown location') }}</h3>
                                <p class="truncate text-xs text-slate-500" title="{{ $route->group_id }}">
                                    {{ $route->is_active ? __('On') : __('Off') }},
                                    {{ collect($types)->keys()->filter(fn($f) => $route->{$f})->count() }}/{{ count($types) }}
                                    {{ __('alerts') }}
                                </p>
                            </div>
                            <button type="button" wire:click="editRoute({{ $route->id }})"
                                aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"
                                @click="document.getElementById('route-form').scrollIntoView({ behavior: 'smooth' })"
                                class="{{ $chip }}"><i class="bi bi-pencil"></i></button>
                            <button type="button" wire:click="deleteRoute({{ $route->id }})"
                                aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"
                                wire:confirm="{{ __('Are you sure you want to delete this Telegram group configuration?') }}"
                                class="{{ $chip }} !text-rose-600"><i class="bi bi-trash3"></i></button>
                        </article>
                    @empty
                        <p class="{{ $sub }} px-2 py-6 text-center"><i
                                class="bi bi-bell-slash block text-2xl"></i>{{ __('No locations yet.') }}</p>
                    @endforelse
                </section>
            </aside>

            {{-- Right: editor --}}
            <section id="route-form" class="{{ $card }} min-w-0">
                <form wire:submit="saveRoute" class="space-y-6" x-data="{ advanced: false }" x-init="$wire.$watch('editingRouteId', () => advanced = !!$wire.message_thread_id || Object.keys($wire.topics).length > 0)">
                    <div class="flex items-center gap-3">
                        <span class="{{ $iconBox }} {{ $soft }}"><i
                                class="bi {{ $editingRouteId ? 'bi-pencil-square' : 'bi-geo-alt' }}"></i></span>
                        <div>
                            <h2 class="{{ $title }}">
                                {{ $editingRouteId ? __('Edit location') : __('Add a location') }}</h2>
                            <p class="{{ $sub }}">{{ __('Each location has its own Telegram group.') }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <span class="{{ $label }}">{{ __('Location') }}</span>
                            {{-- hide locations that already have a group, except the one being edited --}}
                            <div
                                wire:key="location-select-{{ $editingRouteId ?? 'new' }}-{{ $routes->pluck('location_id')->join('-') }}">
                                <x-searchable-select wire:model="location_id" :options="$locations->reject(
                                    fn($l) => $routes->contains(
                                        fn($r) => $r->location_id == $l->id && $r->id !== $editingRouteId,
                                    ),
                                )" sub-label-key="code"
                                    :placeholder="__('Select location')" :empty-text="__('No locations available')" />
                            </div>
                            @error('location_id')
                                <p class="{{ $error }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="group_id" class="{{ $label }}">{{ __('Telegram group ID') }}</label>
                            <input id="group_id" type="text" wire:model="group_id" placeholder="-100123456789"
                                class="{{ $input }}">
                            @error('group_id')
                                <p class="{{ $error }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="{{ $sub }} mr-1">{{ __('Quick choice') }}</span>
                        @foreach ($presets as $name => [$icon, $fields])
                            <button type="button" class="{{ $chip }}"
                                @click="@js(array_keys($types)).forEach(f => $wire[f] = @js($fields).includes(f))"
                                :class="@js(array_keys($types)).every(f => !!$wire[f] === @js($fields)
                                    .includes(f)) && '!bg-sky-600 !text-white !ring-sky-600'">
                                <i class="bi {{ $icon }}"></i> {{ $name }}
                            </button>
                        @endforeach
                    </div>

                    <div x-data="{ get on() { return @js(array_keys($types)).filter(f => $wire[f]).length } }" aria-live="polite">
                        <p class="mb-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            <span x-text="on" class="tabular-nums"></span> / {{ count($types) }}
                            {{ __('alerts on') }}
                        </p>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                            <div class="h-full rounded-full bg-sky-500 transition-all duration-300 motion-reduce:transition-none"
                                :style="`width: ${on / {{ count($types) }} * 100}%`"></div>
                        </div>
                    </div>

                    @foreach ($groups as $group => [$groupIcon, $items, $tone])
                        <fieldset wire:key="group-{{ $loop->index }}" x-data="{ fields: @js(array_keys($items)), get on() { return this.fields.filter(f => $wire[f]).length } }">
                            <legend class="sr-only">{{ $group }}</legend>
                            <div
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">
                                <i class="bi {{ $groupIcon }} {{ $tone['text'] }}"></i> {{ $group }}
                                <span class="text-xs font-medium tabular-nums text-slate-400"
                                    x-text="`${on}/${fields.length}`"></span>
                                <button type="button" class="{{ $chip }} ml-auto"
                                    @click="const v = on !== fields.length; fields.forEach(f => $wire[f] = v)"
                                    x-text="on === fields.length ? @js(__('Turn all off')) : @js(__('Turn all on'))"></button>
                            </div>
                            <div class="grid items-start gap-3 md:grid-cols-2">
                                @foreach ($items as $field => [$text, $help, $icon])
                                    <div wire:key="type-{{ $field }}"
                                        class="rounded-xl p-3 ring-1 ring-slate-200 dark:ring-white/10 {{ $tone['card'] }}">
                                        <label class="flex cursor-pointer items-center gap-3">
                                            <input type="checkbox" wire:model="{{ $field }}"
                                                class="peer sr-only">
                                            <span
                                                class="{{ $iconBox }} bg-slate-100 text-slate-400 peer-checked:text-white dark:bg-slate-800 {{ $tone['box'] }}"><i
                                                    class="bi {{ $icon }}"></i></span>
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $text }}</span>
                                                <span
                                                    class="block text-xs text-slate-500 dark:text-slate-400">{{ $help }}</span>
                                            </span>
                                            <span class="{{ $switch }}"></span>
                                        </label>
                                        <input x-show="advanced && $wire.{{ $field }}" x-cloak type="number"
                                            min="1" wire:model="topics.{{ $field }}"
                                            aria-label="{{ __('Topic ID') }}: {{ $text }}"
                                            placeholder="{{ __('Topic ID (blank = default)') }}"
                                            class="{{ $input }} mt-2 !py-1.5">
                                        @error('topics.' . $field)
                                            <p class="{{ $error }}">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <div>
                        <button type="button" @click="advanced = !advanced" :aria-expanded="advanced"
                            class="text-sm font-semibold text-sky-700 dark:text-sky-300">
                            <i class="bi" :class="advanced ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                            {{ __('Use Telegram topics (optional)') }}
                        </button>
                        <div x-show="advanced" x-cloak class="mt-3 sm:w-64">
                            <label for="message_thread_id"
                                class="{{ $label }}">{{ __('Default topic ID') }}</label>
                            <input id="message_thread_id" type="number" min="1"
                                wire:model="message_thread_id" class="{{ $input }}">
                        </div>
                        @error('message_thread_id')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- stays in view while scrolling the alerts --}}
                    <div
                        class="sticky bottom-0 -mx-5 -mb-5 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl border-t border-slate-100 bg-white px-5 py-4 dark:border-white/10 dark:bg-slate-900 sm:-mx-6 sm:-mb-6 sm:px-6">
                        <label
                            class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200">
                            <input type="checkbox" wire:model="route_active" class="peer sr-only">
                            <span class="{{ $switch }}"></span> {{ __('Alerts on for this location') }}
                        </label>
                        <div class="flex gap-2">
                            @if ($editingRouteId)
                                <button type="button" wire:click="resetRouteForm"
                                    class="{{ $chip }}">{{ __('Cancel') }}</button>
                            @endif
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveRoute"
                                class="{{ $primary }}">
                                <i class="bi bi-check-lg" wire:loading.remove wire:target="saveRoute"></i>
                                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="saveRoute"></i>
                                {{ $editingRouteId ? __('Save changes') : __('Save location') }}
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
