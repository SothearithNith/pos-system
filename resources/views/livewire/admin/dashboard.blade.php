@php
    $user   = auth()->user();
    $name   = $user->name_en ?? $user->username;
    $role   = $user->roles->first()->name ?? null;
    $client = $user->client->name_en ?? 'Platform';
    $useKh  = app()->getLocale() === 'km';

    $hour     = now()->hour;
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));

    $label = fn(array $m) => $useKh && $m['name_kh'] ? $m['name_kh'] : $m['name_en'];
    $href  = fn(?string $r) => $r && \Illuminate\Support\Facades\Route::has($r) ? route($r) : null;

    // Quick access = the pages this user can actually open.
    $links = collect(app(\App\Support\MenuBuilder::class)->forUser($user))
        ->flatMap(fn($m) => count($m['children'])
            ? collect($m['children'])->map(fn($c) => $c + ['group' => $label($m)])
            : [$m + ['group' => null]])
        ->filter(fn($m) => $href($m['route_name']))
        ->take(8);
@endphp

<div class="space-y-6">

    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-3xl bg-slate-900 p-6 sm:p-8 text-white shadow-sm ring-1 ring-slate-900/5 dark:bg-slate-900 dark:ring-white/10">
        <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-indigo-500/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 right-28 h-56 w-56 rounded-full bg-violet-500/20 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm text-slate-400">{{ now()->translatedFormat('l, j F Y') }}</p>
                <h2 class="mt-2 truncate text-2xl font-bold tracking-tight sm:text-3xl">
                    {{ $greeting }}, {{ $name }}
                </h2>
                <p class="mt-2 max-w-md text-sm text-slate-300">
                    {{ __('You are signed in to :client. Pick up where you left off from the shortcuts below.', ['client' => $client]) }}
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($role)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium text-slate-100 ring-1 ring-white/10">
                        <i class="bi bi-shield-check text-indigo-300"></i>{{ $role }}
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium text-slate-100 ring-1 ring-white/10">
                    <i class="bi bi-shop text-indigo-300"></i>{{ $client }}
                </span>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Quick access --}}
        <section class="rounded-3xl bg-white p-5 ring-1 ring-slate-200 sm:p-6 lg:col-span-2 dark:bg-slate-900 dark:ring-white/10">
            <div class="flex items-baseline justify-between gap-4">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('Quick access') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Based on your permissions') }}</p>
            </div>

            @if ($links->isNotEmpty())
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($links as $link)
                        <a href="{{ $href($link['route_name']) }}" wire:navigate
                           class="group flex items-center gap-4 rounded-2xl border border-slate-200 p-3.5 transition
                                  hover:border-indigo-300 hover:bg-indigo-50/60
                                  dark:border-white/10 dark:hover:border-indigo-400/40 dark:hover:bg-indigo-500/10
                                  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-600 transition
                                         group-hover:bg-indigo-100 group-hover:text-indigo-700
                                         dark:bg-white/5 dark:text-slate-300 dark:group-hover:bg-indigo-500/20 dark:group-hover:text-indigo-300">
                                <i class="{{ $link['icon'] }}"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $label($link) }}</span>
                                @if ($link['group'])
                                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $link['group'] }}</span>
                                @endif
                            </span>
                            <i class="bi bi-arrow-right text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-600 dark:text-slate-600 dark:group-hover:text-indigo-300"></i>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-white/15">
                    <i class="bi bi-lock text-2xl text-slate-400"></i>
                    <p class="mt-2 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No pages assigned yet') }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Ask an administrator to give your role access to a menu.') }}</p>
                </div>
            @endif
        </section>

        {{-- Account --}}
        <section class="rounded-3xl bg-white p-5 ring-1 ring-slate-200 sm:p-6 dark:bg-slate-900 dark:ring-white/10">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('Your account') }}</h3>

            <div class="mt-4 flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-semibold text-white">
                    {{ strtoupper(mb_substr($name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $name }}</p>
                    @if ($user->username)
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ '@' . $user->username }}</p>
                    @endif
                </div>
            </div>

            <dl class="mt-5 divide-y divide-slate-100 text-sm dark:divide-white/10">
                <div class="flex items-center justify-between gap-4 py-2.5">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Role') }}</dt>
                    <dd class="truncate font-medium text-slate-900 dark:text-white">{{ $role ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2.5">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Organisation') }}</dt>
                    <dd class="truncate font-medium text-slate-900 dark:text-white">{{ $client }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2.5">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Language') }}</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">{{ $useKh ? 'ខ្មែរ' : 'English' }}</dd>
                </div>
            </dl>
        </section>
    </div>
</div>
