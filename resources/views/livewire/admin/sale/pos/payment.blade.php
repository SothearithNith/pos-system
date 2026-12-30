                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-indigo-950 p-6 text-white shadow-xl sm:p-7">
                    <div
                        class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-indigo-500/25 blur-3xl">
                    </div>
                    <div class="relative flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-300">
                                {{ __('Total to collect') }}</p>
                            <p class="mt-1 text-5xl font-bold tabular-nums tracking-tight">{{ $money($total, $code) }}
                            </p>
                            @if ($quote && $quote['discount'] > 0)
                                <p
                                    class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-xs font-semibold text-emerald-300">
                                    <i class="bi bi-tag-fill"></i> {{ $discountFor($quote) }} · {{ __('saved') }}
                                    {{ $money($quote['discount'], $code) }}
                                </p>
                            @endif
                        </div>
                        <button type="button" wire:click="backToShop"
                            class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                            <i class="bi bi-arrow-left"></i> {{ __('Edit order') }}
                        </button>
                    </div>

                    <div class="relative mt-5">
                        <div class="mb-1.5 flex justify-between text-xs font-medium">
                            <span class="text-slate-300">{{ __('Paid now:') }} <b
                                    class="text-white">{{ $paidPct }}%</b></span>
                            @if ($remaining > 0)
                                <span class="text-amber-300">{{ __('Remaining due:') }}
                                    <b>{{ $money($remaining, $code) }}</b></span>
                            @else
                                <span class="text-emerald-300">{{ __('Fully paid') }}</span>
                            @endif
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                            <div class="h-full rounded-full transition-all duration-300 {{ $remaining > 0 ? 'bg-amber-400' : 'bg-emerald-400' }}"
                                style="width: {{ $paidPct }}%"></div>
                        </div>
                    </div>

                    <div class="relative mt-5 grid grid-cols-2 gap-3 border-t border-white/10 pt-5 sm:grid-cols-3">
                        <div class="rounded-2xl bg-white/5 px-4 py-3">
                            <p class="text-xs text-slate-400">{{ __('Paying now') }}</p>
                            <p class="mt-0.5 text-xl font-bold tabular-nums text-white">{{ $money($paid, $code) }}</p>
                        </div>
                        @if ($change > 0)
                            <div class="rounded-2xl bg-emerald-500/20 px-4 py-3 ring-1 ring-emerald-400/30">
                                <p class="text-xs font-medium text-emerald-300">{{ __('Change to return') }}</p>
                                <p class="mt-0.5 text-xl font-bold tabular-nums text-emerald-300">
                                    {{ $money($change, $code) }}</p>
                            </div>
                        @else
                            <div
                                class="rounded-2xl {{ $remaining > 0 ? 'bg-amber-500/15 ring-1 ring-amber-400/30' : 'bg-white/5' }} px-4 py-3">
                                <p class="text-xs {{ $remaining > 0 ? 'text-amber-300' : 'text-slate-400' }}">
                                    {{ __('Balance Due') }}</p>
                                <p
                                    class="mt-0.5 text-xl font-bold tabular-nums {{ $remaining > 0 ? 'text-amber-300' : 'text-emerald-300' }}">
                                    {{ $money($remaining, $code) }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Payment Mode Selector --}}
                <div class="grid gap-3 sm:grid-cols-3">
                    <button type="button" wire:click="setPayMode('full', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'full' ? 'bg-indigo-50/80 ring-2 ring-indigo-500 dark:bg-indigo-500/15' : 'bg-white ring-slate-200/70 hover:ring-indigo-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'full' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-check2-circle text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Pay Full') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $money($total, $code) }}</p>
                        </div>
                    </button>

                    <button type="button" wire:click="setPayMode('partial', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'partial' ? 'bg-amber-50/80 ring-2 ring-amber-500 dark:bg-amber-500/15' : 'bg-white ring-slate-200/70 hover:ring-amber-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'partial' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-pie-chart-fill text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Partial Pay') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Pay part now, rest due') }}
                            </p>
                        </div>
                    </button>

                    <button type="button" wire:click="setPayMode('due', {{ $total }})"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left ring-1 transition {{ $payMode === 'due' ? 'bg-rose-50/80 ring-2 ring-rose-500 dark:bg-rose-500/15' : 'bg-white ring-slate-200/70 hover:ring-rose-300 dark:bg-slate-900 dark:ring-white/10' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $payMode === 'due' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-white/10' }}">
                            <i class="bi bi-clock-history text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Pay Later (Due)') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('$0.00 now, full due') }}</p>
                        </div>
                    </button>
                </div>

                @if ($payMode !== 'due')
                    <div class="{{ $card }} p-5">
                        @include('livewire.admin.sale.partials.payment-rows')
                    </div>
                @else
                    <div
                        class="{{ $card }} flex items-center gap-3.5 p-5 text-sm text-slate-600 dark:text-slate-300">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ __('Full amount will be recorded as Unpaid (Due)') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Stock will be deducted now. You can collect the :amt balance later from the sale invoice.', ['amt' => $money($total, $code)]) }}
                            </p>
                        </div>
                    </div>
                @endif
