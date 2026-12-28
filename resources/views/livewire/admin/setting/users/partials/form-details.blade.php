{{-- Details --}}
<section class="{{ $card }}">
    <h3 class="{{ $heading }}">{{ __('Details') }}</h3>
    <div class="grid gap-4 sm:grid-cols-2">
        @if ($isPlatform)
            <div class="sm:col-span-2">
                <label for="client_id"
                    class="{{ $label }}">{{ __('Belongs to') }}</label>
                <x-searchable-select wire:model.live="client_id" :options="$this->clientOptions"
                    :placeholder="__('Master user (platform, no client)')" />
                @if ($editingId)
                    <p class="mt-1 text-xs text-slate-400">
                        {{ __('Moving a user to another client clears their locations and requires a new role.') }}
                    </p>
                @endif
                @error('client_id')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
                @if ($client_id !== '')
                    <div class="mt-2">
                        @include('livewire.admin.setting.users.partials.plan-usage', ['clientId' => $client_id])
                    </div>
                @endif
            </div>
        @endif
        <div>
            <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }}
                <span class="text-rose-500">*</span></label>
            <input id="name_en" type="text" wire:model="name_en"
                class="{{ $input }}" autofocus>
            @error('name_en')
                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
        </div>
        <div>
            <label for="name_kh"
                class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
            <input id="name_kh" type="text" wire:model="name_kh"
                class="{{ $input }}">
            @error('name_kh')
                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
        </div>
        <div>
            <label for="username" class="{{ $label }}">{{ __('Username') }} <span
                    class="text-rose-500">*</span></label>
            <input id="username" type="text" wire:model="username" autocomplete="off"
                autocapitalize="none" class="{{ $input }} font-mono">
            @error('username')
                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
        </div>
        <div x-data="{ show: false }">
            <label for="password" class="{{ $label }}">{{ __('Password') }}
                @unless ($editingId)
                    <span class="text-rose-500">*</span>
                @endunless
            </label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password"
                    autocomplete="new-password"
                    placeholder="{{ $editingId ? __('Leave blank to keep current') : __('At least 8 characters') }}"
                    class="{{ $input }} pr-11">
                <button type="button" @click="show = ! show"
                    :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
            @enderror
        </div>
    </div>
</section>
