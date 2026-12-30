<nav class="flex gap-1 overflow-x-auto rounded-2xl bg-white p-1 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10" aria-label="{{ __('Sales') }}">
    @foreach ([
        ['admin.sales', 'sales.view', 'bi-receipt', __('Sales')],
        ['admin.customer-dues', 'customer-dues.view', 'bi-clock-history', __('Dues')],
        ['admin.customer-payments', 'customer-payments.view', 'bi-cash-coin', __('Payments')],
        ['admin.quotations', 'quotations.view', 'bi-file-earmark-text', __('Quotations')],
        ['admin.sale-returns', 'sale-returns.view', 'bi-arrow-counterclockwise', __('Returns')],
    ] as [$route, $permission, $icon, $label])
        @if (Route::has($route) && auth()->user()->can($permission))
            <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif
                class="flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold {{ request()->routeIs($route) ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10' }}">
                <i class="bi {{ $icon }}"></i> {{ $label }}
            </a>
        @endif
    @endforeach
</nav>
