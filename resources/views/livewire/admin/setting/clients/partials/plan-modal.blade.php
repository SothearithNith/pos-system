@php
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $chip =
        'rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';
    $picked = $this->plans->firstWhere('id', (int) $plan_id);
@endphp

<div class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:pt-12" @keydown.escape.window="$wire.closePlan()">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-slate-950/70" wire:click="closePlan"></div>

    <form wire:submit="savePlan" role="dialog" aria-modal="true" aria-labelledby="plan-modal-title"
        class="relative w-full max-w-lg rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
            <div class="min-w-0">
                <h2 id="plan-modal-title" class="text-base font-bold text-slate-900 dark:text-white">
                    {{ __('Change plan') }}</h2>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $planClientName }}</p>
            </div>
            <button type="button" wire:click="closePlan" aria-label="{{ __('Close') }}" class="p-2 text-slate-400"><i
                    class="bi bi-x-lg"></i></button>
        </div>

        <div class="space-y-4 px-6 py-5">
            <div>
                <span class="{{ $label }}">{{ __('Plan') }}</span>
                <x-searchable-select wire:model.live="plan_id" :options="$this->planOptions($plan_id)" :placeholder="__('No plan')" />
                @error('plan_id')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            @if ($picked)
                <div class="rounded-2xl bg-indigo-50 p-4 dark:bg-indigo-500/10">
                    <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-300">
                        ${{ number_format($picked->price_monthly, 2) }}
                        <span class="text-xs font-medium">/ {{ __('month') }}</span>
                    </p>
                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">
                        {{ __('Branches') }}: <b>{{ $picked->max_branches ?? '∞' }}</b> ·
                        {{ __('Users') }}: <b>{{ $picked->max_users ?? '∞' }}</b> ·
                        {{ __('Products') }}: <b>{{ $picked->max_products ?? '∞' }}</b>
                    </p>
                </div>
            @endif

            <div>
                <label class="{{ $label }}">{{ __('Expires on') }}</label>
                <x-date-picker wire:model="plan_expires_at" />
                <div class="mt-2 flex gap-2">
                    <button type="button" wire:click="extendExpiry(1)"
                        class="{{ $chip }}">{{ __('+1 month') }}</button>
                    <button type="button" wire:click="extendExpiry(12)"
                        class="{{ $chip }}">{{ __('+1 year') }}</button>
                </div>
                @error('plan_expires_at')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10">
            <button type="button" wire:click="closePlan"
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Cancel') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="savePlan"
                class="rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60">{{ __('Save changes') }}</button>
        </div>
    </form>
</div>
