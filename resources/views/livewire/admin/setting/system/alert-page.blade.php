@php
    $card =
        'rounded-2xl bg-white p-5 shadow-sm shadow-slate-900/5 ring-1 ring-slate-200/70 dark:bg-slate-900 dark:shadow-none dark:ring-white/10 sm:p-6';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800 dark:[color-scheme:dark]';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $title = 'text-base font-bold text-slate-900 dark:text-white';
    $sub = 'text-sm text-slate-500 dark:text-slate-400';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900';
    $switch =
        'relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600';
    $iconBox = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg';

    // group => icon, colour, [field => label, icon]
    $notificationGroups = [
        __('Sales') => [
            'bi-cart3',
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
            [
                'allow_sale' => [__('Sale'), 'bi-bag-check'],
                'allow_sale_void' => [__('Sale Void'), 'bi-x-circle'],
                'allow_refund' => [__('Refund'), 'bi-arrow-counterclockwise'],
            ],
        ],
        __('Financial') => [
            'bi-cash-stack',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
            [
                'allow_purchase' => [__('Purchase'), 'bi-truck'],
                'allow_payment' => [__('Payment'), 'bi-credit-card'],
                'allow_expense' => [__('Expense'), 'bi-receipt'],
            ],
        ],
        __('Inventory') => [
            'bi-box-seam',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
            [
                'allow_stock_transfer' => [__('Stock Transfer'), 'bi-arrow-left-right'],
                'allow_stock_adjustment' => [__('Stock Adjustment'), 'bi-sliders'],
                'allow_stock_count' => [__('Stock Count'), 'bi-clipboard-check'],
                'allow_low_stock' => [__('Low Stock'), 'bi-exclamation-triangle'],
            ],
        ],
    ];
    $types = array_merge(...array_values(array_column($notificationGroups, 2)));
@endphp

