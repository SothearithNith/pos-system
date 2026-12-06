<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'POS') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="bg-gray-100 text-gray-800 antialiased" style="font-family: 'Inter', 'Noto Sans Khmer', sans-serif;">

{{-- Alpine state shared by sidebar + nav:
     sidebarOpen = mobile drawer, collapsed = desktop icon-only mode (remembered in the browser) --}}
<div x-data="{
        sidebarOpen: false,
        collapsed: (() => { try { return localStorage.getItem('sidebar-collapsed') === '1' } catch (e) { return false } })(),
     }"
     x-init="$watch('collapsed', v => { try { localStorage.setItem('sidebar-collapsed', v ? '1' : '0') } catch (e) {} })"
     class="min-h-screen flex">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-cloak></div>

    {{-- Sidebar --}}
    <aside :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-16' : 'lg:w-64']"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 transform transition-all duration-200 lg:translate-x-0 lg:static lg:inset-0 flex flex-col shrink-0">

        <div class="h-16 flex items-center gap-2 px-4 border-b border-slate-800 overflow-hidden"
             :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
            <span class="w-8 h-8 shrink-0 rounded-lg bg-white/10 text-white flex items-center justify-center font-semibold">
                {{ strtoupper(mb_substr(auth()->user()->client->name_en ?? config('app.name', 'P'), 0, 1)) }}
            </span>
            <span class="text-base font-semibold text-white truncate" :class="collapsed ? 'lg:hidden' : ''">
                {{ auth()->user()->client->name_en ?? config('app.name', 'POS') }}
            </span>
        </div>

        <x-sidebar />
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <x-nav :title="$header ?? $title ?? ''" />

        <main class="flex-1 p-4 lg:p-6">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>

@livewireScripts
@stack('scripts')
</body>
</html>
