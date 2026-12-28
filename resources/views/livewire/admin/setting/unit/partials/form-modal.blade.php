@php
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $section = 'text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $icon = 'pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400';
    $bad = '!ring-rose-400 dark:!ring-rose-500/70';
@endphp

<div class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:p-4 sm:pt-10" x-data="{ open: false }"
    x-init="$nextTick(() => {
        open = true;
        $nextTick(() => $root.querySelector('[data-focus]')?.focus())
    })" @keydown.escape.window="$wire.closeForm()">
    <div x-show="open" x-transition.opacity.duration.200ms wire:click="closeForm"
        class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

    <form wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="unit-form-title" x-show="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-6 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        class="relative flex max-h-[calc(100dvh-1.5rem)] w-full max-w-xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:max-h-[calc(100dvh-3.5rem)]">
        <div class="flex shrink-0 items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10 sm:px-6">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                    class="bi bi-rulers"></i></span>
            <div class="min-w-0 flex-1">
                <h2 id="unit-form-title" class="truncate text-base font-bold text-slate-900 dark:text-white">
                    {{ $editingId ? __('Edit unit') : __('New unit') }}</h2>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Used to count and sell products.') }}</p>
            </div>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-white/10 dark:hover:text-white"><i
                    class="bi bi-x-lg"></i></button>
        </div>

        <div class="min-h-0 space-y-6 overflow-y-auto px-5 py-5 sm:px-6">
            @if ($isPlatform)
                <div>
                    <label for="client_id" class="{{ $label }}">
                        {{ __('Client') }}
                    </label>

                    <x-searchable-select id="client_id" wire:model.live="client_id" :options="$this->clientOptions" value-key="id"
                        label-key="name_en" :sub-label-key="'name_kh'" :all-label="__('Shared (all clients)')" :placeholder="__('Select client')" />

                    @error('client_id')
                        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                    @enderror
                </div>
            @endif

            <fieldset class="space-y-3">
                <legend class="{{ $section }} mb-3">{{ __('Unit details') }}</legend>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="name_en" data-focus type="text" wire:model="name_en" placeholder="Kilogram"
                            class="{{ $input }} @error('name_en') {{ $bad }} @enderror">
                        @error('name_en')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                        <input id="name_kh" type="text" wire:model="name_kh" placeholder="គីឡូក្រាម"
                            class="{{ $input }} @error('name_kh') {{ $bad }} @enderror">
                        @error('name_kh')
                            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid items-end gap-4 sm:grid-cols-2">
                    <div>
                        <label for="short_name" class="{{ $label }}">{{ __('Short name') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="short_name" type="text" wire:model="short_name" maxlength="20" placeholder="kg"
                            class="{{ $input }} font-mono @error('short_name') {{ $bad }} @enderror">
                    </div>
                    {{-- Live preview of how a quantity will read --}}
                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border border-dashed border-slate-200 px-3.5 py-2.5 text-sm dark:border-white/10">
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Preview') }}</span>
                        <span class="truncate font-mono font-bold text-indigo-600 dark:text-indigo-300"
                            x-text="($wire.allow_decimal ? '1.5 ' : '2 ') + ($wire.short_name || '…')"></span>
                    </div>
                </div>
                @error('short_name')
                    <p class="text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </fieldset>

            <fieldset>
                <legend class="{{ $section }} mb-3">{{ __('Options') }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['allow_decimal' => [__('Allow decimal'), __('Quantities such as 1.5 are accepted.')], 'is_active' => [__('Unit is active'), __('Inactive units are marked in this list.')]] as $field => [$title, $hint])
                        <label wire:key="t-{{ $field }}"
                            class="flex cursor-pointer select-none items-start gap-3 rounded-2xl p-3.5 ring-1 ring-slate-200 transition hover:bg-slate-50 hover:ring-indigo-300 has-[:checked]:bg-indigo-50/60 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500 dark:ring-white/10 dark:hover:bg-white/5 dark:hover:ring-indigo-400/60 dark:has-[:checked]:bg-indigo-500/15 dark:has-[:checked]:ring-indigo-400">
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $title }}</span>
                                <span
                                    class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span>
                            </span>
                            <input type="checkbox" wire:model="{{ $field }}" class="peer sr-only">
                            <span
                                class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:bg-indigo-600 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600 dark:peer-checked:bg-indigo-500"></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div
            class="flex shrink-0 flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 dark:border-white/10 dark:bg-white/[0.02] sm:flex-row sm:justify-end sm:px-6">
            <button type="button" wire:click="closeForm"
                class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-200/70 active:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                {{ $editingId ? __('Save changes') : __('Create unit') }}
            </button>
        </div>
    </form>
</div>
