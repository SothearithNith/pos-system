@php $owes = (float) $c->total - (float) $c->paid_amount; @endphp

<x-sheet wire:key="modal-pay" width="40rem" icon="bi-cash-coin" :title="__('Pay supplier') . ' ' . $c->purchase_no" :subtitle="$c->supplier?->name_en">
    <form wire:submit="pay" class="flex min-h-0 flex-1 flex-col">
        <div
            class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-5 pb-5 text-sm text-slate-700 dark:text-slate-200">
            <div
                class="flex flex-col items-center rounded-2xl bg-rose-50 px-4 py-4 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                <span>{{ __('Amount due') }}</span>
                <b class="text-3xl tabular-nums">{{ $money($owes, $c->currency) }}</b>
            </div>

            @if ($c->payments->isNotEmpty())
                <div class="space-y-1">
                    <span class="pf-label">{{ __('Earlier payments') }}</span>
                    @foreach ($c->payments as $paid)
                        <div wire:key="paid-{{ $paid->id }}"
                            class="flex items-center justify-between gap-2 rounded-xl bg-slate-100 px-3 py-2 dark:bg-white/10">
                            <span>{{ $paid->paid_at ? \Illuminate\Support\Carbon::parse($paid->paid_at)->format('d M Y') : '' }}</span>
                            <b class="ml-auto tabular-nums">{{ $money($paid->amount, $paid->currency) }}</b>
                            @if ($paid->attachment)
                                <a href="{{ $this->fileUrl($paid->attachment) }}" target="_blank" rel="noopener"
                                    class="font-semibold text-indigo-600"><i class="bi bi-paperclip"></i>
                                    {{ __('View') }}</a>
                            @else
                                <span class="text-slate-400">{{ __('No file') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="flex gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                @foreach (array_unique([$c->currency, 'USD', 'KHR']) as $code)
                    <button type="button" wire:key="cur-{{ $code }}"
                        wire:click="setPayCurrency('{{ $code }}')"
                        aria-pressed="{{ $payment['currency'] === $code ? 'true' : 'false' }}"
                        class="flex-1 rounded-lg py-2 font-semibold {{ $payment['currency'] === $code ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800' : 'text-slate-500' }}">{{ __('Pay in') }}
                        {{ $code }}</button>
                @endforeach
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="pay-amount" class="pf-label">{{ __('Amount') }} ({{ $payment['currency'] }})</label>
                    <button type="button" wire:click="fillFullAmount"
                        class="text-xs font-semibold text-indigo-600">{{ __('Full amount') }}</button>
                </div>
                <input id="pay-amount" type="number" min="0" step="any" inputmode="decimal"
                    wire:model="payment.amount" class="pf-input text-center !text-2xl font-bold">
                @error('payment.amount')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <span class="pf-label">{{ __('Payment method') }} <span class="text-rose-500">*</span></span>
                <x-searchable-select wire:model="payment.payment_method_id" :options="$this->paymentMethods" :placeholder="__('Select method')" />
                @error('payment.payment_method_id')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <span class="pf-label">{{ __('Payment date') }}</span>
                    <x-date-picker wire:model="payment.paid_at" :max="now()->toDateString()" :placeholder="__('Payment date')" />
                    @error('payment.paid_at')
                        <p class="{{ $err }}">{{ $message }}</p>
                    @enderror
                </div>

                <label>
                    <span class="pf-label">{{ __('Reference no.') }}</span>
                    <input type="text" wire:model="payment.reference_no" class="pf-input">
                </label>
            </div>

            <label class="block"><span class="pf-label">{{ __('1 USD = how many KHR') }}</span><input type="number"
                    min="0" step="any" wire:model.blur="payment.khr_rate" class="pf-input"></label>
            @error('payment.khr_rate')
                <p class="{{ $err }}">{{ $message }}</p>
            @enderror

            <div>
                <span class="pf-label">{{ __('Payment receipt') }}</span>
                <label
                    class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-slate-200 p-3 hover:border-indigo-500 dark:border-white/15">
                    <i class="bi bi-paperclip text-lg text-indigo-500"></i>
                    <span
                        class="min-w-0 flex-1 truncate">{{ $paymentFile ? $paymentFile->getClientOriginalName() : __('Attach PDF or photo') }}</span>
                    <span wire:loading wire:target="paymentFile" class="{{ $spinner }} text-indigo-500"></span>
                    <input type="file" wire:model="paymentFile" accept=".pdf,image/jpeg,image/png,image/webp"
                        class="sr-only">
                </label>
                @if ($paymentFile)
                    <button type="button" wire:click="$set('paymentFile', null)"
                        class="mt-1 text-xs font-semibold text-rose-500">{{ __('Remove') }}</button>
                @endif
                @error('paymentFile')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="pf-foot">
            <button type="button" wire:click="closeModal" class="pf-btn-soft">{{ __('Cancel') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="pay,paymentFile" class="pf-btn"><i
                    class="bi bi-check2-circle" wire:loading.remove wire:target="pay"></i><span wire:loading
                    wire:target="pay" class="{{ $spinner }}"></span> {{ __('Add payment') }}</button>
        </div>
    </form>
</x-sheet>
