<div>
    <h2 class="text-xl font-semibold text-gray-800 mb-1">Welcome back</h2>
    <p class="text-sm text-gray-500 mb-6">Sign in to your account</p>

    <form wire:submit="login" class="space-y-5">
        <div>
            <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
            <input id="username" type="text" wire:model="username" autocomplete="username" autofocus
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-slate-700 focus:ring-2 focus:ring-slate-200 outline-none @error('username') border-red-500 @enderror">
            @error('username')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password"
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-16 focus:border-slate-700 focus:ring-2 focus:ring-slate-200 outline-none @error('password') border-red-500 @enderror">
                <button type="button" @click="show = !show"
                    class="absolute inset-y-0 right-0 px-3 text-xs text-gray-500 hover:text-gray-700"
                    x-text="show ? 'Hide' : 'Show'"></button>
            </div>
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" wire:model="remember" class="rounded border-gray-300">
            Remember me
        </label>

        <button type="submit" wire:loading.attr="disabled"
            class="w-full rounded-lg bg-slate-900 text-white py-2.5 font-medium hover:bg-slate-800 disabled:opacity-60 transition">
            <span wire:loading.remove>Login</span>
            <span wire:loading>Signing in...</span>
        </button>
    </form>
</div>
