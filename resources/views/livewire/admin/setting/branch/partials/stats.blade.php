{{-- Summary tiles (double as status filters) --}}
@php
    $tiles = [
        [
            'key' => '',
            'label' => __('All branches'),
            'value' => $stats['total'],
            'icon' => 'bi-diagram-3',
            'tone' => 'indigo',
        ],
        [
            'key' => '1',
            'label' => __('Active'),
            'value' => $stats['active'],
            'icon' => 'bi-check2-circle',
            'tone' => 'emerald',
        ],
        [
            'key' => '0',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-pause-circle',
            'tone' => 'slate',
        ],
        [
            'key' => null,
            'label' => __('Clients'),
            'value' => $stats['clients'],
            'icon' => 'bi-buildings',
            'tone' => 'amber',
        ],
    ];
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    ];
@endphp
<div class="grid grid-cols-2 gap-3 {{ $isPlatform ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
    @foreach ($tiles as $tile)
        @continue($tile['key'] === null && !$isPlatform)
        @php $selected = $tile['key'] !== null && $status === $tile['key']; @endphp
        <button type="button"
            @if ($tile['key'] !== null) wire:click="$set('status', '{{ $tile['key'] }}')" @else disabled @endif
            class="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 transition dark:bg-slate-900
                   {{ $selected ? 'ring-2 ring-indigo-500' : 'ring-slate-200/70 dark:ring-white/10' }}
                   {{ $tile['key'] === null ? 'cursor-default' : 'hover:shadow-md hover:shadow-slate-900/5' }}">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg {{ $tones[$tile['tone']] }}">
                <i class="bi {{ $tile['icon'] }}"></i>
            </span>
            <span class="min-w-0">
                <span
                    class="block text-2xl font-bold leading-none tracking-tight text-slate-900 dark:text-white">{{ $tile['value'] }}</span>
                <span
                    class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $tile['label'] }}</span>
            </span>
        </button>
    @endforeach
</div>
