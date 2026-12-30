@php
    use Illuminate\Support\Carbon;
    use App\Support\Money;

    $canOperate = (bool) $this->scopedClientId;
    $money = fn($v, $c = null) => Money::format($v, $c ?? $sale->currency, $symbol);
    $date = fn($v) => $v ? Carbon::parse($v)->format('d M Y, H:i') : '—';
    $canTakePayment = $canOperate && ($sale->status === 'hold' || ($sale->status === 'completed' && $remainingDue > 0));
    // the due is collected at today's rate, the sale keeps its own rate
    $dueRate = $this->khrRate ?: $sale->exchange_rate;
    $lastRate = (float) $sale->payments->last()?->exchange_rate;
    $split = Money::splitChange((float) $sale->change_amount, $sale->currency, $lastRate > 1 ? $lastRate : 0);
    // prefer what the cashier really handed back
    $givenUsd = (float) $sale->payments->sum('change_usd');
    $givenKhr = (float) $sale->payments->sum('change_khr');
    if ($givenUsd > 0 || $givenKhr > 0) {
        $split = ['usd' => $givenUsd, 'khr' => $givenKhr];
    }

    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $head =
        'border-b border-slate-100 px-5 py-3.5 text-sm font-bold text-slate-900 dark:border-white/10 dark:text-white';
    $input =
        'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800/60 dark:text-white dark:ring-white/10';
    $primary =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50';
    $soft =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15';

    [$statusText, $statusClass, $statusIcon] = match ($sale->status) {
        'completed' => [
            __('Completed'),
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
            'bi-check-circle-fill',
        ],
        'hold' => [
            __('On hold'),
            'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
            'bi-pause-circle-fill',
        ],
        default => [__('Void'), 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300', 'bi-x-circle-fill'],
    };
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    @include('livewire.admin.sale.partials.loading')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sales') }}" wire:navigate
                class="flex h-10 w-10 items-center justify-center {{ $card }} text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300"><i
                    class="bi bi-arrow-left"></i></a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-lg font-bold text-slate-900 dark:text-white">{{ $sale->invoice_no }}</h1>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}"><i
                            class="bi {{ $statusIcon }}"></i> {{ $statusText }}</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $date($sale->sold_at) }} ·
                    {{ $cashier ?? '—' }}</p>
            </div>
        </div>

        @if ($canOperate)
            <div class="flex gap-2">
                @if ($sale->status === 'hold')
                    <button type="button" wire:click="askDelete" class="{{ $soft }} !text-rose-600"><i
                            class="bi bi-trash"></i> {{ __('Delete') }}</button>
                    <a href="{{ route('admin.sales.edit', $sale->id) }}" wire:navigate class="{{ $soft }}"><i
                            class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                @endif
                @if ($sale->status === 'completed' && auth()->user()->can('sale-returns.view'))
                    <a href="{{ route('admin.sale-returns', ['invoice' => $sale->invoice_no]) }}" wire:navigate
                        class="{{ $soft }}"><i class="bi bi-arrow-counterclockwise"></i>
                        {{ __('Return items') }}</a>
                @endif
                <a href="{{ route('admin.sales.create') }}" wire:navigate class="{{ $primary }}"><i
                        class="bi bi-plus-lg"></i> {{ __('New sale') }}</a>
            </div>
        @endif
    </div>

    @if ($sale->status === 'void')
        <div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
            <b>{{ __('Voided') }} {{ $date($sale->voided_at) }}</b> · {{ $sale->void_reason }}
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="space-y-4">
            <div class="{{ $card }} overflow-hidden">
                <h2 class="{{ $head }}">{{ __('Items') }} ({{ $sale->items->sum('quantity') }})</h2>
                <div class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach ($sale->items as $item)
                        <div wire:key="item-{{ $item->id }}" class="flex items-center gap-4 px-5 py-3.5">
                            @if ($images[$item->variant_id] ?? null)
                                <img src="{{ $images[$item->variant_id] }}" alt=""
                                    class="h-14 w-14 shrink-0 rounded-xl object-cover">
                            @else
                                <span
                                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-300 dark:bg-white/5"><i
                                        class="bi bi-image"></i></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                    {{ db_translation($item, 'product_name') }}</p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ db_translation($item, 'variant_name') }} · <span
                                        class="font-mono">{{ $item->sku }}</span></p>
                                <p class="text-xs text-slate-400 dark:text-slate-500">
                                    {{ $item->quantity }} × {{ $money($item->unit_price) }}
                                    @if ($item->discount_amount > 0)
                                        <span
                                            class="text-emerald-600 dark:text-emerald-400">−{{ $money($item->discount_amount) }}</span>
                                    @endif
                                </p>
                            </div>
                            <x-dual-money :usd="$item->line_total" :rate="$sale->exchange_rate" :currency="$sale->currency"
                                class="text-slate-900 dark:text-white" />
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($sale->payments->isNotEmpty())
                <div class="{{ $card }} overflow-hidden">
                    <h2 class="{{ $head }}">{{ __('Payment History') }}</h2>
                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($sale->payments as $p)
                            <div wire:key="paid-{{ $p->id }}"
                                class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                <span class="text-slate-700 dark:text-slate-200">
                                    <i
                                        class="bi {{ $p->paymentMethod?->is_cash ? 'bi-cash-stack' : 'bi-qr-code' }} mr-2 text-indigo-500"></i>
                                    {{ db_translation($p->paymentMethod, 'name') ?? '—' }}
                                    <span
                                        class="ml-1 text-xs text-slate-400 dark:text-slate-500">{{ $p->reference_no }}</span>
                                    @if ($p->currency === 'KHR' && $p->exchange_rate > 1)
                                        <span class="ml-1 text-xs text-emerald-600 dark:text-emerald-400">$1 =
                                            {{ number_format($p->exchange_rate) }}៛</span>
                                    @endif
                                </span>
                                <b
                                    class="tabular-nums text-slate-900 dark:text-white">{{ $money($p->amount, $p->currency) }}</b>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($movements->isNotEmpty())
                <div x-data="{ open: false }" class="{{ $card }} overflow-hidden">
                    <button type="button" @click="open = !open"
                        class="flex w-full items-center justify-between px-5 py-3.5 text-sm font-bold text-slate-900 dark:text-white">
                        {{ __('Stock movements') }} ({{ $movements->count() }}) <i class="bi bi-chevron-down"></i>
                    </button>
                    <div x-show="open" x-cloak
                        class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-white/5 dark:border-white/10">
                        @foreach ($movements as $m)
                            <div
                                class="flex justify-between gap-3 px-5 py-2.5 text-xs text-slate-500 dark:text-slate-400">
                                <span>{{ $m->note }}</span>
                                <b>{{ \Illuminate\Support\Str::headline($m->type) }}</b>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-4 lg:sticky lg:top-4">
            <div class="{{ $card }} space-y-3 p-5">
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i
                            class="bi bi-person"></i></span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                            {{ db_translation($sale->customer, 'name') ?? __('Walk-in') }}</p>
                        <p class="text-xs text-slate-400 dark:text-slate-500">{{ $sale->customer?->phone }}</p>
                    </div>
                </div>

                <dl
                    class="space-y-2 border-t border-dashed border-slate-200 pt-3 text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                    <div class="flex justify-between">
                        <dt>{{ __('Subtotal') }}</dt>
                        <dd class="tabular-nums">{{ $money($sale->subtotal) }}</dd>
                    </div>
                    @if ($sale->discount_amount > 0)
                        <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <dt>{{ __('Discount') }} ({{ __($sale->discount_source) }})</dt>
                            <dd class="tabular-nums">−{{ $money($sale->discount_amount) }}</dd>
                        </div>
                    @endif
                    @if ($sale->tax_amount > 0)
                        <div class="flex justify-between">
                            <dt>{{ $sale->tax_name ?? __('Tax') }}
                                {{ (float) $sale->tax_rate }}%{{ $sale->tax_type === 'inclusive' ? ' (' . __('included') . ')' : '' }}
                            </dt>
                            <dd class="tabular-nums">{{ $money($sale->tax_amount) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-start justify-between text-slate-900 dark:text-white">
                        <dt class="font-semibold">{{ __('Total') }}</dt>
                        <dd><x-dual-money :usd="$sale->total" :rate="$sale->exchange_rate" :currency="$sale->currency" size="text-2xl" /></dd>
                    </div>
                    @if ($sale->currency === 'USD' && $sale->exchange_rate > 1)
                        <p class="text-right text-xs">$1 = {{ number_format($sale->exchange_rate) }}៛</p>
                    @endif
                    <div class="flex items-start justify-between">
                        <dt>{{ __('Paid so far') }}</dt>
                        <dd><x-dual-money :usd="$sale->paid_amount" :rate="$sale->exchange_rate" :currency="$sale->currency" /></dd>
                    </div>
                    @if ($remainingDue > 0)
                        <div class="flex items-start justify-between font-semibold text-amber-600 dark:text-amber-400">
                            <dt>{{ __('Remaining Due') }}</dt>
                            <dd><x-dual-money :usd="$remainingDue" :rate="$dueRate" :currency="$sale->currency" /></dd>
                        </div>
                    @elseif ($sale->change_amount > 0)
                        <div class="flex justify-between">
                            <dt>{{ __('Change') }}</dt>
                            <dd class="text-right tabular-nums">
                                {{ $money($sale->change_amount) }}
                                @if ($split['khr'] > 0)
                                    <span
                                        class="block text-xs text-emerald-600 dark:text-emerald-400">${{ $split['usd'] }}
                                        + {{ number_format($split['khr']) }}៛</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($sale->note)
                    <p
                        class="rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:bg-white/[0.04] dark:text-slate-300">
                        {{ $sale->note }}</p>
                @endif
            </div>

            @if ($canTakePayment)
                <div class="{{ $card }} space-y-4 p-5">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ $sale->status === 'hold' ? __('Complete Held Sale') : __('Collect Remaining Due') }}</h2>
                    @include('livewire.admin.sale.partials.payment-rows', ['compact' => true])
                    <button type="button" wire:click="checkout" wire:loading.attr="disabled"
                        @disabled($remainingDue > 0 && $summary['paid'] <= 0) class="{{ $primary }} w-full">
                        {{ $sale->status === 'hold' ? __('Complete sale') : __('Record payment') }}
                        <span wire:loading wire:target="checkout"
                            class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]"></span>
                    </button>
                </div>
            @endif

            @if ($canOperate && $sale->status === 'completed')
                <div x-data="{ open: @js($errors->has('reason')) }" class="{{ $card }} p-4">
                    <button type="button" @click="open = !open"
                        class="w-full text-sm font-semibold text-rose-600 dark:text-rose-300"><i
                            class="bi bi-x-octagon"></i> {{ __('Void this sale') }}</button>
                    <div x-show="open" x-cloak class="mt-3 space-y-2">
                        <input type="text" wire:model="reason" maxlength="255" placeholder="{{ __('Reason') }}"
                            class="{{ $input }}">
                        @error('reason')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        <button type="button" wire:click="askVoid" wire:loading.attr="disabled"
                            class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">{{ __('Confirm void') }}</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
