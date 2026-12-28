<div>
    <span class="{{ $label }}">{{ __('Logo') }}</span>
    <div class="flex items-center gap-4">
        <div
            class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-white/10">
            @if ($logo && method_exists($logo, 'temporaryUrl'))
                <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-cover"
                    alt="">
            @elseif ($existingLogo)
                <img src="{{ $existingLogo }}" class="h-full w-full object-cover"
                    alt="">
            @else
                <i class="bi bi-image text-xl text-slate-400"></i>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <label
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-slate-100 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                    <i class="bi bi-upload"></i> {{ __('Choose image') }}
                    <input type="file" wire:model="logo"
                        accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                @if ($editingId && ($existingLogo || $logo))
                    <button type="button" wire:click="clearLogo"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                        <i class="bi bi-trash3"></i> {{ __('Remove') }}
                    </button>
                @endif
            </div>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                {{ $remove_logo && !$logo ? __('The current logo will be removed when you save.') : __('JPG, PNG or WebP, up to 5 MB.') }}
            </p>
            <div wire:loading wire:target="logo" class="mt-1 text-xs text-indigo-500">
                {{ __('Uploading…') }}</div>
            @error('logo')
                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
        </div>
    </div>
</div>
