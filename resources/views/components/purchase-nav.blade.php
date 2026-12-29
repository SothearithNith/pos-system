@props(['current'])
<nav class="flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
    aria-label="{{ __('Purchasing') }}">
    @foreach (['orders' => ['admin.purchase-orders', __('Purchase orders'), 'bi-bag'], 'receiving' => ['admin.goods-receiving', __('Goods receiving'), 'bi-box-arrow-in-down'], 'dues' => ['admin.supplier-dues', __('Supplier dues'), 'bi-wallet2'], 'payments' => ['admin.supplier-payments', __('Supplier payments'), 'bi-cash-stack']] as $key => [$route, $text, $icon])
        @if (Route::has($route))
            <a href="{{ route($route) }}" wire:navigate x-data="{ going: false }" @click="going = true"
                @if ($current === $key) aria-current="page" @endif
                class="flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold {{ $current === $key ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                <i class="bi {{ $icon }}" x-show="! going"></i>
                <span x-show="going" x-cloak
                    class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                {{ $text }}
            </a>
        @endif
    @endforeach
</nav>
