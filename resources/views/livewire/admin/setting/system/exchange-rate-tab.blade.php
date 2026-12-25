@php
    $input =
        'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-white/10 dark:bg-slate-950 dark:text-slate-100';
    $label = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
    $card = 'rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-white/10 dark:bg-slate-900';
@endphp

<div class="space-y-5">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Exchange Rate') }}</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Manage daily USD to KHR exchange rates.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if ($this->isMasterAdmin())
                <div class="w-full sm:w-72">
                    <x-searchable-select wire:model.live="selectedClientId" :options="$this->clients" :placeholder="__('Choose a client')" />
                    @error('selectedClientId')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            @if ($this->scopedClientId())
                <button type="button" wire:click="$toggle('collapsed')"
                    aria-expanded="{{ $collapsed ? 'false' : 'true' }}"
                    aria-label="{{ $collapsed ? __('Expand') : __('Collapse') }}"
                    title="{{ $collapsed ? __('Expand') : __('Collapse') }}"
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-white/10 dark:bg-slate-900 dark:text-slate-400 dark:hover:text-indigo-300">
                    <i class="fa-solid {{ $collapsed ? 'fa-chevron-down' : 'fa-chevron-up' }}"></i>
                </button>
            @endif
        </div>
    </div>

    @if (!$this->scopedClientId())
        <div class="rounded-xl border border-dashed border-slate-300 px-5 py-12 text-center dark:border-white/10">
            <i class="fa-solid fa-building text-2xl text-slate-400"></i>
            <h3 class="mt-3 font-semibold text-slate-800 dark:text-slate-200">{{ __('Select a Client') }}</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Choose a client above to manage its exchange rate.') }}
            </p>
        </div>
    @elseif (!$collapsed)
        {{-- Current rate --}}
        <div
            class="rounded-2xl border border-indigo-200 bg-linear-to-br from-indigo-50 to-white p-6 dark:border-indigo-400/20 dark:from-indigo-500/15 dark:to-slate-900">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-medium text-indigo-700 dark:text-indigo-300">{{ __('Current rate') }}</p>
                @if ($this->currentRate)
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Effective since :date', ['date' => $this->currentRate->effective_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                    </p>
                @endif
            </div>

            @if ($this->currentRate)
                <p class="mt-3 flex flex-wrap items-baseline gap-x-3 tabular-nums">
                    <span class="text-lg text-slate-500 dark:text-slate-400">1 {{ $baseCurrency }} =</span>
                    <span class="text-4xl font-bold text-slate-900 dark:text-white">
                        {{ number_format((float) $this->currentRate->usd_to_khr, 2) }}
                    </span>
                    <span
                        class="text-lg font-semibold text-slate-600 dark:text-slate-300">{{ $secondaryCurrency }}</span>
                </p>
            @else
                <p class="mt-3 text-xl font-semibold text-slate-900 dark:text-white">{{ __('No rate set yet') }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Save a rate below to get started.') }}</p>
            @endif
        </div>

        <div class="grid items-start gap-5 xl:grid-cols-5">

            {{-- Form --}}
            <form wire:submit="save" class="{{ $card }} space-y-5 p-5 xl:col-span-2">
                <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Set a rate') }}</h3>

                <div>
                    <label class="{{ $label }}">{{ __('Effective Date') }}</label>
                    <x-date-picker wire:model.live="effectiveDate" :placeholder="__('Select date')" />
                    @error('effectiveDate')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data>
                    <label for="exchangeRate" class="{{ $label }}">{{ __('Exchange Rate') }}</label>
                    <div class="relative">
                        <input id="exchangeRate" type="number" inputmode="decimal" wire:model="exchangeRate"
                            step="0.01" min="0.01"
                            class="{{ $input }} pr-24 text-lg font-semibold tabular-nums">
                        <span
                            class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">
                            KHR / USD
                        </span>
                    </div>
                    @error('exchangeRate')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    <div class="mt-2 grid grid-cols-5 gap-1.5" role="group"
                        aria-label="{{ __('Quick Rate Selection') }}">
                        @foreach ([4000, 4050, 4100, 4150, 4200] as $preset)
                            <button type="button" x-on:click="$wire.exchangeRate = {{ $preset }}"
                                x-bind:class="Number($wire.exchangeRate) === {{ $preset }} ?
                                    'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' :
                                    'border-slate-200 text-slate-600 hover:border-indigo-300 dark:border-white/10 dark:text-slate-300'"
                                class="rounded-lg border py-1.5 text-xs font-medium tabular-nums focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                {{ number_format($preset) }}
                            </button>
                        @endforeach
                    </div>

                    <p class="mt-3 flex justify-between text-sm text-slate-500 dark:text-slate-400">
                        <span>100 USD</span>
                        <span class="font-semibold tabular-nums text-slate-900 dark:text-white"
                            x-text="(Number($wire.exchangeRate || 0) * 100).toLocaleString('en-US') + ' KHR'"></span>
                    </p>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30 disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">{{ __('Save Exchange Rate') }}</span>
                    <span wire:loading wire:target="save">
                        <i class="fa-solid fa-spinner fa-spin"></i> {{ __('Saving...') }}
                    </span>
                </button>
            </form>

            {{-- History --}}
            <div class="{{ $card }} overflow-hidden xl:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-white/10">
                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Exchange Rate History') }}</h3>
                    <span class="text-xs text-slate-500">
                        {{ __(':count records', ['count' => $this->rateHistory->count()]) }}
                    </span>
                </div>

                <div class="max-h-112 overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="sticky top-0 bg-slate-50 text-xs text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-2.5 font-medium">{{ __('Effective Date') }}</th>
                                <th class="px-5 py-2.5 text-right font-medium">{{ __('Rate (KHR)') }}</th>
                                <th class="px-5 py-2.5 text-right font-medium">{{ __('Change') }}</th>
                                <th class="px-5 py-2.5 font-medium">{{ __('Created By') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse ($this->rateHistory as $history)
                                @php
                                    $older = $this->rateHistory->get($loop->index + 1);
                                    $change = $older ? (float) $history->usd_to_khr - (float) $older->usd_to_khr : 0;
                                @endphp
                                <tr wire:key="rate-{{ $history->id }}"
                                    class="hover:bg-slate-50 dark:hover:bg-white/5">
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700 dark:text-slate-200">
                                        {{ $history->effective_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                        @if ($history->effective_date->isToday())
                                            <span
                                                class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                {{ __('Today') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td
                                        class="px-5 py-3 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ number_format((float) $history->usd_to_khr, 2) }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-5 py-3 text-right tabular-nums {{ $change > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($change < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-400') }}">
                                        {{ $change > 0 ? '+' : '' }}{{ $change == 0 ? '—' : number_format($change, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">
                                        {{ $history->creator?->name_en ?? __('System') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                        {{ __('No exchange rate history found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
