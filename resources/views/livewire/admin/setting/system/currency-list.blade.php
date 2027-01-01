@php
    $card = 'rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-white/10 dark:bg-slate-900';
    $field =
        'w-full rounded-xl border border-slate-300 bg-white text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-white/10 dark:bg-slate-950 dark:text-slate-100';
    $label = 'mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300';
    $muted = 'text-slate-500 dark:text-slate-400';
    $error = 'mt-1 text-xs text-red-600 dark:text-red-400';

    $current = $this->currentRate;
    $previous = $current ? $this->rateHistory->first(fn($r) => $r->effective_date->lt($current->effective_date)) : null;
    $diff = $previous ? round((float) $current->usd_to_khr - (float) $previous->usd_to_khr, 2) : 0;
    $canEdit = auth()->user()->can('currencies.update');
@endphp

<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm {{ $muted }}">{{ __('Manage daily USD to KHR exchange rates.') }}</p>

        <div class="flex items-center gap-2">
            @if ($this->isMasterAdmin())
                <div class="w-full sm:w-72">
                    <x-searchable-select wire:model.live="selectedClientId" :options="$this->clients" :placeholder="__('Choose a client')" />
                </div>
            @endif
           
        </div>
    </div>

    @if (!$this->scopedClientId())
        <div class="{{ $card }} border-dashed px-5 py-16 text-center">
            <i class="fa-solid fa-building text-3xl text-indigo-300 dark:text-indigo-500"></i>
            <h3 class="mt-3 font-semibold text-slate-800 dark:text-slate-200">{{ __('Select a Client') }}</h3>
            <p class="mt-1 text-sm {{ $muted }}">{{ __('Choose a client above to manage its exchange rate.') }}
            </p>
        </div>
    @elseif (!$collapsed)
        <section
            class="{{ $card }} grid divide-y divide-slate-200 lg:grid-cols-2 lg:divide-x lg:divide-y-0 dark:divide-white/10">
            <div class="p-5 sm:p-6">
                <p class="text-sm font-medium {{ $muted }}">{{ __('Current rate') }}</p>
                @if ($current)
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <p class="text-4xl font-bold tabular-nums text-indigo-600 sm:text-5xl dark:text-indigo-300">
                            ៛{{ number_format((float) $current->usd_to_khr, 2) }}
                        </p>
                        @if ($diff != 0)
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $diff > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' }}">
                                <i class="fa-solid {{ $diff > 0 ? 'fa-caret-up' : 'fa-caret-down' }}"></i>
                                {{ number_format(abs($diff), 2) }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm {{ $muted }}">
                        {{ __('per 1 USD') }}.
                        {{ __('Effective since :date', ['date' => $current->effective_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                    </p>
                @else
                    <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-white">{{ __('No rate set yet') }}
                    </p>
                @endif
            </div>

            <div class="p-5 sm:p-6">
                <p class="text-sm font-medium {{ $muted }}">{{ __('Converter') }}</p>
                @if ($current)
                    <div wire:key="convert-{{ $current->client_id }}-{{ $current->usd_to_khr }}"
                        x-data="{ rate: {{ (float) $current->usd_to_khr }}, usd: 100, khr: {{ round((float) $current->usd_to_khr * 100) }} }" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <label class="relative flex-1">
                            <span class="sr-only">{{ __('USD') }}</span>
                            <x-number-input x-model="usd"
                                x-on:number-input="khr = String(Math.round($event.detail * rate))"
                                class="{{ $field }} py-3 pl-3.5 pr-14 text-lg font-semibold tabular-nums" />
                            <span
                                class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs {{ $muted }}">{{ __('USD') }}</span>
                        </label>
                        <i class="fa-solid fa-right-left self-center text-indigo-500 max-sm:rotate-90"></i>
                        <label class="relative flex-1">
                            <span class="sr-only">{{ __('KHR') }}</span>
                            <x-number-input x-model="khr"
                                x-on:number-input="usd = String(Math.round($event.detail / rate * 100) / 100)"
                                class="{{ $field }} py-3 pl-3.5 pr-14 text-lg font-semibold tabular-nums" />
                            <span
                                class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs {{ $muted }}">{{ __('KHR') }}</span>
                        </label>
                    </div>
                @else
                    <p class="mt-3 text-sm {{ $muted }}">{{ __('Save a rate below to get started.') }}</p>
                @endif
            </div>
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-12">
            {{-- Form --}}
            @if ($canEdit)
                <form wire:submit="save" class="{{ $card }} space-y-5 p-5 xl:sticky xl:top-5 xl:col-span-4">
                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Set a rate') }}</h3>

                    <div>
                        <label class="{{ $label }}">{{ __('Effective Date') }}</label>
                        <x-date-picker wire:model.live="effectiveDate" :placeholder="__('Select date')" />
                        @error('effectiveDate')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="exchangeRate" class="{{ $label }}">{{ __('Exchange Rate') }}</label>
                        <x-number-input id="exchangeRate" wire:model="exchangeRate"
                            class="{{ $field }} px-3.5 py-3 text-2xl font-bold tabular-nums" />
                        @error('exchangeRate')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror

                        <div class="mt-2 grid grid-cols-5 gap-1.5" role="group"
                            aria-label="{{ __('Quick Rate Selection') }}">
                            @foreach ([4000, 4050, 4100, 4150, 4200] as $preset)
                                <button type="button" x-on:click="$wire.exchangeRate = {{ $preset }}"
                                    x-bind:class="Number($wire.exchangeRate) === {{ $preset }} ?
                                        'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200' :
                                        'border-slate-200 text-slate-600 hover:border-indigo-300 dark:border-white/10 dark:text-slate-300'"
                                    class="rounded-lg border py-2 text-xs font-semibold tabular-nums focus-visible:ring-2 focus-visible:ring-indigo-500">
                                    {{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="w-full rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:ring-4 focus-visible:ring-indigo-500/30 disabled:opacity-60">
                        <span wire:loading.remove wire:target="save">{{ __('Save Exchange Rate') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
                    </button>
                </form>
            @endif

            {{-- History --}}
            <div class="{{ $card }} overflow-hidden {{ $canEdit ? 'xl:col-span-8' : 'xl:col-span-12' }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-white/10">
                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ __('Exchange Rate History') }}</h3>
                    <span
                        class="text-xs {{ $muted }}">{{ __(':count records', ['count' => $this->rateHistory->take(30)->count()]) }}</span>
                </div>

                <div class="max-h-112 overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-slate-50 text-xs dark:bg-slate-800 {{ $muted }}">
                            <tr>
                                <th class="px-5 py-2.5 font-medium">{{ __('Effective Date') }}</th>
                                <th class="px-5 py-2.5 text-right font-medium">{{ __('Rate (KHR)') }}</th>
                                <th class="px-5 py-2.5 text-right font-medium">{{ __('Change') }}</th>
                                <th class="px-5 py-2.5 font-medium">{{ __('Created By') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse ($this->rateHistory->take(30) as $history)
                                @php
                                    $older = $this->rateHistory->get($loop->index + 1);
                                    $change = $older
                                        ? round((float) $history->usd_to_khr - (float) $older->usd_to_khr, 2)
                                        : 0;
                                @endphp
                                <tr wire:key="rate-{{ $history->id }}"
                                    class="hover:bg-indigo-50/60 dark:hover:bg-white/5">
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700 dark:text-slate-200">
                                        {{ $history->effective_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                        @if ($history->effective_date->isToday())
                                            <span
                                                class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('Today') }}</span>
                                        @endif
                                    </td>
                                    <td
                                        class="px-5 py-3 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                        {{ number_format((float) $history->usd_to_khr, 2) }}</td>
                                    <td
                                        class="whitespace-nowrap px-5 py-3 text-right tabular-nums {{ $change > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($change < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-400') }}">
                                        {{ $change > 0 ? '+' : '' }}{{ $change == 0 ? '—' : number_format($change, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 {{ $muted }}">
                                        {{ $history->creator?->name_en ?? __('System') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-12 text-center {{ $muted }}">
                                        {{ __('No exchange rate history found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
