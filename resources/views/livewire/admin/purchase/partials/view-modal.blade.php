@php
    $owes = (float) $c->total - (float) $c->paid_amount;
    $paidPercent = (float) $c->total > 0 ? min(100, round(((float) $c->paid_amount / (float) $c->total) * 100)) : 0;
    $card = 'rounded-2xl bg-slate-50 p-3 dark:bg-white/5';
    $isImage = fn($path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp']);
    $fileCard =
        'flex items-center gap-3 rounded-xl border border-indigo-500/40 bg-indigo-500/10 p-3 hover:border-indigo-500 hover:bg-indigo-500/20';
@endphp

<x-sheet wire:key="modal-view" width="52rem" icon="bi-receipt" :title="$c->purchase_no" :subtitle="$c->supplier?->name_en . ', ' . $c->location?->name_en">
    <div
        class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-5 pb-5 text-sm text-slate-700 dark:text-slate-200">
        <div class="flex flex-wrap items-center gap-2">
            <span class="{{ $badge . ($tone[$c->status] ?? '') }}">{{ __(ucfirst($c->status)) }}</span>
            <span
                class="{{ $badge . ($tone[$c->payment_status ?? 'unpaid'] ?? $tone['partial']) }}">{{ __(ucfirst($c->payment_status ?? 'unpaid')) }}</span>
            <span class="text-xs text-slate-500">{{ $c->created_at?->format('d M Y') }}</span>
        </div>

        {{-- Supplier invoice --}}
        @if ($c->invoice_file)
            <a href="{{ $this->fileUrl($c->invoice_file) }}" target="_blank" rel="noopener" class="{{ $fileCard }}">
                @if ($isImage($c->invoice_file))
                    <img src="{{ $this->fileUrl($c->invoice_file) }}" alt="" loading="lazy"
                        class="shrink-0 rounded-lg object-cover" style="width: 3.5rem; height: 3.5rem">
                @else
                    <i class="bi bi-file-earmark-pdf shrink-0 text-3xl text-rose-500"></i>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block font-bold text-slate-900 dark:text-white">{{ __('Supplier invoice') }}</span>
                    <span class="block truncate text-xs text-slate-500">
                        {{ $c->supplier_invoice_no ? __('No.') . ' ' . $c->supplier_invoice_no : ($isImage($c->invoice_file) ? __('Photo') : __('PDF file')) }}
                    </span>
                </span>
                <span class="shrink-0 text-xs font-bold text-indigo-600"><i class="bi bi-eye"></i>
                    {{ __('View') }}</span>
            </a>
        @else
            <p class="rounded-xl border border-dashed border-slate-300 p-3 text-xs text-slate-500 dark:border-white/15">
                <i class="bi bi-file-earmark-x"></i> {{ __('No supplier invoice attached') }}
                @if ($c->supplier_invoice_no)
                    ({{ __('No.') }} {{ $c->supplier_invoice_no }})
                @endif
            </p>
        @endif

        <div class="{{ $card }}">
            <div class="grid grid-cols-3 gap-2 text-center">
                @foreach ([[__('Total'), $c->total, 'text-slate-900 dark:text-white'], [__('Paid'), $c->paid_amount, 'text-emerald-600'], [__('Due'), $owes, $owes > 0 ? 'text-rose-600' : 'text-slate-400']] as [$label, $value, $color])
                    <div>
                        <p class="text-xs text-slate-500">{{ $label }}</p>
                        <p class="text-lg font-bold tabular-nums {{ $color }}">
                            {{ $money($value, $c->currency) }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $paidPercent }}%"></div>
            </div>
            @if ((float) $c->discount_amount > 0 || (float) $c->tax_amount > 0)
                <p class="mt-2 text-center text-xs text-slate-500">{{ __('Subtotal') }}
                    {{ $money($c->subtotal, $c->currency) }}, {{ __('Discount') }}
                    {{ $money($c->discount_amount, $c->currency) }}, {{ __('Tax') }}
                    {{ $money($c->tax_amount, $c->currency) }}</p>
            @endif
        </div>

        @php $products = $c->items->groupBy(fn($i) => $i->variant?->product_id ?? 0); @endphp

        @if ($products->count() > 1)
            <div class="flex justify-end gap-3 text-xs font-semibold text-indigo-600">
                <button type="button" @click="$dispatch('po-variants', true)">
                    <i class="bi bi-arrows-expand"></i> {{ __('Expand all') }}</button>
                <button type="button" @click="$dispatch('po-variants', false)">
                    <i class="bi bi-arrows-collapse"></i> {{ __('Collapse all') }}</button>
            </div>
        @endif

        @foreach ($products as $pid => $rows)
            @php $photo = $this->variantImage($rows->first()->variant); @endphp
            <section wire:key="view-p-{{ $pid }}" x-data="{ open: {{ $products->count() <= 3 ? 'true' : 'false' }} }"
                @po-variants.window="open = $event.detail"
                class="rounded-2xl p-3 ring-1 ring-slate-200 dark:ring-white/10">
                <div class="flex items-center gap-3">
                    @if ($photo)
                        <button type="button" @click="preview = @js($photo)"
                            style="width: 3.5rem; height: 3.5rem" class="shrink-0 overflow-hidden rounded-xl"><img
                                src="{{ $photo }}" alt="" class="h-full w-full object-cover"></button>
                    @endif
                    <button type="button" @click="open = ! open" :aria-expanded="open"
                        class="flex min-w-0 flex-1 items-center gap-3 text-left">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-slate-900 dark:text-white">
                                {{ $rows->first()->variant?->product?->name_en ?? '—' }}</span>
                            <span class="block text-xs text-slate-500">{{ $rows->count() }} {{ __('variations') }},
                                {{ $rows->sum('quantity') }} {{ __('units') }}</span>
                        </span>
                        <b class="shrink-0 tabular-nums text-slate-900 dark:text-white">
                            {{ $money($rows->sum('line_total'), $c->currency) }}</b>
                        <i class="bi shrink-0 text-lg text-indigo-500"
                            :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                    </button>
                </div>
                <ul x-show="open" class="mt-3 grid gap-2"
                    style="grid-template-columns: repeat(auto-fill, minmax(6.5rem, 1fr))">
                    @foreach ($rows as $item)
                        <li wire:key="view-{{ $item->id }}" title="{{ $item->variant?->sku }}"
                            class="{{ $card }} text-center tabular-nums">
                            <p class="truncate text-xs text-slate-500">
                                {{ collect([$item->variant?->color?->name_en, $item->variant?->size?->name_en])->filter()->implode(' / ') ?:__('Standard') }}
                            </p>
                            <p class="text-xl font-bold text-slate-900 dark:text-white">{{ $item->quantity }}</p>
                            <p class="text-xs text-slate-500">× {{ $money($item->unit_cost, $c->currency) }}</p>
                            @if (in_array($c->status, ['ordered', 'partial', 'received']))
                                <p
                                    class="text-xs font-semibold {{ $item->received_qty >= $item->quantity ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ __('Received') }} {{ $item->received_qty }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($note = \App\Support\NoteHtml::clean($c->note))
            <div
                class="break-words rounded-2xl bg-amber-50 p-3 dark:bg-amber-500/10 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:pl-5">
                {!! $note !!}</div>
        @endif

        @if ($c->payments->isNotEmpty())
            <h3 class="font-bold text-slate-900 dark:text-white">{{ __('Payments') }} ({{ $c->payments->count() }})
            </h3>
        @endif

        @foreach ($c->payments as $payRow)
            @php $paidOn = $payRow->paid_at ? \Illuminate\Support\Carbon::parse($payRow->paid_at)->format('d M Y') : ''; @endphp
            <div wire:key="vp-{{ $payRow->id }}" class="{{ $card }} space-y-3">
                <div class="flex items-center gap-3">
                    <i class="bi bi-cash-coin text-lg text-emerald-600"></i>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $payRow->paymentMethod?->name_en }}</p>
                        <p class="text-xs text-slate-500">{{ $paidOn }}</p>
                        @if ($payRow->reference_no)
                            <p class="truncate text-xs text-slate-500">{{ __('Reference no.') }}:
                                {{ $payRow->reference_no }}</p>
                        @endif
                    </div>
                    <b class="tabular-nums">{{ $money($payRow->amount, $payRow->currency) }}</b>
                </div>

                @if ($payRow->attachment)
                    <a href="{{ $this->fileUrl($payRow->attachment) }}" target="_blank" rel="noopener"
                        class="{{ $fileCard }}">
                        @if ($isImage($payRow->attachment))
                            <img src="{{ $this->fileUrl($payRow->attachment) }}" alt="" loading="lazy"
                                class="shrink-0 rounded-lg object-cover" style="width: 3.5rem; height: 3.5rem">
                        @else
                            <i class="bi bi-file-earmark-pdf shrink-0 text-3xl text-rose-500"></i>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span
                                class="block font-bold text-slate-900 dark:text-white">{{ __('Payment receipt') }}</span>
                            <span
                                class="block text-xs text-slate-500">{{ $isImage($payRow->attachment) ? __('Photo') : __('PDF file') }}</span>
                        </span>
                        <span class="shrink-0 text-xs font-bold text-indigo-600"><i class="bi bi-eye"></i>
                            {{ __('View') }}</span>
                    </a>
                @else
                    <p class="text-xs text-slate-400"><i class="bi bi-file-earmark-x"></i>
                        {{ __('No receipt attached') }}</p>
                @endif
            </div>
        @endforeach
    </div>

    @if (
        $canWrite &&
            ($c->status === 'draft' ||
                in_array($c->status, ['ordered', 'partial']) ||
                ($c->status === 'received' && $owes > 0)))
        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-white/10">
            @if ($c->status === 'draft')
                <a href="{{ route('admin.purchase-orders.edit', $c->id) }}" wire:navigate class="pf-btn flex-1"><i
                        class="bi bi-pencil-square"></i> {{ __('Edit') }}</a>
            @else
                @if ($owes > 0)
                    <button type="button" wire:click="openPay({{ $c->id }})"
                        class="pf-btn-soft flex-1 ring-1 ring-slate-200 dark:ring-white/10"><i
                            class="bi bi-cash-coin"></i> {{ __('Pay') }}</button>
                @endif
                @if (in_array($c->status, ['ordered', 'partial']))
                    <button type="button" wire:click="openReceive({{ $c->id }})" class="pf-btn flex-1"><i
                            class="bi bi-box-arrow-in-down"></i> {{ __('Receive') }}</button>
                @endif
            @endif
        </div>
    @endif
</x-sheet>
