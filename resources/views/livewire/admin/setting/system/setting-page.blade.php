@php
    $tabStyle = fn(
        bool $active,
    ) => 'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition ' .
        ($active
            ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-sm shadow-indigo-500/25'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white');
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null }"
    @setting-toast.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">

    {{-- Toast notification --}}
    <div x-show="toast" x-transition.opacity.duration.200ms style="display: none;"
        class="fixed right-5 top-5 z-50 flex items-center gap-2.5 rounded-xl px-4 py-3 text-sm font-semibold text-white shadow-lg"
        :class="{
            'bg-emerald-600': toast?.type === 'success',
            'bg-rose-600': toast?.type === 'error',
            'bg-amber-600': toast?.type === 'warning',
            'bg-indigo-600': !toast?.type || toast?.type === 'info'
        }">
        <i class="bi bi-check-circle-fill" x-show="toast?.type === 'success'"></i>
        <i class="bi bi-exclamation-triangle-fill" x-show="toast?.type !== 'success'"></i>
        <span x-text="toast?.message"></span>
    </div>

    {{-- Page Title --}}
    <div>
        <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
            {{ __('Settings') }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Manage your document number formats, currency exchange rates, and alert notifications.') }}
        </p>
    </div>

    {{-- Tabbed Card --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3 dark:border-white/10">

            <button type="button" wire:click="setTab('code')" class="{{ $tabStyle($tab === 'code') }}">
                <i class="bi bi-upc-scan text-sm"></i>
                <span>{{ __('Number format') }}</span>
            </button>

            <button type="button" wire:click="setTab('exchange')" class="{{ $tabStyle($tab === 'exchange') }}">
                <i class="bi bi-currency-exchange text-sm"></i>
                <span>{{ __('Exchange rate') }}</span>
            </button>

            <button type="button" wire:click="setTab('alert')" class="{{ $tabStyle($tab === 'alert') }}">
                <i class="bi bi-bell text-sm"></i>
                <span>{{ __('Alert Notification') }}</span>
            </button>

        </div>

        {{-- Tab Content --}}
        <div class="p-4 sm:p-5">

            @if ($tab === 'code')
                <livewire:admin.setting.system.code-numbering-tab wire:key="tab-code" />
            @elseif ($tab === 'exchange')
                <livewire:admin.setting.system.exchange-rate-tab wire:key="tab-exchange" />
            @elseif ($tab === 'alert')
                <livewire:admin.setting.system.alert-page wire:key="tab-alert" />
            @endif

        </div>
    </div>
</div>
