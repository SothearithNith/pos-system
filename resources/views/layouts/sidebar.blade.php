@php
    $menus = app(\App\Support\MenuBuilder::class)->forUser(auth()->user());
    $useKh = app()->getLocale() === 'km';

    $label = fn(array $m) => $useKh && $m['name_kh'] ? $m['name_kh'] : $m['name_en'];
    $href = fn(?string $r) => $r && \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $active = fn(?string $r) => $r && request()->routeIs($r, $r . '.*');

    // Fixed row height keeps icons centred when the rail is collapsed.
    $row =
        'relative flex items-center gap-3 h-11 px-3 rounded-xl text-[14px] font-medium text-slate-500 ' .
        'transition-colors hover:bg-slate-100 hover:text-slate-900 ' .
        'dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white ' .
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';

    // Current page (top level): ink pill in light mode, white pill in dark mode.
    $on =
        '!bg-slate-900 !text-white shadow-md shadow-slate-900/20 dark:!bg-white dark:!text-slate-900 dark:shadow-none';
    // Current page (inside a group)
    $onChild = '!bg-indigo-50 !text-indigo-700 dark:!bg-indigo-500/15 dark:!text-indigo-300';
@endphp

{{--
    Alpine scope comes from layouts/app.blade.php:
      collapsed, sidebarOpen, fly {id, top}, showFly(id, el, rows), hideFly()
    Collapsing only applies on desktop (lg:). Mobile is always a full drawer.
--}}
<nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4 space-y-1 [scrollbar-width:thin]"
    @click="if ($event.target.closest('a')) { sidebarOpen = false; fly.id = null }">

    @foreach ($menus as $menu)
        @php $flyId = 'm' . $loop->index; @endphp

        @if (count($menu['children']))
            @php $hasActiveChild = collect($menu['children'])->contains(fn($c) => $active($c['route_name'])); @endphp

            <div x-data="{ open: {{ $hasActiveChild ? 'true' : 'false' }} }"
                @mouseenter="showFly('{{ $flyId }}', $refs.btn, {{ count($menu['children']) + 1 }})"
                @mouseleave="hideFly()">

                <button type="button" x-ref="btn"
                    @click="collapsed && innerWidth >= 1024 ? (collapsed = false, open = true) : (open = !open)"
                    :aria-expanded="open"
                    class="{{ $row }} w-full {{ $hasActiveChild ? 'bg-slate-100 !text-slate-900 font-semibold dark:bg-white/5 dark:!text-white' : '' }}"
                    :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
                    <i
                        class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $hasActiveChild ? 'text-indigo-600 dark:text-indigo-400' : '' }}"></i>
                    <span class="flex-1 text-left truncate"
                        :class="collapsed ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                    <i class="bi bi-chevron-down text-[10px] opacity-50 transition-transform duration-200"
                        :class="[open ? 'rotate-180' : '', collapsed ? 'lg:hidden' : '']"></i>
                </button>

                {{-- Expanded: inline submenu --}}
                <div x-show="open" x-transition.opacity.duration.150ms x-cloak :class="collapsed ? 'lg:hidden' : ''">
                    <div class="mt-1 ml-[1.625rem] pl-3 border-l-2 border-slate-100 dark:border-white/10 space-y-0.5">
                        @foreach ($menu['children'] as $child)
                            @php $isActive = $active($child['route_name']); @endphp
                            <a href="{{ $href($child['route_name']) }}" wire:navigate
                                @if ($isActive) aria-current="page" @endif
                                class="{{ $row }} h-10 text-[13.5px] {{ $isActive ? $onChild : '' }}">
                                <i class="{{ $child['icon'] }} w-4 text-center text-sm shrink-0"></i>
                                <span class="truncate">{{ $label($child) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Collapsed: hover flyout (fixed, so the nav's overflow can't clip it) --}}
                <div x-show="collapsed && fly.id === '{{ $flyId }}'" x-cloak
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 -translate-x-1"
                    x-transition:enter-end="opacity-100 translate-x-0" :style="`top:${fly.top}px`"
                    class="hidden lg:block fixed left-[5.25rem] z-50 pl-2">
                    <div
                        class="min-w-56 rounded-2xl bg-white p-2 ring-1 ring-slate-200 shadow-xl shadow-slate-900/10
                                dark:bg-slate-800 dark:ring-white/10 dark:shadow-black/40">
                        <p class="px-3 pt-1.5 pb-2 text-sm font-semibold text-slate-900 dark:text-white">
                            {{ $label($menu) }}</p>
                        <div class="space-y-0.5">
                            @foreach ($menu['children'] as $child)
                                @php $isActive = $active($child['route_name']); @endphp
                                <a href="{{ $href($child['route_name']) }}" wire:navigate
                                    class="{{ $row }} h-10 text-[13.5px] {{ $isActive ? $onChild : '' }}">
                                    <i class="{{ $child['icon'] }} w-4 text-center text-sm shrink-0"></i>
                                    <span class="truncate">{{ $label($child) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            @php $isActive = $active($menu['route_name']); @endphp

            <div @mouseenter="showFly('{{ $flyId }}', $refs.link, 1)" @mouseleave="hideFly()">
                <a href="{{ $href($menu['route_name']) }}" wire:navigate x-ref="link"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $row }} {{ $isActive ? $on : '' }}"
                    :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
                    <i
                        class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $isActive ? 'text-indigo-300 dark:text-indigo-600' : '' }}"></i>
                    <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                </a>

                {{-- Collapsed: label tooltip --}}
                <div x-show="collapsed && fly.id === '{{ $flyId }}'" x-cloak
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 -translate-x-1"
                    x-transition:enter-end="opacity-100 translate-x-0" :style="`top:${fly.top}px`"
                    class="hidden lg:block fixed left-[5.25rem] z-50 pl-2 pointer-events-none">
                    <div
                        class="h-11 flex items-center rounded-xl bg-slate-900 px-4 text-sm font-medium text-white whitespace-nowrap shadow-xl shadow-slate-900/20
                                dark:bg-white dark:text-slate-900 dark:shadow-black/40">
                        {{ $label($menu) }}
                    </div>
                </div>
            </div>
        @endif
    @endforeach
</nav>
