@php
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $sections = [
        __('Plan details') => [
            'name_en' => [__('Name (English)'), 'text', 'Standard', true],
            'name_kh' => [__('Name (Khmer)'), 'text', '', false],
            'slug' => [__('Code'), 'text', 'standard', true],
            'price_monthly' => [__('Price per month (USD)'), 'number', '0.00', true],
        ],
        __('Limits') => [
            'max_branches' => [__('Max branches'), 'number', __('Unlimited'), false],
            'max_users' => [__('Max users'), 'number', __('Unlimited'), false],
            'max_products' => [__('Max products'), 'number', __('Unlimited'), false],
        ],
    ];
@endphp

<div class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:p-4 sm:pt-10"
    @keydown.escape.window="$wire.closeForm()">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70" wire:click="closeForm"></div>

    <form wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="plan-form-title"
        class="relative flex max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:max-h-[calc(100dvh-5rem)]">

        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
            <h2 id="plan-form-title" class="text-base font-bold text-slate-900 dark:text-white">
                {{ $form->plan ? __('Edit plan') : __('New plan') }}
            </h2>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}"
                class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="space-y-6 overflow-y-auto px-6 py-5">
            @foreach ($sections as $title => $fields)
                <fieldset>
                    <legend class="mb-3 text-sm font-bold text-slate-900 dark:text-white">{{ $title }}</legend>
                    <div class="grid gap-4 {{ $loop->first ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }}">
                        @foreach ($fields as $name => [$text, $type, $placeholder, $required])
                            <div wire:key="f-{{ $name }}">
                                <label for="{{ $name }}" class="{{ $label }}">
                                    {{ $text }}
                                    @if ($required)
                                        <span class="text-rose-500">*</span>
                                    @endif
                                </label>
                                <input id="{{ $name }}" type="{{ $type }}"
                                    placeholder="{{ $placeholder }}" class="{{ $input }}"
                                    @if ($type === 'number') min="0" step="{{ $name === 'price_monthly' ? '0.01' : '1' }}" @endif
                                    @if ($name === 'name_en') wire:model.blur="form.name_en" autofocus @else wire:model="form.{{ $name }}" @endif>
                                @error("form.{$name}")
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                    @unless ($loop->first)
                        <p class="mt-2 text-xs text-slate-400">{{ __('Leave a limit empty for unlimited.') }}</p>
                    @endunless
                </fieldset>
            @endforeach

            <label
                class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 px-4 py-3 transition hover:border-indigo-300 dark:border-white/10">
                <span>
                    <span
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Plan is active') }}</span>
                    <span
                        class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ __('Active plans can be assigned to clients.') }}</span>
                </span>
                <span class="relative inline-flex shrink-0">
                    <input type="checkbox" role="switch" wire:model="form.is_active" class="peer sr-only">
                    <span aria-hidden="true"
                        class="h-7 w-12 rounded-full bg-slate-300 transition-colors duration-200 peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-600 dark:peer-checked:bg-emerald-500 dark:peer-focus-visible:ring-offset-slate-900"></span>
                    <span aria-hidden="true"
                        class="pointer-events-none absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200 peer-checked:translate-x-5"></span>
                </span>
            </label>
        </div>

        <div
            class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
            <button type="button" wire:click="closeForm"
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">
                {{ __('Cancel') }}
            </button>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110 disabled:opacity-60">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                {{ $form->plan ? __('Save changes') : __('Create plan') }}
            </button>
        </div>
    </form>
</div>
