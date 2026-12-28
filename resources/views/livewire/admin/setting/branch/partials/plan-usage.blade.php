@php
    $owner = \App\Models\Client::with('plan')->withCount('branches')->find((int) $clientId);
    $max = $owner?->maxBranches();
    $full = $max !== null && $owner->branches_count >= $max;
    $planName = $owner?->plan
        ? (app()->getLocale() === 'km' ? ($owner->plan->name_kh ?: $owner->plan->name_en) : $owner->plan->name_en)
        : __('No plan');
@endphp

@if ($owner)
    <span class="inline-flex flex-wrap items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $full ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' }}">
        <span><i class="bi bi-gem"></i> {{ $planName }}</span>
        <span class="tabular-nums"><i class="bi bi-diagram-3"></i> {{ $owner->branches_count }} / {{ $max ?? '∞' }}</span>
        @if ($full)
            <span><i class="bi bi-exclamation-circle"></i> {{ __('Limit reached') }}</span>
        @endif
    </span>
@endif
