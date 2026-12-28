@php
    $n++;
    $bLogo = $logoUrl($branch->logo);
@endphp
<tr wire:key="branch-{{ $branch->id }}"
    class="transition hover:bg-indigo-50/40 dark:hover:bg-white/[0.03]">
    <td class="py-3.5 pl-5 pr-2 text-xs font-medium tabular-nums text-slate-400">
        {{ $n }}</td>

    <td class="px-3 py-3.5">
        <div class="flex items-center gap-3">
            @if ($bLogo)
                <button type="button" title="{{ __('Preview logo') }}"
                    aria-label="{{ __('Preview logo') }}"
                    @click="preview = { src: @js($bLogo), name: @js($branch->name_en) }"
                    class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:ring-white/10">
                    <img src="{{ $bLogo }}" alt="" loading="lazy"
                        class="h-full w-full object-cover">
                    <span
                        class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100">
                        <i class="bi bi-arrows-fullscreen text-xs"></i>
                    </span>
                </button>
            @else
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $letters($branch) }}</span>
            @endif
            <div class="min-w-0">
                <p class="truncate font-semibold text-slate-900 dark:text-white">
                    {{ $branch->name_en }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                    {{ $branch->name_kh ?: '—' }}</p>
            </div>
        </div>
    </td>

    <td class="px-3 py-3.5">
        <span
            class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-bold tracking-wide text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $branch->abbreviation }}</span>
    </td>
    <td class="whitespace-nowrap px-3 py-3.5 text-slate-600 dark:text-slate-300">
        {{ $branch->phone ?: '—' }}</td>
    <td class="max-w-[16rem] px-3 py-3.5 text-slate-600 dark:text-slate-300">
        <p class="truncate" title="{{ $branch->address }}">
            {{ $branch->address ?: '—' }}</p>
    </td>
    <td class="px-3 py-3.5">
        <span
            class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
            <i class="bi bi-geo-alt text-slate-400"></i>
            {{ $branch->stock_locations_count }}
        </span>
    </td>

    <td class="px-3 py-3.5">
        @include('livewire.admin.setting.branch.partials.status-switch')
    </td>

    <td class="py-3.5 pl-3 pr-5">
        <div class="flex justify-end gap-1">
            @include('livewire.admin.setting.branch.partials.row-actions')
        </div>
    </td>
</tr>
