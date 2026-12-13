@php
    $s = $viewing;
    $sm = $statusMeta[$s->status] ?? [$s->status, $chip, 'bg-slate-400'];
    $heading = 'mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $box =
        'divide-y divide-slate-100 rounded-2xl text-sm ring-1 ring-slate-200/70 dark:divide-white/5 dark:ring-white/10';
    $movements = $s->stockMovements();
@endphp

<div class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm dark:bg-black/70"></div>

    <div role="dialog" aria-modal="true"
        class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10 sm:rounded-3xl">

        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4 dark:border-white/10">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-mono text-base font-bold text-slate-900 dark:text-white">{{ $s->invoice_no }}</h2>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $sm[1] }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $sm[2] }}"></span>{{ $sm[0] }}
                    </span>
                </div>
                <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                    {{ $s->customer?->name_en ?? __('Walk-in') }} · {{ $cashierNames[$s->created_by] ?? '—' }} ·
                    {{ $dt($s->sold_at)?->format('d M Y, H:i') }}
                </p>
            </div>
            <button type="button" wire:click="closeView" aria-label="{{ __('Close') }}"
                class="{{ $iconBtn }}"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="space-y-6 overflow-y-auto px-6 py-5">
            <div>
                <h3 class="{{ $heading }}">{{ __('Items') }}</h3>
                <div class="{{ $box }}">
                    @foreach ($s->items as $item)
                        <div wire:key="detail-item-{{ $item->id }}"
                            class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-800 dark:text-slate-100">
                                    {{ $item->product_name_en }} · {{ $item->variant_name_en }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $item->sku }} · {{ $item->quantity }} ×
                                    {{ $money($item->unit_price, $s->currency) }}
                                    @if ($item->discount_amount > 0)
                                        · −{{ $money($item->discount_amount, $s->currency) }}
                                    @endif
                                </p>
                            </div>
                            <b
                                class="tabular-nums text-slate-900 dark:text-white">{{ $money($item->line_total, $s->currency) }}</b>
                        </div>
                    @endforeach
                </div>
            </div>

            <dl class="{{ $box }}">
                <div class="flex justify-between px-4 py-2.5">
                    <dt class="text-slate-500">{{ __('Subtotal') }}</dt>
                    <dd class="tabular-nums text-slate-900 dark:text-white">{{ $money($s->subtotal, $s->currency) }}
                    </dd>
                </div>
                @if ($s->discount_amount > 0)
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-slate-500">{{ __('Discount') }} ({{ __($s->discount_source) }})</dt>
                        <dd class="tabular-nums text-emerald-600">−{{ $money($s->discount_amount, $s->currency) }}</dd>
                    </div>
                @endif
                @if ($s->tax_amount > 0)
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-slate-500">{{ __('Tax') }}</dt>
                        <dd class="tabular-nums text-slate-900 dark:text-white">
                            {{ $money($s->tax_amount, $s->currency) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between bg-indigo-50/50 px-4 py-2.5 dark:bg-indigo-500/5">
                    <dt class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Total') }}</dt>
                    <dd class="font-bold tabular-nums text-slate-900 dark:text-white">
                        {{ $money($s->total, $s->currency) }}</dd>
                </div>
                @if ($s->status !== 'hold')
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-slate-500">{{ __('Paid') }}</dt>
                        <dd class="tabular-nums text-slate-900 dark:text-white">
                            {{ $money($s->paid_amount, $s->currency) }}</dd>
                    </div>
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-slate-500">{{ __('Change') }}</dt>
                        <dd class="tabular-nums text-slate-900 dark:text-white">
                            {{ $money($s->change_amount, $s->currency) }}</dd>
                    </div>
                @endif
            </dl>

            @if ($s->payments->isNotEmpty())
                <div>
                    <h3 class="{{ $heading }}">{{ __('Payments') }}</h3>
                    <div class="{{ $box }}">
                        @foreach ($s->payments as $p)
                            <div class="flex justify-between gap-3 px-4 py-2.5">
                                <span
                                    class="text-slate-700 dark:text-slate-200">{{ $p->paymentMethod?->name_en ?? '—' }}
                                    <span class="text-xs text-slate-400">{{ $p->reference_no }}</span></span>
                                <b
                                    class="tabular-nums text-slate-900 dark:text-white">{{ $money($p->amount, $p->currency) }}</b>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($movements->isNotEmpty())
                <div>
                    <h3 class="{{ $heading }}">{{ __('Stock movements') }}</h3>
                    <div class="{{ $box }}">
                        @foreach ($movements as $m)
                            <div
                                class="flex justify-between gap-3 px-4 py-2 text-xs text-slate-500 dark:text-slate-400">
                                <span>{{ $m->note }}</span>
                                <span class="font-semibold">{{ \Illuminate\Support\Str::headline($m->type) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($s->note)
                <div
                    class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:text-slate-300 dark:ring-white/10">
                    {{ $s->note }}</div>
            @endif

            @if ($s->status === 'void')
                <div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                    {{ __('Voided') }} {{ $dt($s->voided_at)?->format('d M Y, H:i') }}: {{ $s->void_reason }}
                </div>
            @endif

            @if ($canOperate && $s->status === 'hold')
                @include('livewire.admin.sale.partials.payment-rows', [
                    'due' => (float) $s->total,
                    'dueCurrency' => $s->currency,
                    'dueRate' => (float) $s->exchange_rate,
                ])
            @endif

            @if ($canOperate && $s->status === 'completed')
                <div x-data="{ open: @js($errors->has('reason')) }">
                    <button type="button" @click="open = !open"
                        class="text-sm font-semibold text-rose-600 dark:text-rose-300">
                        <i class="bi bi-x-octagon"></i> {{ __('Void this sale') }}
                    </button>
                    <div x-show="open" x-cloak class="mt-3 space-y-2">
                        <input type="text" wire:model="reason" maxlength="255" placeholder="{{ __('Reason') }}"
                            class="{{ $input }}">
                        @error('reason')
                            <p class="text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        <button type="button" wire:click="voidSale"
                            wire:confirm="{{ __('Void this sale? Stock will be returned.') }}"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">{{ __('Confirm void') }}</button>
                    </div>
                </div>
            @endif
        </div>

        <div
            class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10 sm:flex-row sm:justify-end">
            <button type="button" wire:click="closeView" class="{{ $soft }}">{{ __('Close') }}</button>
            @if ($canOperate && $s->status === 'hold')
                <button type="button" wire:click="edit('{{ $s->id }}')" class="{{ $soft }}"><i
                        class="bi bi-pencil"></i> {{ __('Edit') }}</button>
                <button type="button" wire:click="checkout" wire:loading.attr="disabled"
                    class="{{ $primary }}">{{ __('Complete sale') }}</button>
            @endif
        </div>
    </div>
</div>
