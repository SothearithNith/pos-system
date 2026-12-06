{{-- Top nav. Alpine scope from the layout: sidebarOpen, theme, setTheme(). --}}
@props(['title' => ''])

@php
    $user = auth()->user();
    $displayName = $user->name_en ?? ($user->username ?? 'User');
    $role = $user->roles->first()->name ?? '';
    $client = $user->client->name_en ?? 'Platform';
    $locale = app()->getLocale();

    $languages = ['en' => 'English', 'km' => 'ខ្មែរ'];
    $themes = [
        'light' => ['bi-sun', __('Light')],
        'dark' => ['bi-moon-stars', __('Dark')],
        'system' => ['bi-circle-half', __('System')],
    ];

    // Shared look for the small header controls
    $ctl =
        'flex items-center justify-center gap-2 h-11 rounded-full bg-white text-slate-600 ring-1 ring-slate-200 transition ' .
        'hover:text-slate-900 hover:ring-slate-300 ' .
        'dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10 dark:hover:text-white dark:hover:ring-white/25 ' .
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $menuBox =
        'absolute right-0 mt-2 origin-top-right rounded-2xl bg-white p-1.5 z-50 ring-1 ring-slate-200 shadow-xl shadow-slate-900/10 ' .
        'dark:bg-slate-900 dark:ring-white/10 dark:shadow-black/40';
    $item =
        'flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-600 transition ' .
        'hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white';
@endphp

<header
    class="h-[4.5rem] sticky top-0 z-20 flex items-center justify-between gap-4 px-4 lg:px-6
               bg-[#EEF1F6]/80 dark:bg-[#0B0F17]/80 backdrop-blur">
    <div class="flex items-center gap-3 min-w-0">
        {{-- Mobile only: opens the drawer. Desktop collapses via the button on the sidebar edge. --}}
        <button type="button" @click="sidebarOpen = !sidebarOpen" aria-label="{{ __('Open menu') }}"
            class="lg:hidden p-2.5 -ml-1 rounded-xl bg-white text-slate-600 ring-1 ring-slate-200 hover:text-slate-900
                       dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10 dark:hover:text-white
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16" />
            </svg>
        </button>

        <div class="min-w-0 leading-tight">
            <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __($title) }}
            </h1>
            <p class="hidden sm:block truncate text-xs text-slate-500 dark:text-slate-400">
                {{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
    </div>

    @auth
        <div class="flex items-center gap-2 sm:gap-3">

            {{-- Client chip --}}
            <span
                class="hidden xl:inline-flex items-center gap-2 h-11 rounded-full bg-white px-4 text-xs font-medium text-slate-600 ring-1 ring-slate-200
                         dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10">
                <i class="bi bi-shop text-indigo-600 dark:text-indigo-400"></i>
                <span class="max-w-40 truncate">{{ __($client) }}</span>
            </span>

            {{-- Theme: light / dark / system --}}
            <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    title="{{ __('Theme') }}" aria-label="{{ __('Theme') }}" class="{{ $ctl }} w-11">
                    <i class="bi text-base"
                        :class="theme === 'dark' ? 'bi-moon-stars' : (theme === 'light' ? 'bi-sun' : 'bi-circle-half')"></i>
                </button>

                <div x-show="open" @click.outside="open = false" x-cloak role="menu"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="{{ $menuBox }} w-44">
                    @foreach ($themes as $key => [$icon, $name])
                        <button type="button" role="menuitemradio" @click="setTheme('{{ $key }}'); open = false"
                            :aria-checked="theme === '{{ $key }}'" class="{{ $item }}"
                            :class="theme === '{{ $key }}' ?
                                '!bg-indigo-50 !text-indigo-700 dark:!bg-indigo-500/15 dark:!text-indigo-300' : ''">
                            <i class="bi {{ $icon }} text-base"></i>
                            <span class="flex-1">{{ $name }}</span>
                            <i class="bi bi-check2 text-base" x-show="theme === '{{ $key }}'" x-cloak></i>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Language: English / Khmer (full page load so the whole UI switches) --}}
            <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    title="{{ __('Language') }}" aria-label="{{ __('Language') }}"
                    class="{{ $ctl }} px-4 text-sm font-semibold">
                    <i class="bi bi-translate text-base"></i>
                    <span>{{ $locale === 'km' ? 'ខ្មែរ' : 'EN' }}</span>
                </button>

                <div x-show="open" @click.outside="open = false" x-cloak role="menu"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="{{ $menuBox }} w-48">
                    @foreach ($languages as $code => $name)
                        <a href="{{ route('locale.switch', $code) }}" role="menuitemradio"
                            aria-checked="{{ $locale === $code ? 'true' : 'false' }}"
                            class="{{ $item }} {{ $locale === $code ? '!bg-indigo-50 !text-indigo-700 dark:!bg-indigo-500/15 dark:!text-indigo-300' : '' }}">
                            <span class="flex-1">{{ $name }}</span>
                            @if ($locale === $code)
                                <i class="bi bi-check2 text-base"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- User menu --}}
            <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    class="flex items-center gap-3 h-11 rounded-full bg-white pl-1 pr-3.5 ring-1 ring-slate-200 transition hover:ring-slate-300
                               dark:bg-slate-900 dark:ring-white/10 dark:hover:ring-white/25
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-sm font-semibold text-white
                                 dark:bg-white dark:text-slate-900">
                        {{ strtoupper(mb_substr($displayName, 0, 1)) }}
                    </span>
                    <span class="hidden sm:block text-left leading-tight">
                        <span class="block text-sm font-semibold text-slate-900 dark:text-white">{{ $displayName }}</span>
                        @if ($role)
                            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $role }}</span>
                        @endif
                    </span>
                    <i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"
                        :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open" @click.outside="open = false" x-cloak role="menu"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="{{ $menuBox }} w-64 p-2">
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 dark:bg-white/5">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-semibold text-white">
                            {{ strtoupper(mb_substr($displayName, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $displayName }}
                            </p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $client }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" role="menuitem"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-600 transition
                                       hover:bg-rose-50 hover:text-rose-600 dark:text-slate-300 dark:hover:bg-rose-500/10 dark:hover:text-rose-400">
                            <i class="bi bi-box-arrow-right text-base"></i>{{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endauth
</header>
