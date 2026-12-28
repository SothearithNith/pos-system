<div wire:key="roles-{{ $client_id }}" x-data="{ q: '' }">
    <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Role') }} <span
            class="text-rose-500">*</span></h3>
    <p class="mb-3 text-xs text-slate-400">
        {{ $client_id === '' ? __('Master users can only have platform roles.') : __('Default roles plus this client’s own roles.') }}
    </p>

    @if ($this->roleOptions->count() > 6)
        <input type="search" x-model="q" @keydown.enter.prevent
            placeholder="{{ __('Search roles…') }}" class="{{ $input }} mb-2">
    @endif

    <div class="space-y-2" role="radiogroup" aria-label="{{ __('Role') }}">
        @forelse ($this->roleOptions as $r)
            <label wire:key="role-{{ $r->id }}"
                x-show="! q || @js(mb_strtolower($r->name . ' ' . $r->name_kh)).includes(q.toLowerCase())"
                class="relative flex cursor-pointer select-none items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-slate-200 transition hover:ring-indigo-300 has-[:checked]:bg-indigo-50 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500 dark:bg-slate-800/60 dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/15">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300"><i
                        class="bi bi-person-badge"></i></span>
                <span class="min-w-0 flex-1">
                    <span
                        class="block truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $r->name }}</span>
                    @if ($r->name_kh)
                        <span
                            class="block truncate text-xs text-slate-400">{{ $r->name_kh }}</span>
                    @endif
                </span>
                <input type="radio" wire:model="role_id" value="{{ $r->id }}"
                    class="peer sr-only">
                <span
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 border-slate-300 text-white transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:border-slate-600 [&>i]:opacity-0 peer-checked:[&>i]:opacity-100"><i
                        class="bi bi-check-lg text-sm"></i></span>
            </label>
        @empty
            <p class="text-xs text-slate-400">{{ __('No roles available.') }}</p>
        @endforelse
    </div>
    @error('role_id')
        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
    @enderror
</div>
