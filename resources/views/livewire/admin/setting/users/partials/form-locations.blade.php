<div class="mt-5" wire:key="locs-{{ $client_id }}" x-data="{
    q: '',
    all: @js($this->locationOptions->map(fn($l) => (string) $l->id)->values()),
}">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
            {{ __('Locations this user can use') }}
            <span
                class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] tabular-nums text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"
                x-text="($wire.locations || []).length + ' / ' + all.length"></span>
        </span>
        <div class="flex gap-1">
            <button type="button" @click="$wire.locations = [...all]"
                class="rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-white/10">
                <i class="bi bi-check2-all"></i> {{ __('Select all') }}</button>
            <button type="button" @click="$wire.locations = []"
                class="rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-500/10">{{ __('Clear') }}</button>
        </div>
    </div>

    @if ($this->locationOptions->count() > 6)
        <input type="search" x-model="q" @keydown.enter.prevent
            placeholder="{{ __('Search locations…') }}"
            class="{{ $input }} mb-2">
    @endif

    <div class="grid gap-2 sm:grid-cols-2">
        @forelse ($this->locationOptions as $l)
            <label wire:key="loc-opt-{{ $l->id }}"
                x-show="! q || @js(mb_strtolower($l->name_en . ' ' . $l->code . ' ' . $l->branch?->name_en)).includes(q.toLowerCase())"
                class="relative flex cursor-pointer select-none items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-slate-200 transition hover:ring-indigo-300 has-[:checked]:bg-indigo-50/70 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500 dark:bg-slate-800/60 dark:ring-white/10 dark:has-[:checked]:bg-indigo-500/15">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300"><i
                        class="bi bi-geo-alt"></i></span>
                <span class="min-w-0 flex-1">
                    <span
                        class="block truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $l->name_en }}
                        @if ($l->is_default)
                            <i class="bi bi-star-fill text-xs text-amber-500"
                                title="{{ __('Default') }}"></i>
                        @endif
                    </span>
                    <span
                        class="block truncate text-xs text-slate-400">{{ $l->code }}
                        {{ $l->branch ? '· ' . $l->branch->name_en : '' }}</span>
                    @if ((string) $default_location_id === (string) $l->id)
                        <span
                            class="mt-1 inline-block rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">{{ __('Default location') }}</span>
                    @endif
                </span>
                <input type="checkbox" wire:model="locations"
                    value="{{ $l->id }}" class="peer sr-only">
                <span
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border-2 border-slate-300 text-white transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:border-slate-600 [&>i]:opacity-0 peer-checked:[&>i]:opacity-100"><i
                        class="bi bi-check-lg text-sm"></i></span>
            </label>
        @empty
            <p
                class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400 dark:border-white/10 sm:col-span-2">
                {{ __('This client has no active stock locations yet.') }}</p>
        @endforelse
    </div>
    @error('locations')
        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
    @enderror
    @error('locations.*')
        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
    @enderror
</div>
