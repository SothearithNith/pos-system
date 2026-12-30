{{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sales') }}" wire:navigate aria-label="{{ __('Back to sales') }}"
                class="flex h-10 w-10 items-center justify-center {{ $card }} text-slate-500 transition hover:text-indigo-600">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-lg font-bold leading-tight text-slate-900 dark:text-white">
                    {{ $saleId ? __('Edit held sale') : __('Point of Sale') }}
                </h1>
                <p
                    class="mt-0.5 inline-flex items-center gap-1.5 text-xs font-medium {{ $myShift ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ $myShift ? 'animate-pulse bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $myShift ? $myShift->register?->name_en ?? __('Shift open') : __('No open cash shift') }}
                </p>
            </div>
        </div>

        <ol class="flex items-center gap-2 text-xs font-semibold">
            @foreach (['shop' => __('1. Products'), 'pay' => __('2. Payment & Due')] as $key => $text)
                @php $done = $key === 'shop' && $step === 'pay'; @endphp
                <li
                    class="flex items-center gap-1.5 rounded-full px-3 py-1.5 {{ $step === $key ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' : ($done ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-400 dark:bg-white/5') }}">
                    @if ($done)
                        <i class="bi bi-check-lg"></i>
                    @endif
                    {{ $text }}
                </li>
            @endforeach
        </ol>
    </div>

    @unless ($myShift)
        <div
            class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/20">
            <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
            <p><b>{{ __('Open a cash shift before selling.') }}</b>
                {{ __('Totals and the Charge button stay off until your shift is open.') }}</p>
        </div>
    @endunless
