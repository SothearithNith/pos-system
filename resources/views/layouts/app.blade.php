<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'POS') }}</title>
    <script>
        (function() {
            var d = document.documentElement;
            var LANGS = ['en', 'km'];

            /* ---------- theme ---------- */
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
                // wire:navigate swaps the page: put the theme back every time
                document.addEventListener('livewire:navigated', apply);
            }

            /* ---------- language ----------
               The server decides the text, so the choice is kept in localStorage AND in a cookie
               (the SetLocale middleware reads the cookie). */
            function saveCookie(l) {
                document.cookie = 'locale=' + l + ';path=/;max-age=31536000;SameSite=Lax';
            }
            window.setLang = function(l) {
                if (LANGS.indexOf(l) === -1) return;
                try {
                    localStorage.setItem('lang', l);
                } catch (e) {}
                saveCookie(l);
                location.reload();
            };

            // First visit on this browser, or the cookie was cleared: bring the server in line once.
            try {
                var saved = localStorage.getItem('lang');
                var shown = (d.getAttribute('lang') || 'en').split('-')[0];

                if (saved && LANGS.indexOf(saved) !== -1 && saved !== shown) {
                    saveCookie(saved);
                    // sessionStorage flag = never reload twice in a row (no loop if the middleware is missing)
                    if (!sessionStorage.getItem('lang-sync')) {
                        sessionStorage.setItem('lang-sync', saved);
                        location.reload();
                    }
                } else {
                    sessionStorage.removeItem('lang-sync');
                    if (!saved) localStorage.setItem('lang', shown);
                }
            } catch (e) {}

            /* ---------- sidebar ---------- */
            try {
                if (localStorage.getItem('sidebar-collapsed') === '1') d.dataset.collapsed = '1';
            } catch (e) {}
        })();
    </script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        /* Collapsed rail (set before first paint). The wrapper keeps its narrow width even
           while the sidebar expands on hover, so the page content never shifts. */
        @media (min-width: 1024px) {
            html[data-collapsed="1"] #app-sidebar-wrap {
                width: 6rem;
            }

            html[data-collapsed="1"] #app-sidebar:not(.is-hover) {
                width: 4.5rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            #app-sidebar,
            #app-sidebar-wrap {
                transition: none !important;
            }
        }

        /* Khmer script needs a little more line height to avoid clipped marks */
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
    @stack('styles')
</head>

