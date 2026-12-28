{{-- Header --}}
<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap items-center gap-2">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ $isPlatform ? __('Manage Master users and the users of every client.') : __('Manage the users of your company.') }}
        </p>
        @unless ($isPlatform)
            @include('livewire.admin.setting.users.partials.plan-usage', ['clientId' => $this->scopedClientId])
        @endunless
    </div>
    <button type="button" wire:click="create"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5
               text-sm font-semibold text-white shadow-md shadow-indigo-500/30 transition hover:brightness-110
               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
        <i class="bi bi-person-plus"></i> {{ __('New user') }}
    </button>
</div>
