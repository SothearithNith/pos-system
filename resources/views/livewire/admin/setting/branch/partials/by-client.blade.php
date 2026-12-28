<div class="divide-y divide-slate-100 dark:divide-white/5">
    @foreach ($groups as $clientId => $items)
        @php
            $client = $items->first()->client;
            $clientLogo = $logoUrl($client?->logo);
        @endphp
        <section wire:key="lg-{{ $clientId }}" class="px-4 py-4 sm:px-5">
            {{-- Client heading --}}
            <div class="flex w-full cursor-pointer select-none items-center gap-3" role="button"
                tabindex="0" @click="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]"
                @keydown.enter.prevent="closed[{{ $clientId }}] = ! closed[{{ $clientId }}]">
                <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform duration-200"
                    :class="closed[{{ $clientId }}] ? '-rotate-90' : ''"></i>
                @if ($clientLogo)
                    <button type="button" aria-label="{{ __('Preview logo') }}"
                        @click.stop="preview = { src: @js($clientLogo), name: @js($client->name_en) }"
                        class="h-10 w-10 shrink-0 overflow-hidden rounded-xl ring-1 ring-slate-200 transition hover:ring-2 hover:ring-indigo-500 dark:ring-white/10">
                        <img src="{{ $clientLogo }}" alt="" loading="lazy"
                            class="h-full w-full object-cover">
                    </button>
                @else
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">
                        {{ mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <p
                        class="truncate text-[15px] font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $client?->name_en ?? __('Unknown client') }}</p>
                    @if ($client?->name_kh)
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $client->name_kh }}</p>
                    @endif
                </div>
                @if ($client && !$client->is_active)
                    <span
                        class="hidden rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300 sm:inline">{{ __('Client inactive') }}</span>
                @endif
                <span
                    class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ trans_choice('{1} :count branch|[2,*] :count branches', $items->count()) }}
                </span>
                <span class="hidden sm:inline">
                    @include('livewire.admin.setting.branch.partials.plan-usage', ['clientId' => $clientId])
                </span>
            </div>

            {{-- Branches (indented, with tree guide) --}}
            <ul x-show="! closed[{{ $clientId }}]"
                class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-4 dark:border-white/10 sm:ml-[1.65rem] sm:pl-5">
                @foreach ($items as $branch)
                    @include('livewire.admin.setting.branch.partials.tree-row')
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
