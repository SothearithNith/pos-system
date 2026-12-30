{{-- Mobile Bottom Bar --}}
@if ($items)
    <div
        class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur dark:border-white/10 dark:bg-slate-900/95 lg:hidden">
        <div class="flex items-center gap-3">
            <a href="#cart" class="min-w-0 shrink-0">
                <span class="block text-[11px] text-slate-500">{{ $count }} {{ __('items') }}</span>
                <span
                    class="block text-lg font-bold tabular-nums text-slate-900 dark:text-white">{{ $money($total, $code) }}</span>
            </a>
            @if ($step === 'shop' && !$saleId)
                <button type="button" wire:click="saveQuotation" @disabled(!$canSubmit)
                    aria-label="{{ __('Save as quotation') }}" class="{{ $soft }} !px-3.5"><i
                        class="bi bi-file-earmark-text"></i><span wire:loading wire:target="saveQuotation"
                        class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                </button>
            @endif
            @if ($step === 'pay')
                <button type="button" wire:click="complete" @disabled(!$canSubmit)
                    class="{{ $primary }} flex-1">
                    {{ $payMode === 'due' ? __('Complete as Due') : ($remaining > 0 ? __('Pay Partial') : __('Complete sale')) }}
                    <span wire:loading wire:target="complete"
                        class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                </button>
            @else
                <button type="button" wire:click="hold" @disabled(!$canSubmit)
                    class="{{ $soft }} !px-3.5"><i class="bi bi-pause-circle"></i><span wire:loading
                        wire:target="hold"
                        class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                </button>
                <button type="button" wire:click="goToPayment" @disabled(!$canSubmit)
                    class="{{ $primary }} flex-1">{{ __('Charge') }} <i class="bi bi-arrow-right"></i><span
                        wire:loading wire:target="goToPayment"
                        class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                </button>
            @endif
        </div>
    </div>
@endif
