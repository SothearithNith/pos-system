@php
    $role = $user->roles->first();
    $isMe = $user->id === $me;
@endphp
<li wire:key="ub-{{ $user->id }}"
    class="relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
    <span
        class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

    <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
        <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
        <div class="min-w-0">
            <p class="flex items-center gap-2 truncate text-sm font-semibold text-slate-900 dark:text-white">
                <span class="truncate">{{ $user->name_en }}</span>
                @if ($isMe)
                    <span
                        class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('You') }}</span>
                @endif
            </p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                {{ '@' . $user->username }}@if ($user->name_kh)
                    · {{ $user->name_kh }}
                @endif
            </p>
        </div>
    </div>

    @include('livewire.admin.setting.users.partials.role-badge', [
        'role' => $role,
        'empty' => __('No role'),
        'emptyClass' => 'text-xs',
    ])

    @if ($user->client_id)
        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300"
            title="{{ __('Default location · assigned locations') }}">
            <i class="bi bi-geo-alt text-slate-400"></i>
            {{ $user->defaultLocation?->name_en ?? __('No default') }}
            @if ($user->locations_count > 0)
                <span
                    class="rounded-full bg-slate-100 px-1.5 text-[11px] font-semibold dark:bg-white/10">{{ $user->locations_count }}</span>
            @endif
        </span>
        <span
            class="inline-flex items-center gap-1 text-xs {{ $user->pos_pin ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}"
            title="{{ $user->pos_pin ? __('POS PIN set') : __('No POS PIN') }}">
            <i class="bi {{ $user->pos_pin ? 'bi-key-fill' : 'bi-key' }}"></i>
        </span>
    @endif

    @include('livewire.admin.setting.users.partials.status-switch', ['compact' => true])

    <div class="flex gap-1">
        @include('livewire.admin.setting.users.partials.row-actions')
    </div>
</li>
