@php $n = $users->firstItem() - 1; @endphp

<div class="hidden overflow-x-auto md:block">
    <table class="w-full text-left text-sm">
        <thead>
            <tr
                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                <th class="px-3 py-3 font-semibold">{{ __('User') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Username') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Role') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Default location') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('POS PIN') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach ($users as $user)
                @php
                    $n++;
                    $role = $user->roles->first();
                    $isMe = $user->id === $me;
                @endphp
                <tr wire:key="user-{{ $user->id }}"
                    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
                    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
                        {{ $n }}</td>
                    <td class="px-3 py-3.5">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
                            <div class="min-w-0">
                                <p
                                    class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white">
                                    <span class="truncate">{{ $user->name_en }}</span>
                                    @if ($isMe)
                                        <span
                                            class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('You') }}</span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ $user->name_kh ?: '—' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">
                        {{ $user->username }}</td>
                    <td class="px-3 py-3.5">
                        @include('livewire.admin.setting.users.partials.role-badge', ['role' => $role, 'empty' => '—'])
                    </td>
                    <td class="px-3 py-3.5 text-slate-600 dark:text-slate-300">
                        @if ($user->client_id)
                            <span class="inline-flex items-center gap-1.5">
                                <i class="bi bi-geo-alt text-slate-400"></i>
                                {{ $user->defaultLocation?->name_en ?? '—' }}
                                @if ($user->locations_count > 0)
                                    <span
                                        class="rounded-full bg-slate-100 px-1.5 text-[11px] font-semibold dark:bg-white/10"
                                        title="{{ __('Assigned locations') }}">{{ $user->locations_count }}</span>
                                @endif
                            </span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-3 py-3.5">
                        @if ($user->client_id)
                            <span
                                class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $user->pos_pin ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                <i class="bi {{ $user->pos_pin ? 'bi-key-fill' : 'bi-key' }}"></i>
                                {{ $user->pos_pin ? __('Set') : __('None') }}
                            </span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-3 py-3.5">
                        @include('livewire.admin.setting.users.partials.status-switch')
                    </td>
                    <td class="py-3.5 pl-3 pr-5">
                        <div class="flex justify-end gap-1">
                            @include('livewire.admin.setting.users.partials.row-actions')
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
