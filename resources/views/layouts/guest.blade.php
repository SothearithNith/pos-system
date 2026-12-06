<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Login' }} - {{ config('app.name', 'POS') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 to-slate-700 antialiased"
      style="font-family: 'Inter', 'Noto Sans Khmer', sans-serif;">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10">
        <div class="mb-6 text-center">
            <h1 class="text-3xl font-bold text-white">{{ config('app.name', 'POS') }}</h1>
        </div>

        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
            {{ $slot ?? '' }}
            @yield('content')
        </div>

        <p class="mt-6 text-xs text-slate-400">&copy; {{ date('Y') }} {{ config('app.name', 'POS') }}</p>
    </div>

    @livewireScripts
</body>
</html>
