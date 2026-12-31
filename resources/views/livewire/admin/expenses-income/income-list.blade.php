@php
    $label = 'mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300';
    $err = 'mt-1 text-xs text-rose-500';
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10';
    $overlay = 'fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4';
    $panel =
        'relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl dark:bg-slate-900 dark:ring-1 dark:ring-white/10';
    $close =
        'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white';
    $money = fn($v, $cur) => match ($cur) {
        'KHR' => number_format((float) $v, 0) . ' ៛',
        'USD' => '$' . number_format((float) $v, 2),
        default => number_format((float) $v, 2),
    };
    $flip = fn($cur) => $cur === 'USD' ? 'KHR' : 'USD';
    $badge = [
        'draft' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
        'approved' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $tiles = [
        '' => [__('All incomes'), 'bi-receipt', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15'],
        'draft' => [__('Draft'), 'bi-hourglass-split', $badge['draft']],
        'approved' => [__('Approved'), 'bi-check2-circle', $badge['approved']],
        'cancelled' => [__('Cancelled'), 'bi-x-circle', $badge['cancelled']],
    ];
@endphp

<div class="space-y-5">
    <x-busy target="save,delete,decide" />

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Record and approve your other income.') }}</p>
        <button type="button" wire:click="create" wire:loading.attr="disabled" wire:target="create" class="pf-btn">
            <i class="bi bi-plus-lg"></i> {{ __('New income') }}
        </button>
    </div>

    {{-- Summary cards, also used as status filter --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($tiles as $key => [$text, $icon, $color])
            <button type="button" wire:key="tile-{{ $key ?: 'all' }}"
                wire:click="$set('status', '{{ $key }}')"
                aria-pressed="{{ $status === $key ? 'true' : 'false' }}"
                class="{{ $card }} p-4 text-left transition hover:-translate-y-0.5 hover:shadow-md {{ $status === $key ? '!ring-2 !ring-indigo-500' : '' }}">
                <span class="flex items-center justify-between gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $color }}"><i
                            class="bi {{ $icon }}"></i></span>
                    <span
                        class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ $summary[$key]['qty'] }}</span>
                </span>
                <span class="mt-3 block truncate text-xs font-semibold text-slate-500">{{ $text }}</span>
                <span class="block truncate text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                    {{ $money($summary[$key]['USD'], 'USD') }}</span>
                <span class="block truncate text-xs tabular-nums text-slate-400">≈
                    {{ $money($summary[$key]['KHR'], 'KHR') }}</span>
                @if ($summary[$key]['missing'])
                    <span class="mt-1 block text-xs text-amber-600">{{ $summary[$key]['missing'] }}
                        {{ __('not counted: no rate or account') }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Filters and list in one card --}}
    <div class="{{ $card }}">
        <div class="flex flex-wrap gap-2 border-b border-slate-100 p-3 dark:border-white/10">
            <div class="relative min-w-[12rem] flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search code, reference…') }}" class="pf-input pl-10">
            </div>
            <div class="w-full sm:w-60"><x-date-range from="from" to="to" /></div>
            @if ($isAdmin)
                <div class="w-full sm:w-48"><x-searchable-select wire:model.live="clientFilter" :options="$clients"
                        :placeholder="__('All clients')" /></div>
            @endif
        </div>

        <div wire:loading.class="opacity-60">
            <div
                class="hidden grid-cols-12 gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 md:grid dark:border-white/10 dark:bg-white/[0.03]">
                <span class="col-span-4">{{ __('Income') }}</span>
                <span class="col-span-3">{{ __('Location / Account') }}</span>
                <span class="col-span-2 text-right">{{ __('Amount') }}</span>
                <span class="col-span-1">{{ __('Status') }}</span>
                <span class="col-span-2 text-right">{{ __('Actions') }}</span>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse ($incomes as $e)
                    <div wire:key="exp-{{ $e->id }}"
                        class="grid grid-cols-2 items-center gap-3 px-4 py-4 text-sm hover:bg-slate-50/70 md:grid-cols-12 md:px-5 dark:hover:bg-white/[0.03]">
                        <div class="col-span-2 flex min-w-0 items-center gap-3 md:col-span-4">
                            <div
                                class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                <span
                                    class="text-base font-bold leading-none">{{ $e->income_date?->format('d') }}</span>
                                <span
                                    class="text-[10px] font-semibold uppercase">{{ $e->income_date?->translatedFormat('M y') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-bold text-slate-900 dark:text-white">
                                    {{ $e->name }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    <button type="button" wire:click="show({{ $e->id }})"
                                        class="font-semibold text-indigo-600 hover:underline">{{ $e->income_code }}</button>
                                    @if ($e->attachment)
                                        <i class="bi bi-paperclip"></i>
                                    @endif
                                    {{ $e->reference }}
                                </p>
                                @if ($isAdmin)
                                    <p class="truncate text-xs text-slate-400">{{ db_translation($e->client, 'name') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="min-w-0 md:col-span-3">
                            <p class="truncate text-slate-700 dark:text-slate-200"><i
                                    class="bi bi-wallet2 mr-1 text-slate-400"></i>{{ $e->account?->name ?? '—' }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ db_translation($e->location, 'name') ?? ($e->location?->name ?? '—') }}</p>
                        </div>

                        <div class="text-right tabular-nums md:col-span-2">
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ $money($e->amount, $e->account?->currency) }}</p>
                            @if (($other = $convert($e)) !== null)
                                <p class="text-xs text-slate-400">≈ {{ $money($other, $flip($e->account->currency)) }}
                                </p>
                            @endif
                        </div>

                        <div class="md:col-span-1">
                            <span
                                class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badge[$e->status] ?? '' }}">{{ __(ucfirst($e->status)) }}</span>
                        </div>

                        <div class="flex justify-end gap-1 md:col-span-2">
                            <button type="button" wire:click="show({{ $e->id }})" class="pf-icon-btn"
                                title="{{ __('View') }}"><i class="bi bi-eye"></i></button>
                            @if ($e->status === 'draft')
                                <button type="button" wire:click="askDecide({{ $e->id }}, 'approved')"
                                    class="pf-icon-btn !text-emerald-600" title="{{ __('Approve') }}"><i
                                        class="bi bi-check-lg"></i></button>
                                <button type="button" wire:click="askDecide({{ $e->id }}, 'cancelled')"
                                    class="pf-icon-btn !text-amber-600" title="{{ __('Cancel income') }}"><i
                                        class="bi bi-x-lg"></i></button>
                                <button type="button" wire:click="edit({{ $e->id }})" class="pf-icon-btn"
                                    title="{{ __('Edit') }}"><i class="bi bi-pencil-square"></i></button>
                            @endif
                            @if ($e->status !== 'approved')
                                <button type="button" wire:click="askDelete({{ $e->id }})"
                                    class="pf-icon-btn !text-rose-600" title="{{ __('Delete') }}"><i
                                        class="bi bi-trash3"></i></button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-16 text-center text-slate-500">
                        <i class="bi bi-receipt mb-2 block text-4xl text-slate-300"></i>{{ __('No incomes found') }}
                    </div>
                @endforelse
            </div>

            @if ($incomes->hasPages())
                <div class="border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination :paginator="$incomes" />
                </div>
            @endif
        </div>

    </div>

    {{-- Form modal --}}
    @if ($showForm)
        <div class="{{ $overlay }}" wire:key="form-modal" x-data="{ show: false }" x-init="$nextTick(() => show = true)"
            @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-300 ease-out"
                x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                class="{{ $panel }} sm:max-w-2xl">

                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white"><i
                            class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-receipt' }}"></i></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-bold text-slate-900 dark:text-white">
                            {{ $editingId ? __('Edit income') : __('New income') }}</h2>
                        <p class="text-xs text-slate-500">
                            {{ $editingId ? __('Update income details.') : __('Record a new income.') }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="{{ $close }}"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="grid flex-1 gap-4 overflow-y-auto px-5 py-5 sm:grid-cols-2">
                    @if ($isAdmin && !$editingId)
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}">{{ __('Client') }} <span
                                    class="text-rose-500">*</span></label>
                            <x-searchable-select wire:model.live="client_id" :options="$clients" :placeholder="__('Select client')" />
                            @error('client_id')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="rounded-2xl bg-indigo-50/60 p-4 sm:col-span-2 dark:bg-indigo-500/10">
                        <label for="amount" class="{{ $label }}">{{ __('Amount') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="amount" type="number" step="0.01" min="0.01" inputmode="decimal"
                            wire:model="amount" placeholder="0.00" class="pf-input !text-2xl font-bold tabular-nums">
                        <p class="mt-1 text-xs text-slate-500">{{ __('In the currency of the account you choose.') }}
                        </p>
                        @error('amount')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="name" class="{{ $label }}">{{ __('Name') }} <span
                                class="text-rose-500">*</span></label>
                        <input id="name" type="text" wire:model="name" class="pf-input">
                        @error('name')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    @foreach ([['account_id', __('Account'), $accounts, true], ['location_id', __('Location'), $locations, false]] as [$field, $text, $options, $required])
                        <div wire:key="{{ $field }}-{{ $client_id }}">
                            <label class="{{ $label }}">{{ $text }} @if ($required)
                                    <span class="text-rose-500">*</span>
                                @endif
                            </label>
                            <x-searchable-select wire:model="{{ $field }}" :options="$options"
                                :placeholder="__('Select…')" />
                            @error($field)
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div>
                        <label class="{{ $label }}">{{ __('Date') }} <span
                                class="text-rose-500">*</span></label>
                        <x-date-picker wire:model="income_date" :max="now()->toDateString()" :placeholder="__('Select date')" />
                        @error('income_date')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="reference" class="{{ $label }}">{{ __('Reference') }}</label>
                        <input id="reference" type="text" wire:model="reference" class="pf-input">
                        @error('reference')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                        <textarea id="description" rows="2" wire:model="description" class="pf-input"></textarea>
                        @error('description')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <span class="{{ $label }}">{{ __('Attachment') }}</span>
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 p-3 transition focus-within:ring-4 focus-within:ring-indigo-500/20 hover:border-indigo-500 dark:border-white/15">
                            @if ($attachment && $attachment->isPreviewable() && str_starts_with($attachment->getMimeType(), 'image/'))
                                <img src="{{ $attachment->temporaryUrl() }}" alt=""
                                    class="h-14 w-14 rounded-xl object-cover">
                            @else
                                <span
                                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-2xl text-indigo-600 dark:bg-indigo-500/15"><i
                                        class="bi bi-cloud-arrow-up"></i></span>
                            @endif
                            <span class="min-w-0">
                                <span
                                    class="block truncate text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $attachment ? $attachment->getClientOriginalName() : __('Choose a receipt') }}</span>
                                <span class="block text-xs text-slate-500">JPG, PNG, PDF · 4 MB</span>
                                <span wire:loading wire:target="attachment"
                                    class="text-xs text-indigo-500">{{ __('Uploading…') }}</span>
                            </span>
                            <input type="file" wire:model="attachment" accept=".jpg,.jpeg,.png,.pdf"
                                class="sr-only">
                        </label>
                        @error('attachment')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div
                    class="grid grid-cols-2 gap-2 border-t border-slate-100 px-5 py-4 sm:flex sm:justify-end dark:border-white/10">
                    <button type="button" wire:click="closeModal"
                        class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,attachment"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create income') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- View modal --}}
    @if ($viewing)
        <div class="{{ $overlay }}" wire:key="view-{{ $viewing->id }}" x-data
            @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closeModal"></div>
            <div role="dialog" aria-modal="true" class="{{ $panel }} sm:max-w-md">
                <div
                    class="flex items-center justify-between border-b border-slate-100 px-5 py-3 dark:border-white/10">
                    <h2 class="font-bold text-slate-900 dark:text-white">{{ $viewing->income_code }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="{{ $close }}"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <div class="rounded-2xl bg-slate-50 p-5 text-center dark:bg-white/5">
                        <span
                            class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badge[$viewing->status] ?? '' }}">{{ __(ucfirst($viewing->status)) }}</span>
                        <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">
                            {{ $money($viewing->amount, $viewing->account?->currency) }}</p>
                        @if (($other = $convert($viewing)) !== null)
                            <p class="text-sm text-slate-400">≈
                                {{ $money($other, $flip($viewing->account->currency)) }}</p>
                        @endif
                        <p class="mt-1 text-sm font-semibold text-slate-600 dark:text-slate-300">
                            {{ $viewing->name }}</p>
                    </div>

                    <dl class="divide-y divide-slate-100 text-sm dark:divide-white/10">
                        @foreach ([[__('Date'), $viewing->income_date?->format('d M Y')], [__('Client'), db_translation($viewing->client, 'name')], [__('Location'), db_translation($viewing->location, 'name') ?? $viewing->location?->name], [__('Account'), $viewing->account?->name], [__('Reference'), $viewing->reference], [__('Description'), $viewing->description], [__('Created by'), $viewing->creator?->name ?? $viewing->creator?->username], [__('Approved by'), $viewing->approver?->name ?? $viewing->approver?->username]] as [$term, $value])
                            @if ($value)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">{{ $term }}</dt>
                                    <dd class="text-right font-semibold text-slate-900 dark:text-white">
                                        {{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>

                    @if ($viewing->attachment)
                        <a href="{{ $uploader->url($viewing->attachment) }}" target="_blank"
                            class="block rounded-2xl p-3 text-center text-sm font-semibold text-indigo-600 ring-1 ring-slate-200 dark:ring-white/10">
                            @if (preg_match('/\.(jpe?g|png)$/i', $viewing->attachment))
                                <img src="{{ $uploader->url($viewing->attachment) }}" alt="{{ __('Attachment') }}"
                                    class="mb-2 max-h-56 w-full rounded-xl object-contain">
                            @endif
                            <i class="bi bi-box-arrow-up-right"></i> {{ __('Open attachment') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