<div class="space-y-5">
    @if (!$hasClient)
        <div
            class="rounded-2xl bg-amber-50 p-5 text-sm text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
            <i class="bi bi-info-circle"></i>
            {{ __('Telegram notifications are set up by each client. Sign in as a client user to manage them.') }}
        </div>
    @else
        {{-- Bot --}}
        <section class="{{ $card }}">
            <div class="mb-5 flex flex-wrap items-center gap-4">
                <span class="{{ $iconBox }} bg-gradient-to-br from-sky-400 to-blue-600 text-white"><i
                        class="bi bi-telegram"></i></span>
                <div class="min-w-0 flex-1 basis-56">
                    <h2 class="{{ $title }}">{{ __('Telegram Bot Configuration') }}</h2>
                    <p class="{{ $sub }}">{{ __('Connect your Telegram bot to receive POS notifications.') }}
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $setting?->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                    <span
                        class="h-2 w-2 rounded-full {{ $setting?->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ $setting ? ($setting->is_active ? __('Connected') : __('Turned off')) : __('Not connected') }}
                </span>
            </div>

            <form wire:submit="saveBot" class="space-y-4">
                <div x-data="{ show: false }">
                    <label for="bot_token" class="{{ $label }}">{{ __('Bot Token') }}</label>
                    <div class="relative">
                        <input id="bot_token" :type="show ? 'text' : 'password'" type="password" wire:model="bot_token"
                            autocomplete="new-password"
                            placeholder="{{ $setting ? __('Leave blank to keep the current token') : __('Enter Telegram bot token') }}"
                            class="{{ $input }} pr-11 font-mono">
                        <button type="button" @click="show = !show" aria-label="{{ __('Show or hide token') }}"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                            <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('bot_token')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <label class="relative flex cursor-pointer items-center gap-3">
                        <input type="checkbox" wire:model="is_active" class="peer sr-only">
                        <span class="{{ $switch }}"></span>
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Enable Telegram notifications') }}</span>
                    </label>
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveBot"
                        class="{{ $primary }}">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="saveBot"></i>
                        {{ __('Save Bot Configuration') }}
                    </button>
                </div>
            </form>
        </section>

        {{-- Route form --}}
        <section id="route-form" class="{{ $card }} {{ $editingRouteId ? '!ring-2 !ring-indigo-500' : '' }}">
            <div class="mb-5 flex items-center gap-4">
                <span
                    class="{{ $iconBox }} bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                        class="bi {{ $editingRouteId ? 'bi-pencil-square' : 'bi-geo-alt' }}"></i></span>
                <div>
                    <h2 class="{{ $title }}">{{ __('Location Notification Settings') }}</h2>
                    <p class="{{ $sub }}">{{ __('Configure one Telegram group for each stock location.') }}
                    </p>
                </div>
            </div>

            <form wire:submit="saveRoute" class="space-y-6">
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label for="location_id" class="{{ $label }}">{{ __('Stock Location') }}</label>
                        <select id="location_id" wire:model="location_id" class="{{ $input }}">
                            <option value="">{{ __('Select location') }}</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @disabled($routes->contains(fn($r) => $r->location_id == $location->id && $r->id !== $editingRouteId))>
                                    {{ $location->name_en }} {{ $location->code ? '(' . $location->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('location_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="group_id" class="{{ $label }}">{{ __('Telegram Group ID') }}</label>
                        <input id="group_id" type="text" wire:model="group_id" placeholder="-100123456789"
                            class="{{ $input }} font-mono">
                        @error('group_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="message_thread_id"
                            class="{{ $label }}">{{ __('Default Topic ID (Optional)') }}</label>
                        <input id="message_thread_id" type="number" min="1" wire:model="message_thread_id"
                            placeholder="{{ __('Enter topic ID') }}" class="{{ $input }}">
                        @error('message_thread_id')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Notification types. Ticks stay in the browser until Save. --}}
                <div x-data="{
                    all: @js(array_keys($types)),
                    count(fields) { return fields.filter(f => $wire[f]).length },
                    toggle(fields) {
                        const on = this.count(fields) !== fields.length;
                        fields.forEach(f => $wire[f] = on);
                    },
                }">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ __('Notification Types') }}
                            <span
                                class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] tabular-nums text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"
                                x-text="count(all) + ' / ' + all.length"></span>
                        </h3>
                        <button type="button" @click="toggle(all)"
                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-white/10"
                            x-text="count(all) === all.length ? @js(__('Clear all')) : @js(__('Select all'))">{{ __('Select all') }}</button>
                    </div>

                    <div class="space-y-4">
                        @foreach ($notificationGroups as $group => [$groupIcon, $tone, $items])
                            <div wire:key="group-{{ $loop->index }}" x-data="{ fields: @js(array_keys($items)) }">
                                <button type="button" @click="toggle(fields)" title="{{ __('Select all') }}"
                                    class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-lg {{ $tone }}"><i
                                            class="bi {{ $groupIcon }}"></i></span>
                                    {{ $group }}
                                    <span class="tabular-nums text-slate-400"
                                        x-text="count(fields) + '/' + fields.length"></span>
                                </button>

                                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                                    @foreach ($items as $field => [$text, $icon])
                                        <div wire:key="type-{{ $field }}" class="space-y-1.5">
                                            <label
                                                class="relative flex cursor-pointer select-none items-center gap-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70 transition hover:ring-indigo-300 active:scale-[0.98] has-[:checked]:bg-indigo-50 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500 dark:bg-white/[0.03] dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/15">
                                                <input type="checkbox" wire:model="{{ $field }}"
                                                    class="peer sr-only">
                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-slate-400 transition peer-checked:bg-indigo-600 peer-checked:text-white dark:bg-slate-800"><i
                                                        class="bi {{ $icon }}"></i></span>
                                                <span
                                                    class="min-w-0 flex-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ $text }}</span>
                                                <span
                                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-slate-300 text-white transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:border-slate-600 dark:peer-focus-visible:ring-offset-slate-900 [&>i]:opacity-0 peer-checked:[&>i]:opacity-100"><i
                                                        class="bi bi-check-lg text-xs"></i></span>
                                            </label>
                                            <div x-show="$wire.{{ $field }}"
                                                class="flex items-center gap-2 pl-1">
                                                <span class="shrink-0 text-xs text-slate-500 dark:text-slate-400">#
                                                    {{ __('Topic ID') }}</span>
                                                <input type="number" min="1" inputmode="numeric"
                                                    wire:model="topics.{{ $field }}"
                                                    aria-label="{{ __('Topic ID') }}: {{ $text }}"
                                                    placeholder="{{ __('Default') }}"
                                                    class="{{ $input }} !py-1.5 font-mono">
                                            </div>
                                            @error('topics.' . $field)
                                                <p class="text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div
                    class="flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                    <label class="relative flex cursor-pointer items-center gap-3">
                        <input type="checkbox" wire:model="route_active" class="peer sr-only">
                        <span class="{{ $switch }}"></span>
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Enable this location') }}</span>
                    </label>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        @if ($editingRouteId)
                            <button type="button" wire:click="resetRouteForm"
                                class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
                        @endif
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveRoute"
                            class="{{ $primary }}">
                            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="saveRoute"></i>
                            {{ $editingRouteId ? __('Update Settings') : __('Save Location Settings') }}
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Existing routes --}}
        <section>
            <h2 class="{{ $title }} mb-3">
                {{ __('Configured Locations') }}
                <span
                    class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500 dark:bg-white/10 dark:text-slate-300">{{ $routes->count() }}</span>
            </h2>

            <div class="grid gap-3 lg:grid-cols-2">
                @forelse ($routes as $route)
                    <article wire:key="route-{{ $route->id }}"
                        class="{{ $card }} flex flex-col gap-4 {{ $editingRouteId === $route->id ? '!ring-2 !ring-indigo-500' : '' }}">
                        <div class="flex items-start gap-3">
                            <span
                                class="{{ $iconBox }} {{ $route->is_active ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-400 dark:bg-white/10' }}"><i
                                    class="bi bi-geo-alt-fill"></i></span>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate font-semibold text-slate-900 dark:text-white">
                                    {{ $route->location?->name_en ?? __('Unknown location') }}</h3>
                                <p class="truncate font-mono text-xs text-slate-500 dark:text-slate-400"
                                    title="{{ __('Group ID') }}">
                                    {{ $route->group_id }}{{ $route->message_thread_id ? ' · ' . __('Topic') . ' ' . $route->message_thread_id : '' }}
                                </p>
                            </div>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $route->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400' }}">
                                {{ $route->is_active ? __('Active') : __('Inactive') }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-wrap content-start gap-1.5">
                            @foreach ($types as $field => [$text, $icon])
                                @if ($route->{$field})
                                    <span
                                        class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300"><i
                                            class="bi {{ $icon }}"></i> {{ $text }}@if ($route->topic_ids[$field] ?? null)
                                            <b class="font-mono">#{{ $route->topic_ids[$field] }}</b>
                                        @endif
                                    </span>
                                @endif
                            @endforeach
                        </div>

                        <div class="flex justify-end gap-1 border-t border-slate-100 pt-3 dark:border-white/10">
                            <button type="button" wire:click="editRoute({{ $route->id }})"
                                @click="document.getElementById('route-form').scrollIntoView({ behavior: 'smooth' })"
                                class="rounded-lg px-3 py-1.5 text-sm font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10"><i
                                    class="bi bi-pencil-square"></i> {{ __('Edit') }}</button>
                            <button type="button" wire:click="deleteRoute({{ $route->id }})"
                                wire:confirm="{{ __('Are you sure you want to delete this Telegram group configuration?') }}"
                                class="rounded-lg px-3 py-1.5 text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10"><i
                                    class="bi bi-trash3"></i> {{ __('Delete') }}</button>
                        </div>
                    </article>
                @empty
                    <div
                        class="rounded-2xl border border-dashed border-slate-200 p-10 text-center dark:border-white/10 lg:col-span-2">
                        <i class="bi bi-bell-slash text-2xl text-slate-400"></i>
                        <p class="mt-2 {{ $sub }}">
                            {{ __('No Telegram notification locations configured yet.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>
    @endif
</div>
