@php
    $input =
        'w-full rounded-xl border bg-white py-3 pl-11 pr-4 text-sm text-slate-900 placeholder-slate-400 outline-none transition ' .
        'focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 ' .
        'dark:bg-slate-950/50 dark:text-white dark:placeholder-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/20';
    $ok = 'border-slate-300 dark:border-white/10';
    $bad = 'border-rose-500 dark:border-rose-500';
@endphp

<div>
    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Welcome back') }}</h2>
    <p class="mt-1 mb-8 text-sm text-slate-500 dark:text-slate-400">{{ __('Sign in to your account') }}</p>

    <form wire:submit="login" class="space-y-5">

        {{-- Username --}}
        <div>
            <label for="username"
                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">{{ __('Username') }}</label>
            <div class="relative">
                <i class="bi bi-person pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="username" type="text" wire:model="username" autocomplete="username" autofocus
                    class="{{ $input }} @error('username') {{ $bad }} @else {{ $ok }} @enderror"
                    @error('username') aria-invalid="true" @enderror>
            </div>
            @error('username')
                <p class="mt-1.5 flex items-center gap-1.5 text-sm text-rose-600 dark:text-rose-400">
                    <i class="bi bi-exclamation-circle"></i>{{ $message }}
                </p>
            @enderror
        </div>

        {{-- Password --}}
        <div x-data="{ show: false }">
            <label for="password"
                class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">{{ __('Password') }}</label>
            <div class="relative">
                <i class="bi bi-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password"
                    autocomplete="current-password"
                    class="{{ $input }} pr-12 @error('password') {{ $bad }} @else {{ $ok }} @enderror"
                    @error('password') aria-invalid="true" @enderror>
                <button type="button" @click="show = !show"
                    :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
                    :title="show ? @js(__('Hide password')) : @js(__('Show password'))"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-400 transition
                               hover:text-slate-700 dark:hover:text-slate-200
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 flex items-center gap-1.5 text-sm text-rose-600 dark:text-rose-400">
                    <i class="bi bi-exclamation-circle"></i>{{ $message }}
                </p>
            @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" wire:model="remember"
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-white/20 dark:bg-slate-950/50">
            {{ __('Remember me') }}
        </label>

        <button type="submit" wire:loading.attr="disabled"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white
                       shadow-lg shadow-indigo-600/25 transition hover:bg-indigo-500 disabled:opacity-60
                       focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30">
            <span wire:loading.remove wire:target="login">{{ __('Login') }}</span>
            <span wire:loading wire:target="login" class="flex items-center gap-2">
                <i class="bi bi-arrow-repeat animate-spin"></i>{{ __('Signing in...') }}
            </span>
        </button>
    </form>
</div>
