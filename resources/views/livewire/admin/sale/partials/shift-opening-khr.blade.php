<div>
    <label class="{{ $label }}">{{ __('Opening cash (riel)') }} ៛</label>
    <input type="number" step="100" min="0" inputmode="numeric" wire:model="openingCashKhr" placeholder="0" class="{{ $input }} tabular-nums">
    @error('openingCashKhr') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
</div>