<body class="bg-[#EEF1F6] text-slate-800 dark:bg-[#0B0F17] dark:text-slate-200 antialiased transition-colors"
    style="font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;">
    <div x-data="{
        sidebarOpen: false,
        collapsed: document.documentElement.dataset.collapsed === '1',
        hover: false,
        get expanded() { return !this.collapsed || this.hover },
        theme: (() => { try { return localStorage.getItem('theme') || 'system' } catch (e) { return 'system' } })(),
        lang: (() => {
            var shown = (document.documentElement.lang || 'en').split('-')[0];
            try { return localStorage.getItem('lang') || shown } catch (e) { return shown }
        })(),
        ready: false,
        setTheme(t) {
            this.theme = t;
            try { localStorage.setItem('theme', t) } catch (e) {}
            window.applyTheme();
        },
        setLang(l) {
            if (l === this.lang) return;
            this.lang = l;
            window.setLang(l);
        },
    }" x-init="requestAnimationFrame(() => ready = true);
    $watch('collapsed', v => {
        hover = false;
        try { localStorage.setItem('sidebar-collapsed', v ? '1' : '0') } catch (e) {}
        if (v) document.documentElement.dataset.collapsed = '1';
        else delete document.documentElement.dataset.collapsed;
    });"
        x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
        @keydown.escape.window="sidebarOpen = false"
        @resize.window="if (innerWidth >= 1024) sidebarOpen = false; else hover = false" class="min-h-screen flex">

        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/40 dark:bg-black/60 backdrop-blur-sm lg:hidden" x-cloak></div>

        {{-- Placeholder column on desktop: reserves the space of the (collapsed or full) sidebar --}}
        <div id="app-sidebar-wrap" :class="ready ? 'lg:transition-[width] lg:duration-200 lg:ease-out' : ''"
            class="shrink-0 lg:w-[19.5rem] lg:sticky lg:top-0 lg:h-screen lg:z-40">

            {{-- Sidebar: drawer on mobile, floating panel on desktop (expands over content on hover) --}}
            <aside id="app-sidebar" @mouseenter="if (innerWidth >= 1024) hover = true" @mouseleave="hover = false"
                :class="[
                    sidebarOpen ? 'max-lg:!translate-x-0' : '',
                    hover ? 'is-hover lg:!shadow-2xl' : '',
                    ready ? 'transition-[width,transform,box-shadow] duration-200 ease-out' : '',
                ]"
                class="fixed inset-y-0 left-0 z-40 w-72 max-w-[85vw] max-lg:-translate-x-full flex flex-col
                      bg-white ring-1 ring-slate-200/70 shadow-xl shadow-slate-900/5 rounded-r-3xl
                      dark:bg-slate-900 dark:ring-white/10 dark:shadow-black/30
                      lg:absolute lg:inset-y-3 lg:left-3 lg:w-72 lg:rounded-3xl lg:shadow-sm">

                {{-- Desktop edge toggle (pin / unpin) --}}
                <button type="button" @click="collapsed = !collapsed"
                    :aria-label="collapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
                    :title="collapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
                    class="hidden lg:flex absolute -right-3 top-[4.75rem] z-10 h-6 w-6 items-center justify-center rounded-full
                           bg-white text-slate-500 ring-1 ring-slate-200 shadow-sm transition
                           hover:bg-slate-900 hover:text-white hover:ring-slate-900
                           dark:bg-slate-800 dark:text-slate-300 dark:ring-white/15 dark:hover:bg-white dark:hover:text-slate-900
                           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <i class="bi bi-chevron-left text-[10px] transition-transform duration-200"
                        :class="collapsed ? 'rotate-180' : ''"></i>
                </button>

                {{-- Brand --}}
                <div class="h-[4.5rem] shrink-0 flex items-center gap-3 px-5 border-b border-slate-100 dark:border-white/10"
                    :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
                    <span
                        class="w-10 h-10 shrink-0 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white
                             flex items-center justify-center text-lg font-bold shadow-md shadow-indigo-500/30">
                        {{ strtoupper(mb_substr(auth()->user()->client->name_en ?? config('app.name', 'P'), 0, 1)) }}
                    </span>
                    <span class="flex-1 min-w-0 leading-tight" :class="!expanded ? 'lg:hidden' : ''">
                        <span
                            class="block truncate text-[15px] font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ auth()->user()->client->name_en ?? config('app.name', 'POS') }}
                        </span>
                        <span
                            class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ __('Point of sale') }}</span>
                    </span>
                    {{-- Mobile close --}}
                    <button type="button" @click="sidebarOpen = false" aria-label="{{ __('Close menu') }}"
                        class="lg:hidden p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700
                               dark:hover:bg-white/10 dark:hover:text-white">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <x-sidebar />
            </aside>
        </div>

        <div class="flex-1 flex flex-col min-w-0">
            <x-nav :title="$header ?? ($title ?? '')" />

            <main class="flex-1 px-4 pb-6 pt-2 lg:px-6">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Messages flashed before a redirect (read by resources/js/alerts.js) --}}
    @php
        $flash = collect(['success', 'error', 'warning', 'info'])
            ->filter(fn($t) => session()->has($t) && is_string(session($t)))
            ->map(fn($t) => ['type' => $t, 'message' => session($t)])
            ->values()
            ->all();

        $flashed = session('toast');
        if (is_array($flashed) && !empty($flashed['message'])) {
            $flash[] = [
                'type' => $flashed['type'] ?? 'success',
                'message' => $flashed['message'],
            ];
        }
    @endphp
    @if ($flash)
        <div id="flash-data" class="hidden" data-flash="{{ json_encode($flash) }}"></div>
    @endif

    @livewireScripts
    @stack('scripts')
</body>

</html>
