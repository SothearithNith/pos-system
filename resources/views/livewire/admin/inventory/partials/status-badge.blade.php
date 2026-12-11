{{-- resources/views/livewire/admin/inventory/partials/status-badge.blade.php --}}
{{-- usage: @include('livewire.admin.inventory.partials.status-badge', ['status' => $check->status]) --}}
@php
    $meta = [
        'draft' => [__('Draft'), 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300', 'bg-slate-400'],
        'counting' => [
            __('Counting'),
            'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
            'bg-indigo-500 animate-pulse',
        ],
        'completed' => [
            __('Completed'),
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
            'bg-emerald-500',
        ],
        'cancelled' => [
            __('Cancelled'),
            'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
            'bg-rose-500',
        ],
    ];
    [$text, $tone, $dot] = $meta[$status] ?? $meta['draft'];
@endphp
<span class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $text }}
</span>
