<div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
    x-data="{ closed: {} }">
    <div class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-white/10 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <i class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="search" wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Search unit, short name or client…') }}" class="{{ $input }} pl-10">
        </div>

        @if ($isPlatform)
            <x-searchable-select wire:model.live="clientFilter" :options="$this->filterClients" :placeholder="__('Filter by client')" />
            <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1 dark:bg-white/10" role="group"
                aria-label="{{ __('View') }}">
                @foreach (['client' => ['bi-list-nested', __('By client')], 'list' => ['bi-list-ul', __('List')]] as $key => [$icon, $text])
                    <button type="button" wire:click="$set('view', '{{ $key }}')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition
                               {{ ($isGrouped ? 'client' : 'list') === $key ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                        <i class="bi {{ $icon }}"></i> {{ $text }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($status !== '')
            <button type="button" wire:click="$set('status', '')"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25">
                {{ $status === '1' ? __('Active') : __('Inactive') }} <i class="bi bi-x-lg"></i>
            </button>
        @endif
    </div>

    <div wire:loading.delay.short wire:target="search,status,clientFilter,view,perPage,gotoPage,nextPage,previousPage"
        class="h-0.5 w-full animate-pulse bg-indigo-500"></div>

    @if ($units->isEmpty())
        <div class="flex flex-col items-center px-6 py-16 text-center">
            <span
                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-white/10"><i
                    class="bi bi-rulers"></i></span>
            <p class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No units found') }}</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Try changing your search or filters.') }}
            </p>
        </div>
    @else
        @if ($isGrouped)
            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach ($groups as $clientId => $items)
                    @php $client = $items->first()->client; @endphp
                    <section wire:key="ug-{{ $clientId }}" class="px-4 py-4 sm:px-5">
                        <button type="button"
                            @click="closed['{{ $clientId }}'] = ! closed['{{ $clientId }}']"
                            class="flex w-full items-center gap-3 rounded-xl p-1 text-left transition hover:bg-slate-50 dark:hover:bg-white/5">
                            <i class="bi bi-chevron-down w-3 text-xs text-slate-400 transition-transform"
                                :class="closed['{{ $clientId }}'] && '-rotate-90'"></i>
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white">{{ $clientId === '' ? '∗' : mb_strtoupper(mb_substr($client?->name_en ?? '?', 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate text-[15px] font-bold text-slate-900 dark:text-white">{{ $clientId === '' ? __('Shared units') : $client?->name_en ?? __('Unknown client') }}</span>
                                <span
                                    class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $client?->name_kh }}</span>
                            </span>
                        </button>

                        <ul x-show="! closed['{{ $clientId }}']"
                            class="ml-[1.4rem] mt-3 space-y-1 border-l-2 border-slate-100 pl-3 dark:border-white/10 sm:pl-5">
                            @foreach ($items as $unit)
                                @include('livewire.admin.setting.unit.partials.row', [
                                    'showClient' => false,
                                ])
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @else
            <ul class="space-y-1 p-2 sm:p-3">
                @foreach ($units as $unit)
                    @include('livewire.admin.setting.unit.partials.row', ['showClient' => $isPlatform])
                @endforeach
            </ul>
        @endif

        <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
            <x-pill-pagination :paginator="$units" />
        </div>
    @endif
</div>
