@props([
    'title',
    'subtitle' => null,
    'close' => 'closeModal',
    'width' => '36rem',
    'icon' => 'bi-bag',
    'image' => null,
])
{{-- Size and corners are inline, so they work even before the CSS is rebuilt --}}
<div x-data @keydown.escape.window="$wire.{{ $close }}()"
    {{ $attributes->class('fixed inset-0 z-[60] flex items-center justify-center p-3') }}>
    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
    <div role="dialog" aria-modal="true" aria-label="{{ $title }}"
        style="max-width: {{ $width }}; max-height: 90vh; max-height: 90dvh; border-radius: 1.5rem"
        class="relative flex w-full flex-col overflow-hidden bg-white shadow-2xl ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/15">
        <header class="flex items-center" style="flex-shrink: 0; gap: 1rem; padding: 1.5rem 1.5rem 1rem">
            @if ($image)
                <img src="{{ $image }}" alt="" style="width: 3rem; height: 3rem"
                    class="shrink-0 rounded-2xl object-cover">
            @else
                <span style="width: 3rem; height: 3rem"
                    class="flex shrink-0 items-center justify-center rounded-2xl bg-indigo-600 text-xl text-white"><i
                        class="bi {{ $icon }}"></i></span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="truncate text-xs text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" wire:click="{{ $close }}" aria-label="{{ __('Close') }}"
                class="pf-icon-btn shrink-0">
                <i class="bi bi-x-lg" wire:loading.remove wire:target="{{ $close }}"></i>
                <span wire:loading wire:target="{{ $close }}"
                    class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
            </button>
        </header>
        {{-- plain CSS, so the layout does not depend on a Tailwind rebuild --}}
        <style>
            .pk-line {
                border-color: rgba(148, 163, 184, .18);
            }

            .pk-soft {
                background: rgba(148, 163, 184, .1);
            }

            .pk-tab {
                display: flex;
                flex-shrink: 0;
                align-items: center;
                gap: .5rem;
                padding: .375rem .875rem .375rem .375rem;
                border-radius: 999px;
                border: 2px solid transparent;
            }

            .pk-tab[aria-selected="true"] {
                border-color: #6366f1;
                background: rgba(99, 102, 241, .14);
            }

            .pk-list {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .75rem;
                padding: .25rem 1.5rem 1.5rem;
            }

            @media (min-width: 768px) {
                .pk-list {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                }
            }

            .pk-all {
                grid-column: 1 / -1;
            }

            .pk-tile {
                display: flex;
                flex-direction: column;
                gap: .625rem;
                padding: .875rem;
                border: 1px solid rgba(148, 163, 184, .18);
                border-radius: 1rem;
            }

            .pk-tile .pk-step {
                justify-content: space-between;
            }

            .pk-row {
                display: flex;
                flex-shrink: 0;
                align-items: center;
                gap: 1rem;
                padding: .75rem 1rem;
                border: 1px solid rgba(148, 163, 184, .18);
                border-radius: 1rem;
            }

            .pk-step {
                display: flex;
                align-items: center;
                border-radius: .75rem;
                background: rgba(148, 163, 184, .12);
            }

            .pk-step button {
                width: 2.5rem;
                height: 2.25rem;
                font-size: 1.125rem;
            }

            .pk-step input {
                width: 3rem;
                height: 2.25rem;
                padding: 0;
                border: 0;
                background: transparent;
                text-align: center;
                font-weight: 700;
                color: inherit;
                appearance: textfield;
                -moz-appearance: textfield;
            }

            .pk-step input::-webkit-inner-spin-button,
            .pk-step input::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }
        </style>
        {{ $slot }}
    </div>
</div>
