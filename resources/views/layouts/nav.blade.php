{{-- Top nav. `sidebarOpen` and `collapsed` come from the layout's Alpine scope. --}}
@props(['title' => ''])

<header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 lg:px-6 sticky top-0 z-20">
    <div class="flex items-center gap-3">
        {{-- One always-visible button: opens the drawer on mobile, collapses/expands the sidebar on desktop --}}
        <button type="button"
            @click="window.innerWidth >= 1024 ? (collapsed = !collapsed) : (sidebarOpen = !sidebarOpen)"
            class="p-2 rounded-md text-gray-700 hover:bg-gray-100 focus:outline-none" aria-label="Toggle sidebar"
            title="Toggle sidebar">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <h1 class="text-lg font-semibold">{{ $title }}</h1>
    </div>

    @auth
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="flex items-center gap-3 text-sm">
                <span class="w-9 h-9 rounded-full bg-slate-800 text-white flex items-center justify-center font-medium">
                    {{ strtoupper(mb_substr(auth()->user()->name_en ?? (auth()->user()->username ?? 'U'), 0, 1)) }}
                </span>
                <span class="hidden sm:block text-left leading-tight">
                    <span class="block font-medium">{{ auth()->user()->name_en ?? auth()->user()->username }}</span>
                    <span class="block text-xs text-gray-500">{{ auth()->user()->roles->first()->name ?? '' }}</span>
                </span>
                <i class="bi bi-chevron-down text-xs text-gray-400"></i>
            </button>

            <div x-show="open" @click.outside="open = false" x-transition x-cloak
                class="absolute right-0 mt-2 w-52 bg-white border border-gray-200 rounded-lg shadow-lg py-1 z-50">
                <div class="px-4 py-2 border-b border-gray-100">
                    <p class="text-sm font-medium truncate">{{ auth()->user()->name_en ?? auth()->user()->username }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ auth()->user()->client->name_en ?? 'Platform' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm hover:bg-gray-100">
                        <i class="bi bi-box-arrow-right mr-2"></i>Log out
                    </button>
                </form>
            </div>
        </div>
    @endauth
</header>
