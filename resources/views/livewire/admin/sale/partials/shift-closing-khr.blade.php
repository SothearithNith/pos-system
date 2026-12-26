@php $diff = is_numeric($closingCashKhr) ? (float) $closingCashKhr - $closing['expected_khr'] : null; @endphp
<div>
    <label class="{{ $label }}">{{ __('Counted riel') }} ៛ · {{ __('expected') }} {{ number_format($closing['expected_khr']) }}៛</label>
    <input type="number" step="100" min="0" inputmode="numeric" wire:model.live.debounce.300ms="closingCashKhr" placeholder="0" class="{{ $input }} tabular-nums">
    @error('closingCashKhr') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
    @if ($diff !== null)
        <p class="mt-2 text-xs font-semibold {{ $diff == 0 ? 'text-emerald-600' : ($diff > 0 ? 'text-amber-600' : 'text-rose-600') }}">
            {{ $diff == 0 ? __('Balanced') : ($diff > 0 ? __('Over') . ' +' : __('Short') . ' ') . number_format($diff) . '៛' }}
        </p>
    @endif
</div>
