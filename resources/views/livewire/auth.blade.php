@php
    $input =
        'block h-12 w-full rounded-xl border bg-slate-50 pl-11 pr-4 text-base text-slate-900 outline-none transition ' .
        'focus:border-indigo-600 focus:bg-white focus:ring-4 focus:ring-indigo-600/15 ' .
        'dark:bg-slate-950/60 dark:text-white dark:focus:bg-slate-950 dark:focus:border-indigo-400';
    $ok = 'border-slate-300 dark:border-white/15';
    $bad = 'border-rose-500';
@endphp

<div>
    <h1 class="text-3xl font-bold text-slate-900 dark:text-white">{{ __('Welcome back') }}</h1>
    <p class="mb-8 mt-2 text-sm text-slate-500 dark:text-slate-400">{{ __('Sign in to your account') }}</p>

    <form wire:submit="login" class="space-y-5">
        <div>
            <label for="username" class="mb-1.5 block text-sm font-medium">{{ __('Username') }}</label>
            <div class="relative">
                <i class="bi bi-person pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="username" type="text" wire:model="username" autocomplete="username" autofocus
                    autocapitalize="none" spellcheck="false"
                    class="{{ $input }} @error('username') {{ $bad }} @else {{ $ok }} @enderror"
                    @error('username') aria-invalid="true" @enderror>
            </div>
            @error('username')
                <p class="mt-1.5 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <div x-data="{ show: false, caps: false }">
            <label for="password" class="mb-1.5 block text-sm font-medium">{{ __('Password') }}</label>
            <div class="relative">
                <i class="bi bi-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="password" type="password" :type="show ? 'text' : 'password'" wire:model="password"
                    autocomplete="current-password" @keyup="caps = $event.getModifierState?.('CapsLock')"
                    @blur="caps = false"
                    class="{{ $input }} pr-12 @error('password') {{ $bad }} @else {{ $ok }} @enderror"
                    @error('password') aria-invalid="true" @enderror>
                <button type="button" @click="show = !show"
                    :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-400 hover:text-slate-700 focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-slate-200">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <p x-show="caps" x-cloak class="mt-1.5 text-sm text-amber-600 dark:text-amber-400">
                {{ __('Caps Lock is on') }}
            </p>
            @error('password')
                <p class="mt-1.5 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <label
            class="group flex w-fit cursor-pointer select-none items-center gap-3 text-sm text-slate-600 dark:text-slate-400">
            <span class="relative flex h-5 w-5">
                <input type="checkbox" wire:model="remember"
                    class="peer h-5 w-5 cursor-pointer appearance-none rounded-md border border-slate-300 bg-white transition checked:border-indigo-600 checked:bg-indigo-600 group-hover:border-indigo-500 focus-visible:ring-4 focus-visible:ring-indigo-500/30 dark:border-white/20 dark:bg-slate-950">
                <svg class="pointer-events-none absolute inset-0 m-auto h-3.5 w-3.5 scale-50 text-white opacity-0 transition peer-checked:scale-100 peer-checked:opacity-100"
                    viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 8.5l3.2 3L13 4.5" />
                </svg>
            </span>
            {{ __('Remember me') }}
        </label>

        <button type="submit" wire:loading.attr="disabled" wire:target="login"
            class="flex h-12 w-full items-center justify-center rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 shadow-lg shadow-indigo-600/30 hover:shadow-xl hover:brightness-110 active:scale-[0.99] text-sm font-semibold text-white transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30 disabled:opacity-60">
            <span wire:loading.remove wire:target="login">{{ __('Login') }}</span>
            <span wire:loading wire:target="login">
                <i class="bi bi-arrow-repeat mr-1 inline-block animate-spin"></i>{{ __('Signing in...') }}
            </span>
        </button>
    </form>
</div>
