@php
    $km = app()->getLocale() === 'km';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $heading = 'text-sm font-bold text-slate-900 dark:text-white';
    $chip =
        'rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200';
@endphp

<div class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:pt-8" @keydown.escape.window="$wire.closeForm()">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="closeForm"></div>

    <form wire:submit="save" role="dialog" aria-modal="true"
        class="relative flex max-h-[calc(100dvh-4rem)] w-full {{ $this->isPlatform ? 'max-w-5xl' : 'max-w-2xl' }} flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                {{ $editingId ? __('Edit client') : __('New client') }}</h2>
            <button type="button" wire:click="closeForm" aria-label="{{ __('Close') }}" class="p-2 text-slate-400"><i
                    class="bi bi-x-lg"></i></button>
        </div>

        <div class="grid items-start gap-6 overflow-y-auto px-6 py-5 {{ $this->isPlatform ? 'lg:grid-cols-5' : '' }}">
            <div class="space-y-7 {{ $this->isPlatform ? 'lg:col-span-3' : '' }}">
                <section class="space-y-4">
                    <h3 class="{{ $heading }}">{{ __('Company') }}</h3>
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-800">
                            @if ($logo && $logo->isPreviewable())
                                <img src="{{ $logo->temporaryUrl() }}" alt=""
                                    class="h-full w-full object-cover">
                            @elseif ($existingLogo)
                                <img src="{{ $existingLogo }}" alt="" class="h-full w-full object-cover">
                            @else
                                <i class="bi bi-image text-xl text-slate-400"></i>
                            @endif
                        </div>
                        <div>
                            <label class="{{ $chip }} inline-block cursor-pointer">
                                <i class="bi bi-upload"></i> {{ __('Choose image') }}
                                <input type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp"
                                    class="sr-only">
                            </label>
                            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('JPG, PNG or WebP, up to 5 MB.') }}</p>
                            <p wire:loading wire:target="logo" class="text-xs text-indigo-500">{{ __('Uploading…') }}
                            </p>
                            @error('logo')
                                <p class="text-xs text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['name_en' => __('Name (English)') . ' *', 'name_kh' => __('Name (Khmer)'), 'tin_no' => __('TIN number'), 'contact' => __('Contact')] as $field => $text)
                            <div wire:key="field-{{ $field }}">
                                <label for="{{ $field }}"
                                    class="{{ $label }}">{{ $text }}</label>
                                <input id="{{ $field }}" type="text"
                                    @if (in_array($field, ['name_en', 'tin_no'])) wire:model.blur="{{ $field }}" @else wire:model="{{ $field }}" @endif
                                    class="{{ $input }}">
                                @error($field)
                                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
                            <textarea id="address" rows="2" wire:model="address" class="{{ $input }}"></textarea>
                        </div>
                    </div>
                </section>

                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="{{ $heading }}">{{ __('Payment methods') }}</h3>
                        <button type="button" wire:click="addMethod" class="{{ $chip }}"><i
                                class="bi bi-plus-lg"></i> {{ __('Add method') }}</button>
                    </div>
                    @if ($this->sharedMethods)
                        <p
                            class="rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-200">
                            {{ __('Shared methods from Settings are already available to this client. Add your own only for extras.') }}
                        </p>
                    @endif
                    @foreach ($methods as $i => $method)
                        <div wire:key="method-{{ $i }}-{{ $method['id'] ?? 'new' }}"
                            class="flex flex-wrap items-center gap-2 rounded-2xl bg-slate-50 p-2.5 dark:bg-white/5">
                            <button type="button" wire:click="setDefaultMethod({{ $i }})"
                                title="{{ __('Make default') }}"
                                class="p-2 text-lg {{ !empty($method['is_default']) ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600' }}">
                                <i class="bi {{ !empty($method['is_default']) ? 'bi-star-fill' : 'bi-star' }}"></i>
                            </button>
                            <input type="text" wire:model="methods.{{ $i }}.name_en"
                                placeholder="{{ __('e.g. Cash, ABA, Wing') }}" maxlength="255"
                                class="{{ $input }} min-w-0 flex-1 basis-40">
                            <div class="w-36">
                                <x-searchable-select wire:model.live="methods.{{ $i }}.type"
                                    :options="collect(
                                        \App\Livewire\Admin\Setting\PaymentMethod\PayMethodList::TYPES,
                                    )->map(
                                        fn($t) => (object) [
                                            'id' => $t,
                                            'name' => __(ucfirst($t)),
                                            'name_en' => __(ucfirst($t)),
                                        ],
                                    )" :placeholder="__('Type')" />
                            </div>
                            <label
                                class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"
                                title="{{ __('Counts in the cash drawer when a shift is closed.') }}">
                                <input type="checkbox" wire:model="methods.{{ $i }}.is_cash"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 dark:border-slate-600 dark:bg-slate-800">
                                {{ __('Cash') }}
                            </label>
                            @if (isset($method['is_active']) && !$method['is_active'])
                                <span class="text-xs font-bold text-slate-400">{{ __('Inactive') }}</span>
                            @endif
                            <button type="button" wire:click="removeMethod({{ $i }})"
                                aria-label="{{ __('Remove payment method') }}"
                                class="p-2 text-slate-400 hover:text-rose-600"><i class="bi bi-x-lg"></i></button>
                        </div>
                        @error("methods.$i.name_en")
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    @endforeach
                    @error('methods')
                        <p class="text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </section>
            </div>
            <div class="lg:col-span-2 empty:hidden">
                @if ($this->isPlatform)
                    <section
                        class="space-y-4 rounded-2xl bg-slate-50/60 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
                        <h3 class="{{ $heading }}">{{ __('Subscription plan') }}</h3>
                        <div>
                            <span class="{{ $label }}">{{ __('Plan') }}</span>
                            <x-searchable-select wire:model.live="plan_id" :options="$this->planOptions($plan_id)" :placeholder="__('No plan')" />
                        </div>
                        @if ($picked = $this->plans->firstWhere('id', (int) $plan_id))
                            <dl
                                class="grid grid-cols-3 divide-x divide-slate-200 rounded-xl bg-slate-50 py-3 text-center dark:divide-white/10 dark:bg-white/5">
                                @foreach ([__('Branches') => $picked->max_branches, __('Users') => $picked->max_users, __('Products') => $picked->max_products] as $term => $max)
                                    <div>
                                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $term }}</dt>
                                        <dd class="text-base font-bold text-slate-900 dark:text-white">
                                            {{ $max ?? '∞' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        @error('plan_id')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror

                        <div class="grid gap-4">
                            <div>
                                <label class="{{ $label }}">{{ __('Expires on') }}</label>
                                <x-date-picker wire:model="plan_expires_at" />
                                <div class="mt-2 flex gap-2">
                                    <button type="button" wire:click="extendExpiry(1)"
                                        class="{{ $chip }}">{{ __('+1 month') }}</button>
                                    <button type="button" wire:click="extendExpiry(12)"
                                        class="{{ $chip }}">{{ __('+1 year') }}</button>
                                </div>
                            </div>
                            <div>
                                <label for="base_currency"
                                    class="{{ $label }}">{{ __('Base currency') }}</label>
                                <x-searchable-select wire:model="base_currency" :options="collect(['USD', 'KHR'])->map(
                                    fn($c) => (object) ['id' => $c, 'name' => $c, 'name_en' => $c],
                                )" :placeholder="__('Base currency')" />
                            </div>
                        </div>

                        <label
                            class="flex cursor-pointer items-center justify-between rounded-xl px-4 py-3 ring-1 ring-slate-200 dark:ring-white/10">
                            <span
                                class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Client is active') }}</span>
                            <span class="relative inline-flex">
                                <input type="checkbox" role="switch" wire:model="is_active" class="peer sr-only">
                                <span
                                    class="h-7 w-12 rounded-full bg-slate-300 peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-600"></span>
                                <span
                                    class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                            </span>
                        </label>
                    </section>
                @endif

            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10">
            <button type="button" wire:click="closeForm"
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Cancel') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="save,logo"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                {{ $editingId ? __('Save changes') : __('Create client') }}
            </button>
        </div>
    </form>
</div>
