<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('Error') }} · {{ config('app.name') }}</title>

    {{-- same theme logic as layouts/app: light / dark / system --}}
    <script>
        (function() {
            var t = 'system';
            try {
                t = localStorage.getItem('theme') || 'system';
            } catch (e) {}
            var dark = t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        })();
    </script>
    <style>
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

    {{-- only load Vite if the build exists, so a missing manifest can't break the error page --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>

<body class="bg-[#EEF1F6] text-slate-800 antialiased dark:bg-[#0B0F17] dark:text-slate-200"
    style="font-family: 'Plus Jakarta Sans', 'Noto Sans Khmer', sans-serif;">

    <main
        class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 [background-image:radial-gradient(rgba(100,116,139,.18)_1px,transparent_1px)] [background-size:22px_22px]">

        {{-- soft background glow --}}
        <div
            class="pointer-events-none absolute -top-40 left-1/2 h-[28rem] w-[28rem] -translate-x-1/2 rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 opacity-20 blur-3xl">
        </div>
        <div class="pointer-events-none absolute -bottom-44 -right-20 h-96 w-96 rounded-full bg-violet-400/15 blur-3xl">
        </div>

        <div class="relative w-full max-w-xl">
            @yield('content')
        </div>

        <p class="absolute bottom-5 text-xs text-slate-400">{{ config('app.name') }}</p>
    </main>
</body>

</html>
