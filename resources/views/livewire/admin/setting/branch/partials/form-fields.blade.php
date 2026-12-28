<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                class="text-rose-500">*</span></label>
        <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
            autofocus>
        @error('name_en')
            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
        @enderror
    </div>
    <div>
        <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
        <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}">
        @error('name_kh')
            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
        @enderror
    </div>
    <div>
        <label for="abbreviation" class="{{ $label }}">{{ __('Abbreviation') }} <span
                class="text-rose-500">*</span></label>
        <input id="abbreviation" type="text" wire:model="abbreviation" placeholder="HO"
            class="{{ $input }} font-mono">
        <p class="mt-1 text-xs text-slate-400">
            {{ __('Used for the default stock code, e.g. HO-MAIN.') }}</p>
        @error('abbreviation')
            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
        @enderror
    </div>
    <div>
        <label for="phone" class="{{ $label }}">{{ __('Phone') }}</label>
        <input id="phone" type="text" wire:model="phone" class="{{ $input }}">
        @error('phone')
            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
        @enderror
    </div>
</div>

<div>
    <label for="address" class="{{ $label }}">{{ __('Address') }}</label>
    <textarea id="address" rows="2" wire:model="address" class="{{ $input }}"></textarea>
    @error('address')
        <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
    @enderror
</div>
