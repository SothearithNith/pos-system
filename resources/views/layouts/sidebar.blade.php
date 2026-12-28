@php
    $menus = app(\App\Support\MenuBuilder::class)->forUser(auth()->user());
    $useKh = app()->getLocale() === 'km';

    $label = fn(array $m) => $useKh && $m['name_kh'] ? $m['name_kh'] : $m['name_en'];
    $href = fn(?string $r) => $r && \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    // A page with its own menu (e.g. POS) highlights only that menu, not its prefix (Sales List).
    $current = request()->route()?->getName();
    $menuRoutes = collect($menus)
        ->flatMap(fn($m) => collect($m['children'])->pluck('route_name')->push($m['route_name']))
        ->filter()
        ->all();
    $active = fn(?string $r) => $r &&
        ($current === $r || (!in_array($current, $menuRoutes, true) && request()->routeIs($r . '.*')));

    // Section labels: main menu name_en => section
    $sections = [
        'Sales' => 'operations',
        'Purchasing' => 'operations',
        'Expenses & Income' => 'operations',
        'Products' => 'management',
        'Inventory' => 'management',
        'Customers & Discounts' => 'management',
        'Sales Reports' => 'report',
        'Stock & Purchase Reports' => 'report',
        'Finance Reports' => 'report',
        'Clients & Branches' => 'system',
        'Authentication' => 'system',
        'Settings' => 'system',
    ];
    $sectionNames = [
        'operations' => ['Operations', 'ប្រតិបត្តិការ'],
        'management' => ['Management', 'ការគ្រប់គ្រង'],
        'report' => ['Report', 'របាយការណ៍'],
        'system' => ['System', 'ប្រព័ន្ធ'],
    ];
    $lastSection = null;

    // Master admin = no client, or any role flagged is_platform.
    $user = auth()->user();
    $isMaster = $user->client_id === null || $user->roles->contains('is_platform', true);
    $brand = $isMaster ? 'Master Admin' : $user->client?->name ?? config('app.name');
    $lower = fn(array $m) => mb_strtolower($m['name_en'] . ' ' . $m['name_kh']);

    // Fixed row height keeps icons centred when the rail is collapsed.
    $row =
        'group relative flex items-center gap-3 h-11 px-3 rounded-xl text-[14px] font-medium text-slate-500 ' .
        'transition-colors hover:bg-slate-100 hover:text-slate-900 ' .
        'dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white ' .
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';

    // ONE active style for every level: indigo tint + indigo icon. Pages also get an accent bar.
    $on = '!bg-indigo-50 !text-indigo-700 font-semibold dark:!bg-indigo-500/15 dark:!text-indigo-300';
    $onIcon = 'text-indigo-600 dark:text-indigo-400';
    $bar =
        "before:absolute before:left-0 before:top-2.5 before:bottom-2.5 before:w-1 before:rounded-full before:bg-indigo-600 before:content-['']";
@endphp

{{--
    Alpine scope comes from layouts/app.blade.php:
      collapsed, expanded, hover, sidebarOpen
    `expanded` is true when the sidebar is pinned open OR the pointer is over it.
    Collapsing only applies on desktop (lg:). Mobile is always a full drawer.
--}}
@php
    $openIndex = collect($menus)
        ->values()
        ->search(fn($m) => collect($m['children'])->contains(fn($c) => $active($c['route_name'])));
@endphp

