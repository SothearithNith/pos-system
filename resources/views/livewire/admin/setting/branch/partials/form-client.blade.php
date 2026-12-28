@if ($isPlatform)
    <div>
        <label for="client_id" class="{{ $label }}">{{ __('Client') }} <span
                class="text-rose-500">*</span></label>
        <select id="client_id" wire:model.live="client_id" class="{{ $input }}">
            <option value="">{{ __('Select a client…') }}</option>
            @foreach ($this->clientOptions as $c)
                <option value="{{ $c->id }}">
                    {{ $c->name_en }}{{ $c->name_kh ? ' · ' . $c->name_kh : '' }}</option>
            @endforeach
        </select>
        @error('client_id')
            <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
            @if ($client_id !== '')
                <div class="mt-2">
                    @include('livewire.admin.setting.branch.partials.plan-usage', ['clientId' => $client_id])
                </div>
            @endif
        </div>
@else
    @error('client_id')
        <p class="text-xs text-rose-500">{{ __($message) }}</p>
    @enderror
@endif
