@php $n = $branches->firstItem() - 1; @endphp

{{-- Desktop table --}}
<div class="hidden overflow-x-auto md:block">
    <table class="w-full text-left text-sm">
        <thead>
            <tr
                class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-white/[0.03] dark:text-slate-400">
                <th class="w-12 py-3 pl-5 pr-2 font-semibold">#</th>
                <th class="px-3 py-3 font-semibold">{{ __('Branch') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Code') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Phone') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Address') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Stock') }}</th>
                <th class="px-3 py-3 font-semibold">{{ __('Status') }}</th>
                <th class="py-3 pl-3 pr-5 text-right font-semibold">{{ __('Actions') }}</th>
            </tr>
        </thead>

        @foreach ($groups as $clientId => $items)
            <tbody wire:key="gb-{{ $clientId }}"
                class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach ($items as $branch)
                    @include('livewire.admin.setting.branch.partials.table-row')
                @endforeach
            </tbody>
        @endforeach
    </table>
</div>
