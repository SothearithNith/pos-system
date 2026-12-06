<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('Login') }} - {{ config('app.name', 'POS') }}</title>

    {{-- Applies the saved theme (light / dark / system) before first paint --}}
    <script>
        (function() {
            var d = document.documentElement;

            function apply() {
                var t = 'system';
                try {
                    t = localStorage.getItem('theme') || 'system';
                } catch (e) {}
                var dark = t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
                d.classList.toggle('dark', dark);
                d.style.colorScheme = dark ? 'dark' : 'light';
            }
            window.applyTheme = apply;
            apply();
            if (!window.__themeBound) {
                window.__themeBound = true;
                matchMedia('(prefers-color-scheme: dark)').addEventListener('change', apply);
            }
        })();
    </script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        html[lang="km"] body {
            line-height: 1.75;
        }
    </style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

@php
    $appName = config('app.name', 'POS');
    $locale = app()->getLocale();
    $languages = ['en' => 'English', 'km' => 'ខ្មែរ'];
    $themes = [
        'light' => ['bi-sun', __('Light')],
        'dark' => ['bi-moon-stars', __('Dark')],
        'system' => ['bi-circle-half', __('System')],
    ];

    $ctl =
        'flex items-center justify-center gap-2 h-10 rounded-full bg-white text-slate-600 ring-1 ring-slate-200 transition ' .
        'hover:text-slate-900 hover:ring-slate-300 ' .
        'dark:bg-slate-900 dark:text-slate-300 dark:ring-white/10 dark:hover:text-white dark:hover:ring-white/25 ' .
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $menuBox =
        'absolute right-0 mt-2 origin-top-right rounded-2xl bg-white p-1.5 z-50 ring-1 ring-slate-200 shadow-xl shadow-slate-900/10 ' .
        'dark:bg-slate-900 dark:ring-white/10 dark:shadow-black/40';
    $item =
        'flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-600 transition ' .
        'hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white';
    $itemOn = '!bg-indigo-50 !text-indigo-700 dark:!bg-indigo-500/15 dark:!text-indigo-300';
@endphp

<body class="min-h-screen bg-[#EEF1F6] text-slate-800 antialiased dark:bg-[#0B0F17] dark:text-slate-200"
    style="font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;" x-data="{
        theme: (() => { try { return localStorage.getItem('theme') || 'system' } catch (e) { return 'system' } })(),
        setTheme(t) {
            this.theme = t;
            try { localStorage.setItem('theme', t) } catch (e) {}
            window.applyTheme();
        },
    }">

    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

        {{-- Brand panel (desktop) --}}
        <aside
            class="relative hidden overflow-hidden bg-slate-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-indigo-500/30 blur-3xl">
            </div>
            <div
                class="pointer-events-none absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-violet-500/20 blur-3xl">
            </div>

            <div class="relative flex items-center gap-3">
                <span
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold shadow-lg shadow-indigo-500/30">
                    {{ strtoupper(mb_substr($appName, 0, 1)) }}
                </span>
                <span class="text-lg font-bold tracking-tight">{{ $appName }}</span>
            </div>

            <div class="relative max-w-md">
                <h2 class="text-4xl font-bold leading-tight tracking-tight">
                    {{ __('Run your whole shop from one screen.') }}</h2>
                <p class="mt-4 text-slate-300">
                    {{ __('Sell, track stock and manage purchases without switching tools.') }}</p>

                <ul class="mt-10 space-y-4">
                    @foreach ([['bi-receipt', __('Sales & Cash')], ['bi-box-seam', __('Inventory')], ['bi-cart3', __('Purchasing')]] as [$icon, $text])
                        <li class="flex items-center gap-3 text-sm text-slate-200">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/10">
                                <i class="bi {{ $icon }} text-indigo-300"></i>
                            </span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-xs text-slate-400">&copy; {{ date('Y') }} {{ $appName }}</p>
        </aside>

        {{-- Form side --}}
        <main class="relative flex min-h-screen flex-col items-center justify-center px-4 py-16">

            {{-- Theme + language --}}
            <div class="absolute right-4 top-4 flex items-center gap-2 sm:right-6 sm:top-6">
                <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                        title="{{ __('Theme') }}" aria-label="{{ __('Theme') }}"
                        class="{{ $ctl }} w-10">
                        <i class="bi text-base"
                            :class="theme === 'dark' ? 'bi-moon-stars' : (theme === 'light' ? 'bi-sun' :
                                'bi-circle-half')"></i>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak role="menu"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="{{ $menuBox }} w-44">
                        @foreach ($themes as $key => [$icon, $name])
                            <button type="button" role="menuitemradio"
                                @click="setTheme('{{ $key }}'); open = false"
                                :aria-checked="theme === '{{ $key }}'" class="{{ $item }}"
                                :class="theme === '{{ $key }}' ? '{{ $itemOn }}' : ''">
                                <i class="bi {{ $icon }} text-base"></i>
                                <span class="flex-1">{{ $name }}</span>
                                <i class="bi bi-check2 text-base" x-show="theme === '{{ $key }}'" x-cloak></i>
                            </button>
                        @endforeach
                    </div>
                </div>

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
                                class="{{ $item }} {{ $locale === $code ? $itemOn : '' }}">
                                <span class="flex-1">{{ $name }}</span>
                                @if ($locale === $code)
                                    <i class="bi bi-check2 text-base"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="w-full max-w-md">
                {{-- Brand (mobile only; desktop has the panel) --}}
                <div class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white shadow-lg shadow-indigo-500/30">
                        {{ strtoupper(mb_substr($appName, 0, 1)) }}
                    </span>
                    <span
                        class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $appName }}</span>
                </div>

                <div
                    class="rounded-3xl bg-white p-8 shadow-sm ring-1 ring-slate-200 sm:p-10 dark:bg-slate-900 dark:ring-white/10">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>

                <p class="mt-6 text-center text-xs text-slate-500 lg:hidden dark:text-slate-400">&copy;
                    {{ date('Y') }} {{ $appName }}</p>
            </div>
        </main>
    </div>

    @livewireScripts
</body>

</html>
