{{-- Mobile: compact rows, same grouping --}}
<div class="md:hidden">
    @foreach ($groups as $clientId => $items)
        <div wire:key="mgb-{{ $clientId }}"
            class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach ($items as $branch)
                @php $bLogo = $logoUrl($branch->logo); @endphp
                <div wire:key="branch-m-{{ $branch->id }}" class="space-y-3 p-4">
                    <div class="flex items-center gap-3">
                        @if ($bLogo)
                            <button type="button" aria-label="{{ __('Preview logo') }}"
                                @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                                class="h-12 w-12 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 dark:ring-white/10">
                                <img src="{{ $bLogo }}" alt="" loading="lazy"
                                    class="h-full w-full object-cover">
                            </button>
                        @else
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($branch) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-900 dark:text-white">
                                {{ $branch->name_en }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $branch->name_kh ?: '—' }}</p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                            <span
                                class="h-1.5 w-1.5 rounded-full {{ $branch->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $branch->is_active ? __('Active') : __('Inactive') }}
                        </span>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                        <div>
                            <dt class="text-slate-400">{{ __('Code') }}</dt>
                            <dd class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                                {{ $branch->abbreviation }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">{{ __('Phone') }}</dt>
                            <dd class="truncate font-medium text-slate-700 dark:text-slate-200">
                                {{ $branch->phone ?: '—' }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-slate-400">{{ __('Address') }}</dt>
                            <dd class="font-medium text-slate-700 dark:text-slate-200">
                                {{ $branch->address ?: '—' }}</dd>
                        </div>
                    </dl>
                    <div class="flex gap-2">
                        <button type="button" wire:click="edit({{ $branch->id }})"
                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Edit') }}</button>
                        <button type="button" wire:click="toggleStatus({{ $branch->id }})"
                            class="flex-1 rounded-xl bg-slate-100 py-2 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">
                            {{ $branch->is_active ? __('Deactivate') : __('Activate') }}</button>
                        <button type="button" wire:click="confirmDelete({{ $branch->id }})"
                            aria-label="{{ __('Delete') }}"
                            class="rounded-xl bg-rose-50 px-4 py-2 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"><i
                                class="bi bi-trash3"></i></button>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
