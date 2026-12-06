@php
    $menus = app(\App\Support\MenuBuilder::class)->forUser(auth()->user());
    $useKh = app()->getLocale() === 'km';

    $label  = fn(array $m) => $useKh && $m['name_kh'] ? $m['name_kh'] : $m['name_en'];
    $href   = fn(?string $r) => $r && \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $active = fn(?string $r) => $r && request()->routeIs($r, $r . '.*');

    $row = 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition hover:bg-slate-800 hover:text-white';
    $on  = 'bg-slate-800 text-white';
@endphp

{{-- `collapsed` comes from the layout's Alpine scope. Collapsing only applies on desktop (lg:). --}}
<nav class="flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-1">
    @foreach ($menus as $menu)
        @if (count($menu['children']))
            @php $open = collect($menu['children'])->contains(fn($c) => $active($c['route_name'])); @endphp

            <div x-data="{ open: {{ $open ? 'true' : 'false' }} }">
                <button type="button"
                        @click="collapsed ? (collapsed = false, open = true) : (open = !open)"
                        :title="collapsed ? @js($label($menu)) : null"
                        class="{{ $row }} w-full justify-between"
                        :class="collapsed ? 'lg:justify-center' : ''">
                    <span class="flex items-center gap-3">
                        <i class="{{ $menu['icon'] }} text-base shrink-0"></i>
                        <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                    </span>
                    <i class="bi bi-chevron-down text-xs transition-transform"
                       :class="[open ? 'rotate-180' : '', collapsed ? 'lg:hidden' : '']"></i>
                </button>

                <div x-show="open" x-transition x-cloak
                     :class="collapsed ? 'lg:hidden' : ''"
                     class="mt-1 ml-4 pl-3 border-l border-slate-700 space-y-0.5">
                    @foreach ($menu['children'] as $child)
                        <a href="{{ $href($child['route_name']) }}" wire:navigate
                           class="{{ $row }} {{ $active($child['route_name']) ? $on : '' }}">
                            <i class="{{ $child['icon'] }} text-sm shrink-0"></i>
                            <span class="truncate">{{ $label($child) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <a href="{{ $href($menu['route_name']) }}" wire:navigate
               :title="collapsed ? @js($label($menu)) : null"
               class="{{ $row }} {{ $active($menu['route_name']) ? $on : '' }}"
               :class="collapsed ? 'lg:justify-center' : ''">
                <i class="{{ $menu['icon'] }} text-base shrink-0"></i>
                <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
            </a>
        @endif
    @endforeach
</nav>