<div class="contents" x-data="{ q: '', openId: @js($openIndex) }" x-effect="if (!expanded) q = ''">

    {{-- Brand: logo, POS name, then who is signed in --}}
    <a href="{{ $href('admin.dashboard') }}" wire:navigate
        class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 px-4 dark:border-white/10"
        :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
        <span
            class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-white ring-1 ring-slate-200 dark:ring-white/10">
            @if ($isMaster)
                <img src="{{ asset('assets/img/logo.jpg') }}" alt="Logo" class="size-full object-contain">
            @else
                <span class="text-base font-bold text-indigo-600">{{ mb_strtoupper(mb_substr($brand, 0, 1)) }}</span>
            @endif
        </span>
        <span class="min-w-0 leading-tight" :class="!expanded ? 'lg:hidden' : ''">
            <span
                class="block truncate text-[15px] font-bold text-slate-900 dark:text-white">{{ config('app.name') }}</span>
            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $brand }}</span>
        </span>
    </a>

    {{-- Menu search: the border is on the wrapper, the input itself has none --}}
    <div class="shrink-0 px-3 pt-3" :class="!expanded ? 'lg:hidden' : ''">
        <label
            class="flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 transition-colors focus-within:border-indigo-400 focus-within:bg-white dark:border-white/10 dark:bg-white/5 dark:focus-within:border-indigo-400/60 dark:focus-within:bg-white/10">
            <i class="bi bi-search text-xs text-slate-400 dark:text-slate-500"></i>
            <input type="text" x-model="q" @keydown.escape="q = ''" autocomplete="off"
                aria-label="{{ $useKh ? 'ស្វែងរកម៉ឺនុយ' : 'Search menu' }}"
                placeholder="{{ $useKh ? 'ស្វែងរកម៉ឺនុយ...' : 'Search menu...' }}"
                class="min-w-0 flex-1 !border-0 !bg-transparent !p-0 text-sm text-slate-700 !shadow-none !outline-none !ring-0 placeholder:text-slate-400 dark:text-slate-200 dark:placeholder:text-slate-500">
            <button type="button" x-show="q" x-cloak @click.prevent="q = ''" aria-label="Clear"
                class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </label>
    </div>

    <nav x-init="$nextTick(() => $el.scrollTop = window.__navScroll || 0)" @scroll.passive="window.__navScroll = $el.scrollTop"
        class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-4 space-y-1 [scrollbar-width:thin]"
        @click="if ($event.target.closest('a')) { sidebarOpen = false; hover = false }">

        @foreach ($menus as $menu)
            @php $section = $sections[$menu['name_en']] ?? null; @endphp

            @if ($section && $section !== $lastSection)
                {{-- Label when expanded, thin line when collapsed --}}
                <div class="pt-4 pb-1" x-show="!q">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate"
                        :class="!expanded ? 'lg:hidden' : ''">{{ $sectionNames[$section][$useKh ? 1 : 0] }}</p>
                    <div class="hidden mx-2 border-t border-slate-200 dark:border-white/10"
                        :class="!expanded ? 'lg:block' : ''"></div>
                </div>
                @php $lastSection = $section; @endphp
            @endif

            @if (count($menu['children']))
                @php $hasActiveChild = collect($menu['children'])->contains(fn($c) => $active($c['route_name'])); @endphp

                @php
                    $groupName = $lower($menu);
                    $groupText = $groupName . ' ' . collect($menu['children'])->map($lower)->implode(' ');
                @endphp

                <div x-show="!q || @js($groupText).includes(q.toLowerCase())">

                    <button type="button" @click="openId = openId === {{ $loop->index }} ? null : {{ $loop->index }}"
                        :aria-expanded="openId === {{ $loop->index }}"
                        class="{{ $row }} w-full {{ $hasActiveChild ? $on : '' }}"
                        :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
                        <i
                            class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $hasActiveChild ? $onIcon : '' }}"></i>
                        <span class="flex-1 text-left truncate"
                            :class="!expanded ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                        <i class="bi bi-chevron-down text-[10px] opacity-50 transition-transform duration-200"
                            :class="[openId === {{ $loop->index }} ? 'rotate-180' : '', !expanded ? 'lg:hidden' : '']"></i>
                    </button>

                    {{-- Inline submenu (only visible while the sidebar is expanded) --}}
                    <div class="grid {{ $hasActiveChild ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]' }}"
                        :class="{
                            'grid-rows-[1fr]': q || openId === {{ $loop->index }},
                            'grid-rows-[0fr]': !q && openId !== {{ $loop->index }},
                            'transition-[grid-template-rows] duration-300 ease-out': ready,
                            'lg:hidden': !expanded,
                        }"
                        :inert="!q && openId !== {{ $loop->index }}">
                        <div class="min-h-0 overflow-hidden">
                            <div
                                class="mt-1 ml-[1.625rem] pl-3 border-l-2 border-slate-100 dark:border-white/10 space-y-0.5">
                                @foreach ($menu['children'] as $child)
                                    @php $isActive = $active($child['route_name']); @endphp
                                    <a href="{{ $href($child['route_name']) }}" wire:navigate
                                        x-show="!q || @js($groupName . ' ').includes(q.toLowerCase()) || @js($lower($child)).includes(q.toLowerCase())"
                                        @if ($isActive) aria-current="page" @endif
                                        class="{{ $row }} h-10 text-[13.5px] {{ $isActive ? $on . ' ' . $bar : '' }}">
                                        <i
                                            class="{{ $child['icon'] }} w-4 text-center text-sm shrink-0 {{ $isActive ? $onIcon : '' }}"></i>
                                        <span class="truncate">{{ $label($child) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @else
                @php $isActive = $active($menu['route_name']); @endphp

                <a href="{{ $href($menu['route_name']) }}" wire:navigate
                    x-show="!q || @js($lower($menu)).includes(q.toLowerCase())"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $row }} {{ $isActive ? $on . ' ' . $bar : '' }}"
                    :class="!expanded ? 'lg:justify-center lg:px-0' : ''">
                    <i
                        class="{{ $menu['icon'] }} w-5 text-center text-[18px] shrink-0 {{ $isActive ? $onIcon : '' }}"></i>
                    <span class="truncate" :class="!expanded ? 'lg:hidden' : ''">{{ $label($menu) }}</span>
                </a>
            @endif
        @endforeach
    </nav>

</div>
