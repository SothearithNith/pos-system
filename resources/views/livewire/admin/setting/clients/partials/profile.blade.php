@php
    $logoUrl = $client->logo ? \Illuminate\Support\Facades\Storage::disk('r2')->url($client->logo) : null;
    $km = app()->getLocale() === 'km';
    $days = $client->plan_expires_at ? (int) today()->diffInDays($client->plan_expires_at, false) : null;
    $details = [
        ['bi-hash', __('TIN number'), $client->tin_no],
        ['bi-telephone', __('Contact'), $client->contact],
        ['bi-cash-coin', __('Currency'), $client->base_currency],
        ['bi-diagram-3', __('Branches'), $client->branches_count . ($client->plan?->max_branches !== null ? ' / ' . $client->plan->max_branches : '')],
        ['bi-gem', __('Plan'), $client->plan ? ($km ? ($client->plan->name_kh ?: $client->plan->name_en) : $client->plan->name_en) : __('No plan')],
        ['bi-calendar-event', __('Expires on'), $client->plan_expires_at?->format('d M Y') ?? __('No expiry')],
        ['bi-geo-alt', __('Address'), $client->address],
    ];
@endphp

<div wire:key="profile-{{ $client->id }}" class="rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
    <div class="flex flex-col gap-4 border-b border-slate-100 p-6 dark:border-white/10 sm:flex-row sm:items-center">
        @if ($logoUrl)
            <button type="button" aria-label="{{ __('Preview logo') }}" @click="preview = @js($logoUrl)" class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 dark:ring-white/10">
                <img src="{{ $logoUrl }}" alt="" class="h-full w-full object-cover">
            </button>
        @else
            @include('livewire.admin.setting.clients.partials.avatar', ['client' => $client, 'size' => 'h-20 w-20 rounded-2xl text-xl'])
        @endif
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-xl font-bold text-slate-900 dark:text-white">{{ $client->name_en }}</h2>
            <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $client->name_kh ?: '—' }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                @include('livewire.admin.setting.clients.partials.status-badge', ['active' => $client->is_active])
                @if ($days !== null && $days <= 30)
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $days < 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' }}">
                        {{ $days < 0 ? __('Expired :n d ago', ['n' => abs($days)]) : __(':n days left', ['n' => $days]) }}
                    </span>
                @endif
            </div>
        </div>
        <button type="button" wire:click="edit({{ $client->id }})" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:brightness-110">
            <i class="bi bi-pencil-square"></i> {{ __('Edit profile') }}
        </button>
    </div>

    <dl class="grid gap-x-6 gap-y-5 p-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($details as [$icon, $term, $detail])
            <div class="flex min-w-0 items-start gap-3 {{ $loop->last ? 'sm:col-span-2 lg:col-span-3' : '' }}">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i class="bi {{ $icon }}"></i></span>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $term }}</dt>
                    <dd class="break-words text-sm font-semibold text-slate-900 dark:text-white">{{ $detail ?: '—' }}</dd>
                </div>
            </div>
        @endforeach
    </dl>
</div>
