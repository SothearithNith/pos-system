@php $bLogo = $logoUrl($branch->logo); @endphp
<li wire:key="lb-{{ $branch->id }}"
    class="group/row relative flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl px-3 py-2.5 transition hover:bg-indigo-50/50 dark:hover:bg-white/[0.04]">
    <span
        class="pointer-events-none absolute -left-4 top-1/2 h-0.5 w-4 bg-slate-100 dark:bg-white/10 sm:-left-5 sm:w-5"></span>

    <div class="flex min-w-0 flex-1 basis-56 items-center gap-3">
        @if ($bLogo)
            <button type="button" aria-label="{{ __('Preview logo') }}"
                @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                class="group relative h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                <img src="{{ $bLogo }}" alt="" loading="lazy"
                    class="h-full w-full object-cover">
                <span
                    class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100"><i
                        class="bi bi-arrows-fullscreen text-[10px]"></i></span>
            </button>
        @else
            <span
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold text-slate-500 dark:bg-white/10 dark:text-slate-300">{{ $letters($branch) }}</span>
        @endif
        <div class="min-w-0">
            <p
                class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                {{ $branch->name_en }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                {{ $branch->name_kh ?: '—' }}
                @if ($branch->phone)
                    · {{ $branch->phone }}
                @endif
            </p>
        </div>
    </div>

    <span
        class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $branch->abbreviation }}</span>

    @include('livewire.admin.setting.branch.partials.status-switch', ['compact' => true])

    <div class="flex gap-1">
        @include('livewire.admin.setting.branch.partials.row-actions')
    </div>
</li>
