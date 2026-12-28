{{-- Mobile --}}
<div class="divide-y divide-slate-100 dark:divide-white/5 md:hidden">
    @foreach ($users as $user)
        @php
            $role = $user->roles->first();
            $isMe = $user->id === $me;
        @endphp
        <div wire:key="user-m-{{ $user->id }}" class="space-y-3 p-4">
            <div class="flex items-center gap-3">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $avatar($user, '') }}">{{ $initial($user) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-slate-900 dark:text-white">
                        {{ $user->name_en }}</p>
                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                        {{ $user->name_kh ?: '—' }}</p>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ $user->is_active ? __('Active') : __('Inactive') }}
                </span>
            </div>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                <div>
                    <dt class="text-slate-400">{{ __('Username') }}</dt>
                    <dd class="truncate font-mono font-semibold text-slate-700 dark:text-slate-200">
                        {{ $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">{{ __('Role') }}</dt>
                    <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                        {{ $role?->name ?? '—' }}</dd>
                </div>
                @if ($user->client_id)
                    <div>
                        <dt class="text-slate-400">{{ __('Default location') }}</dt>
                        <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                            {{ $user->defaultLocation?->name_en ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400">{{ __('POS PIN') }}</dt>
                        <dd class="font-medium text-slate-700 dark:text-slate-200">
                            {{ $user->pos_pin ? __('Set') : __('None') }}</dd>
                    </div>
                @endif
            </dl>
            <div class="flex gap-2">
                <button type="button" wire:click="edit({{ $user->id }})"
                    class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                @unless ($isMe)
                    <button type="button" wire:click="toggleStatus({{ $user->id }})"
                        class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $user->is_active ? __('Deactivate') : __('Activate') }}</button>
                    <button type="button" wire:click="confirmDelete({{ $user->id }})"
                        aria-label="{{ __('Delete') }}"
                        class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                            class="bi bi-trash3"></i></button>
                @endunless
            </div>
        </div>
    @endforeach
</div>
