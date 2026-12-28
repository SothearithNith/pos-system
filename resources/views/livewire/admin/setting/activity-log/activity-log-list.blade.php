@php
    $input = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-slate-800';
    $colors = [
        'created' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'updated' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        'deleted' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap gap-2">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search user or record...') }}"
            class="{{ $input }} min-w-52 flex-1">
        <select wire:model.live="event" class="{{ $input }}">
            <option value="">{{ __('All actions') }}</option>
            @foreach (['created', 'updated', 'deleted', 'login', 'logout'] as $e)
                <option value="{{ $e }}">{{ __(ucfirst($e)) }}</option>
            @endforeach
        </select>
        <input type="date" wire:model.live="from" class="{{ $input }}">
        <input type="date" wire:model.live="to" class="{{ $input }}">
        <button type="button" wire:click="clear" class="{{ $input }}">{{ __('Clear') }}</button>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-slate-500 dark:border-white/10">
                <tr>
                    @foreach (['Time', 'User', 'Action', 'Record', 'IP', ''] as $head)
                        <th class="px-4 py-3 font-semibold">{{ $head ? __($head) : '' }}</th>
                    @endforeach
                </tr>
            </thead>
            @forelse ($logs as $log)
                <tbody x-data="{ open: false }" wire:key="log-{{ $log->id }}"
                    class="border-b border-slate-100 dark:border-white/5">
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $log->user?->name_en ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $colors[$log->event] ?? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' }}">
                                {{ __(ucfirst($log->event)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $log->subject_type ? "{$log->subject_type} #{$log->subject_id}" : '-' }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $log->ip_address }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($log->old_values || $log->new_values)
                                <button type="button" @click="open = !open" class="text-indigo-600 dark:text-indigo-400">
                                    {{ __('Details') }}
                                </button>
                            @endif
                        </td>
                    </tr>
                    <tr x-show="open" x-cloak>
                        <td colspan="6" class="bg-slate-50 px-4 py-3 dark:bg-white/5">
                            @foreach (array_keys(($log->new_values ?? []) + ($log->old_values ?? [])) as $field)
                                <div class="flex flex-wrap gap-2 py-0.5">
                                    <span class="w-40 font-semibold">{{ $field }}</span>
                                    <span class="text-rose-600 line-through">{{ json_encode($log->old_values[$field] ?? null, JSON_UNESCAPED_UNICODE) }}</span>
                                    <span class="text-emerald-600">{{ json_encode($log->new_values[$field] ?? null, JSON_UNESCAPED_UNICODE) }}</span>
                                </div>
                            @endforeach
                        </td>
                    </tr>
                </tbody>
            @empty
                <tbody>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">{{ __('No activity yet') }}</td></tr>
                </tbody>
            @endforelse
        </table>
    </div>

    {{ $logs->links() }}
</div>
