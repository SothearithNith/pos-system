{{-- Client users only: POS PIN and stock locations --}}
@if ($client_id !== '')
    <section class="{{ $card }}">
        <h3 class="{{ $heading }}">{{ __('POS access') }}</h3>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="default_location_id"
                    class="{{ $label }}">{{ __('Default location') }}</label>
                <select id="default_location_id" wire:model.live="default_location_id"
                    class="{{ $input }}">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($this->locationOptions as $l)
                        <option value="{{ $l->id }}">{{ $l->name_en }}
                            ({{ $l->code }})
                        </option>
                    @endforeach
                </select>
                @error('default_location_id')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </div>
            <div>
                <label for="pos_pin" class="{{ $label }}">
                    {{ __('POS PIN') }} @if ($default_location_id !== '' && !($editingId && $hasPin))
                        <span class="text-rose-500">*</span>
                    @endif
                </label>
                <input id="pos_pin" type="password" inputmode="numeric" maxlength="6"
                    autocomplete="new-password" wire:model="pos_pin"
                    placeholder="{{ $editingId && $hasPin ? __('Leave blank to keep current') : __('4 to 6 digits') }}"
                    class="{{ $input }} ">
                <p class="mt-1 text-xs text-slate-400">
                    {{ __('Required when a default location is set.') }}</p>
                @error('pos_pin')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </div>
        </div>

        @include('livewire.admin.setting.users.partials.form-locations')
    </section>
@endif
