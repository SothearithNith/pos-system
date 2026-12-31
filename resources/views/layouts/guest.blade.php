<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('Login') }} - {{ config('app.name', 'POS') }}</title>

    <link rel="icon" href="{{ asset('assets/img/logo.jpg') }}">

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
                // wire:navigate swaps <html> attributes, so apply again
                document.addEventListener('livewire:navigated', apply);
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
        'flex h-10 items-center justify-center gap-2 rounded-lg text-slate-500 transition hover:bg-white hover:text-slate-900 ' .
        'dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $menuBox =
        'absolute right-0 z-50 mt-2 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10';
    $item =
        'flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-white/5';
    $itemOn = 'font-semibold text-indigo-700 dark:text-indigo-300';
@endphp

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200"
    style="font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;" x-data="{
        theme: (() => { try { return localStorage.getItem('theme') || 'system' } catch (e) { return 'system' } })(),
        setTheme(t) {
            this.theme = t;
            try { localStorage.setItem('theme', t) } catch (e) {}
            window.applyTheme();
        },
    }">

    <main class="relative isolate flex min-h-screen items-center justify-center overflow-hidden px-4 py-20">
        <div aria-hidden="true"
            class="pointer-events-none absolute left-1/2 top-0 -z-10 h-96 w-[48rem] -translate-x-1/2 rounded-full bg-indigo-400/20 blur-3xl dark:bg-indigo-600/20">
        </div>

        <div
            class="grid w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl shadow-indigo-950/10 ring-1 ring-slate-200/70 lg:min-h-[40rem] lg:max-w-5xl lg:grid-cols-2 dark:bg-slate-900 dark:shadow-black/40 dark:ring-white/10">

            {{-- Brand panel (desktop) --}}
            <aside
                class="hidden flex-col justify-between gap-10 bg-gradient-to-br from-indigo-50 via-white to-violet-100 p-12 text-slate-900 lg:flex dark:from-slate-950 dark:via-indigo-950 dark:to-indigo-900 dark:text-white">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/img/logo.jpg') }}" alt=""
                        class="h-14 w-14 rounded-2xl bg-white object-contain p-1 shadow-md ring-1 ring-slate-200 dark:ring-white/20">
                    <span class="text-lg font-bold">{{ $appName }}</span>
                </div>

                {{-- Receipt slip --}}
                <div
                    class="mx-auto w-full max-w-xs -rotate-2 rounded-t-xl bg-white px-6 pt-6 text-slate-700 shadow-2xl shadow-indigo-950/15 ring-1 ring-slate-200 dark:shadow-black/40 dark:ring-0">
                    <p class="text-center font-bold text-slate-900">{{ $appName }}</p>
                    <ul class="my-4 space-y-3 border-y border-dashed border-slate-300 py-4 text-sm">
                        @foreach ([['bi-receipt', __('Sales & Cash')], ['bi-box-seam', __('Inventory')], ['bi-cart3', __('Purchasing')]] as [$icon, $text])
                            <li class="flex items-center gap-3">
                                <i class="bi {{ $icon }} text-indigo-600"></i>
                                <span class="flex-1">{{ $text }}</span>
                                <i class="bi bi-check-circle-fill text-emerald-500"></i>
                            </li>
                        @endforeach
                    </ul>
                    <div class="h-10"
                        style="background: repeating-linear-gradient(90deg, #0f172a 0 2px, transparent 2px 5px, #0f172a 5px 9px, transparent 9px 11px)">
                    </div>
                    <div class="h-5"></div>
                </div>

                <div>
                    <h2 class="text-3xl font-bold leading-snug">{{ __('Run your whole shop from one screen.') }}</h2>
                    <p class="mt-3 text-sm text-slate-600 dark:text-indigo-200">
                        {{ __('Sell, track stock and manage purchases without switching tools.') }}</p>
                </div>
            </aside>

            {{-- Form side --}}
            <div class="flex flex-col justify-center p-8 sm:p-12">
                <img src="{{ asset('assets/img/logo.jpg') }}" alt="{{ $appName }}"
                    class="mx-auto mb-6 h-20 w-20 rounded-2xl bg-white object-contain p-1.5 shadow-md ring-1 ring-slate-200 lg:hidden dark:ring-white/20">

                {{ $slot ?? '' }}
                @yield('content')

                <p class="mt-8 text-center text-xs text-slate-500 dark:text-slate-400">&copy; {{ date('Y') }}
                    {{ $appName }}</p>
            </div>
        </div>

        {{-- Theme + language --}}
        <div class="absolute right-4 top-4 flex items-center gap-1">
            <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    title="{{ __('Theme') }}" aria-label="{{ __('Theme') }}" class="{{ $ctl }} w-10">
                    <i class="bi"
                        :class="theme === 'dark' ? 'bi-moon-stars' : (theme === 'light' ? 'bi-sun' : 'bi-circle-half')"></i>
                </button>

                <div x-show="open" @click.outside="open = false" x-cloak x-transition role="menu"
                    class="{{ $menuBox }} w-44">
                    @foreach ($themes as $key => [$icon, $name])
                        <button type="button" role="menuitemradio"
                            @click="setTheme('{{ $key }}'); open = false"
                            :aria-checked="theme === '{{ $key }}'" class="{{ $item }}"
                            :class="theme === '{{ $key }}' && '{{ $itemOn }}'">
                            <i class="bi {{ $icon }}"></i>
                            <span class="flex-1">{{ $name }}</span>
                            <i class="bi bi-check2" x-show="theme === '{{ $key }}'" x-cloak></i>
                        </button>
                    @endforeach
                </div>
            </div>

            <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    title="{{ __('Language') }}" aria-label="{{ __('Language') }}"
                    class="{{ $ctl }} px-3 text-sm font-semibold">
                    <i class="bi bi-translate"></i>
                    <span>{{ $locale === 'km' ? 'ខ្មែរ' : 'EN' }}</span>
                </button>

                <div x-show="open" @click.outside="open = false" x-cloak x-transition role="menu"
                    class="{{ $menuBox }} w-44">
                    @foreach ($languages as $code => $name)
                        <a href="{{ route('locale.switch', $code) }}" role="menuitemradio"
                            aria-checked="{{ $locale === $code ? 'true' : 'false' }}"
                            class="{{ $item }} {{ $locale === $code ? $itemOn : '' }}">
                            <span class="flex-1">{{ $name }}</span>
                            @if ($locale === $code)
                                <i class="bi bi-check2"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

    </main>

    @livewireScripts
</body>

</html>
