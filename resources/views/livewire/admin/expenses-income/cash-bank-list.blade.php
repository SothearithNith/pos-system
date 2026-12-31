@php
    $label = 'mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300';
    $err = 'mt-1 text-xs text-rose-500';
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $overlay = 'fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4';
    $panel =
        'relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl dark:bg-slate-900 dark:ring-1 dark:ring-white/10';
    $money = fn($v, $cur) => $cur === 'KHR' ? number_format((float) $v, 0) . ' ៛' : '$' . number_format((float) $v, 2);
    $styles = [
        'cash' => ['bi-cash-stack', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15'],
        'bank' => ['bi-bank', 'bg-amber-50 text-amber-600 dark:bg-amber-500/15'],
    ];
    $tabs = [
        '' => [__('All accounts'), $counts->sum()],
        'cash' => [__('Cash'), $counts['cash'] ?? 0],
        'bank' => [__('Bank'), $counts['bank'] ?? 0],
    ];
@endphp

<div class="space-y-5">
    <x-busy target="save,delete,toggle" />

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Manage your cash drawers and bank accounts.') }}
        </p>
        <button type="button" wire:click="create" class="pf-btn"><i class="bi bi-plus-lg"></i>
            {{ __('New account') }}</button>
    </div>

    {{-- Balances: USD and KHR are separate money --}}
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach (['USD' => 'from-indigo-500 to-violet-600', 'KHR' => 'from-emerald-500 to-teal-600'] as $cur => $gradient)
            <div class="rounded-2xl bg-gradient-to-br {{ $gradient }} p-5 text-white shadow-sm">
                <p class="text-xs font-semibold opacity-80">{{ __('Total balance') }} · {{ $cur }}</p>
                <p class="mt-1 truncate text-2xl font-bold tabular-nums">{{ $money($balances[$cur] ?? 0, $cur) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filters and list in one card --}}
    <div class="{{ $card }}">
        {{-- Filters --}}
        <div class="flex flex-col gap-2 border-b border-slate-100 p-3 lg:flex-row lg:items-center dark:border-white/10">
            <div class="flex gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/5">
                @foreach ($tabs as $key => [$text, $count])
                    <button type="button" wire:key="tab-{{ $key ?: 'all' }}"
                        wire:click="$set('type', '{{ $key }}')"
                        aria-pressed="{{ $type === $key ? 'true' : 'false' }}"
                        class="flex-1 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold {{ $type === $key ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800' : 'text-slate-500' }}">
                        {{ $text }} <span class="text-xs opacity-60">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search accounts…') }}" class="pf-input pl-10">
            </div>
            @if ($isAdmin)
                <div class="w-full lg:w-56"><x-searchable-select wire:model.live="clientFilter" :options="$clients"
                        :placeholder="__('All clients')" /></div>
            @endif
        </div>

        {{-- Account cards --}}
        <div class="grid gap-3 p-3 sm:grid-cols-2 xl:grid-cols-3" wire:loading.class="opacity-60">
            @forelse ($accounts as $a)
                @php [$icon, $color] = $styles[$a->account_type] ?? ['bi-wallet2', 'bg-slate-100 text-slate-600']; @endphp
                <div wire:key="acc-{{ $a->id }}"
                    class="flex flex-col rounded-2xl p-5 ring-1 ring-slate-200/70 dark:ring-white/10">
                    <div class="flex items-start gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $color }}"><i
                                class="bi {{ $icon }}"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-slate-900 dark:text-white">{{ $a->name }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $a->account_number ?: __(ucfirst($a->account_type)) }}
                            </p>
                            @if ($isAdmin)
                                <p class="truncate text-xs text-indigo-500">{{ db_translation($a->client, 'name') }}
                                </p>
                            @endif
                        </div>
                        <button type="button" wire:click="toggle({{ $a->id }})"
                            class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $a->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">{{ $a->is_active ? __('Active') : __('Inactive') }}</button>
                    </div>

                    <p class="mt-4 text-xs font-semibold text-slate-500">{{ __('Balance') }}</p>
                    <p
                        class="truncate text-2xl font-bold tabular-nums {{ $a->current_balance < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-white' }}">
                        {{ $money($a->current_balance, $a->currency) }}</p>
                    <p class="text-xs text-slate-400">{{ __('Opening') }}:
                        {{ $money($a->opening_balance, $a->currency) }}
                    </p>

                    <div
                        class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-white/10">
                        <span class="truncate text-xs text-slate-500"><i class="bi bi-geo-alt mr-1"></i>
                            {{ db_translation($a->location, 'name') ?? ($a->location?->name ?? '—') }}</span>
                        <div class="flex gap-1">
                            <button type="button" wire:click="edit({{ $a->id }})" class="pf-icon-btn"
                                title="{{ __('Edit') }}"><i class="bi bi-pencil-square"></i></button>
                            <button type="button" wire:click="askDelete({{ $a->id }})"
                                class="pf-icon-btn !text-rose-600" title="{{ __('Delete') }}"><i
                                    class="bi bi-trash3"></i></button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center text-slate-500">
                    <i class="bi bi-wallet2 mb-2 block text-4xl text-slate-300"></i>{{ __('No accounts found') }}
                </div>
            @endforelse
        </div>

        @if ($accounts->hasPages())
            <div class="border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination :paginator="$accounts" />
            </div>
        @endif
    </div>

    {{-- Form modal --}}
    @if ($showForm)
        <div class="{{ $overlay }}" wire:key="form-modal" x-data="{ show: false }" x-init="$nextTick(() => show = true)"
            @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100" class="{{ $panel }} sm:max-w-xl">

                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white"><i
                            class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-wallet2' }}"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-bold text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit account') : __('New account') }}</h2>
                        <p class="text-xs text-slate-500">
                            {{ $editingId ? __('Update account details.') : __('Add a cash or bank account.') }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10"><i
                            class="bi bi-x-lg"></i></button>
                </div>

                <div class="grid flex-1 gap-4 overflow-y-auto px-5 py-5 sm:grid-cols-2">
                    @if ($isAdmin && !$editingId)
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}">{{ __('Client') }} <span
                                    class="text-rose-500">*</span></label>
                            <x-searchable-select wire:model.live="formClientId" :options="$clients" :placeholder="__('Select client')" />
                            @error('formClientId')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @foreach ([['account_type', __('Type'), ['cash' => __('Cash'), 'bank' => __('Bank')]], ['currency', __('Currency'), ['USD' => '$ USD', 'KHR' => '៛ KHR']]] as [$field, $text, $choices])
                        <fieldset>
                            <legend class="{{ $label }}">{{ $text }} <span
                                    class="text-rose-500">*</span></legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($choices as $value => $choice)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="{{ $field }}" value="{{ $value }}"
                                            wire:model="{{ $field }}" class="peer sr-only">
                                        <span
                                            class="block rounded-xl border border-slate-200 py-2.5 text-center text-sm font-semibold text-slate-500 transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/30 dark:border-white/10 dark:peer-checked:bg-indigo-500/15 dark:peer-checked:text-indigo-300">{{ $choice }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error($field)
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    @endforeach

                    @foreach ([['name', __('Account name'), true], ['account_number', __('Account number'), false]] as [$field, $text, $required])
                        <div>
                            <label for="{{ $field }}" class="{{ $label }}">{{ $text }}
                                @if ($required)
                                    <span class="text-rose-500">*</span>
                                @endif
                            </label>
                            <input id="{{ $field }}" type="text" wire:model="{{ $field }}"
                                class="pf-input">
                            @error($field)
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div>
                        <label for="opening_balance" class="{{ $label }}">{{ __('Opening balance') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="opening_balance" type="number" step="0.01" inputmode="decimal"
                            wire:model="opening_balance" class="pf-input">
                        @error('opening_balance')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div wire:key="loc-{{ $formClientId }}">
                        <label class="{{ $label }}">{{ __('Location') }}</label>
                        <x-searchable-select wire:model="location_id" :options="$locations" :placeholder="__('Select…')" />
                        @error('location_id')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                        <textarea id="description" rows="2" wire:model="description" class="pf-input"></textarea>
                        @error('description')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <label
                        class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl p-4 ring-1 ring-slate-200 transition hover:bg-slate-50 sm:col-span-2 dark:ring-white/10 dark:hover:bg-white/5">
                        <span>
                            <span
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Account is active') }}</span>
                            <span
                                class="block text-xs text-slate-500">{{ __('Only active accounts can be used for expenses and income.') }}</span>
                        </span>
                        <span class="relative inline-flex shrink-0">
                            <input type="checkbox" wire:model="is_active" class="peer sr-only">
                            <span
                                class="h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/30 dark:bg-slate-600"></span>
                            <span
                                class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                </div>

                <div
                    class="grid grid-cols-2 gap-2 border-t border-slate-100 px-5 py-4 sm:flex sm:justify-end dark:border-white/10">
                    <button type="button" wire:click="closeModal"
                        class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create account') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($deletingId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" wire:key="delete-modal" x-data
            @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div role="alertdialog" aria-modal="true"
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl dark:bg-slate-900 dark:ring-1 dark:ring-white/10">
                <span
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-2xl text-rose-600 dark:bg-rose-500/15"><i
                        class="bi bi-trash3"></i></span>
                <h3 class="mt-4 font-bold text-slate-900 dark:text-white">{{ __('Delete this account?') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('It will be removed from your list.') }}</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" wire:click="closeModal"
                        class="rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete"
                        class="rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
