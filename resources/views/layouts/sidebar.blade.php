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

    // ONE active style for every level: soft pill + indigo icon.
    $on = '!bg-slate-100 !text-slate-900 font-semibold dark:!bg-white/10 dark:!text-white';
    $onIcon = 'text-indigo-600 dark:text-indigo-400';
@endphp

{{--
    Alpine scope comes from layouts/app.blade.php:
      collapsed, expanded, hover, sidebarOpen
    `expanded` is true when the sidebar is pinned open OR the pointer is over it.
    Collapsing only applies on desktop (lg:). Mobile is always a full drawer.
--}}
<nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4 space-y-1 [scrollbar-width:thin]"
    @click="if ($event.target.closest('a')) { sidebarOpen = false; hover = false }">

    @foreach ($menus as $menu)
        @if (count($menu['children']))
            @php $hasActiveChild = collect($menu['children'])->contains(fn($c) => $active($c['route_name'])); @endphp

            <div x-data="{ open: {{ $hasActiveChild ? 'true' : 'false' }} }">

                <button type="button" @click="open = !open" :aria-expanded="open"
                    class="{{ $row }} w-full {{ $hasActiveChild ? $on : '' }}"
                    :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
                    <i
                        class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $hasActiveChild ? $onIcon : '' }}"></i>
                    <span class="flex-1 text-left truncate"
                        :class="!expanded ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                    <i class="bi bi-chevron-down text-[10px] opacity-50 transition-transform duration-200"
                        :class="[open ? 'rotate-180' : '', !expanded ? 'lg:hidden' : '']"></i>
                </button>

                {{-- Inline submenu (only visible while the sidebar is expanded) --}}
                <div x-show="open" x-transition.opacity.duration.150ms x-cloak :class="!expanded ? 'lg:hidden' : ''">
                    <div class="mt-1 ml-[1.625rem] pl-3 border-l-2 border-slate-100 dark:border-white/10 space-y-0.5">
                        @foreach ($menu['children'] as $child)
                            @php $isActive = $active($child['route_name']); @endphp
                            <a href="{{ $href($child['route_name']) }}" wire:navigate
                                @if ($isActive) aria-current="page" @endif
                                class="{{ $row }} h-10 text-[13.5px] {{ $isActive ? $on : '' }}">
                                <i
                                    class="{{ $child['icon'] }} w-4 text-center text-sm shrink-0 {{ $isActive ? $onIcon : '' }}"></i>
                                <span class="truncate">{{ $label($child) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            @php $isActive = $active($menu['route_name']); @endphp

            <a href="{{ $href($menu['route_name']) }}" wire:navigate
                @if ($isActive) aria-current="page" @endif
                class="{{ $row }} {{ $isActive ? $on : '' }}"
                :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
                <i
                    class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $isActive ? $onIcon : '' }}"></i>
                <span class="truncate" :class="!expanded ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
            </a>
        @endif
    @endforeach
</nav>
