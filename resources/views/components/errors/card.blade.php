@props(['code', 'title', 'message', 'tone' => 'indigo', 'retry' => false, 'login' => false])

@php
    // full class names so Tailwind can see them
    // [gradient, shadow, illustration color]
    $tones = [
        'indigo' => ['from-indigo-500 to-violet-600', 'shadow-indigo-500/30', 'text-indigo-500'],
        'rose' => ['from-rose-500 to-pink-600', 'shadow-rose-500/30', 'text-rose-500'],
        'amber' => ['from-amber-500 to-orange-500', 'shadow-amber-500/30', 'text-amber-500'],
        'sky' => ['from-sky-500 to-indigo-500', 'shadow-sky-500/30', 'text-sky-500'],
    ];
    [$grad, $shadow, $artColor] = $tones[$tone] ?? $tones['indigo'];

    $primary = "inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br {$grad} px-5 py-2.5 text-sm font-semibold text-white shadow-md {$shadow} transition hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2";
    $ghost =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-white/5 dark:text-slate-200 dark:ring-white/10 dark:hover:bg-white/10';
@endphp

<style>
    @keyframes st-float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-7px);
        }
    }

    @keyframes st-twinkle {

        0%,
        100% {
            opacity: .15;
        }

        50% {
            opacity: .6;
        }
    }

    .st-float {
        animation: st-float 4.5s ease-in-out infinite;
    }

    .st-twinkle {
        animation: st-twinkle 3s ease-in-out infinite;
    }

    .st-twinkle:nth-of-type(2) {
        animation-delay: .8s;
    }

    .st-twinkle:nth-of-type(3) {
        animation-delay: 1.6s;
    }

    @media (prefers-reduced-motion: reduce) {

        .st-float,
        .st-twinkle {
            animation: none;
        }
    }
</style>

<div class="flex min-h-[70vh] w-full items-center justify-center py-6">
    <section
        class="relative w-full max-w-xl overflow-hidden rounded-3xl bg-white text-center shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

        {{-- illustration --}}
        <div class="bg-gradient-to-b from-slate-50 to-white px-6 pb-2 pt-8 dark:from-white/[0.04] dark:to-transparent">
            <x-errors.art :code="$code" class="mx-auto h-48 w-auto sm:h-56 {{ $artColor }}" />
        </div>

        <div class="px-6 pb-10 pt-2 sm:px-12">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-slate-500 dark:bg-white/10 dark:text-slate-300">
                <span class="h-1.5 w-1.5 rounded-full bg-gradient-to-br {{ $grad }}"></span>
                {{ __('Error') }} {{ $code }}
            </span>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                {{ $title }}</h1>
            <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                {{ $message }}</p>

            <div class="mt-8 flex flex-col-reverse items-center justify-center gap-3 sm:flex-row">
                <button type="button"
                    onclick="history.length > 1 ? history.back() : (location.href = '{{ url('/') }}')"
                    class="{{ $ghost }} w-full sm:w-auto">
                    <i class="bi bi-arrow-left"></i> {{ __('Go back') }}
                </button>

                @if ($retry)
                    <button type="button" onclick="location.reload()" class="{{ $primary }} w-full sm:w-auto">
                        <i class="bi bi-arrow-clockwise"></i> {{ __('Try again') }}
                    </button>
                @elseif ($login && Route::has('login'))
                    <a href="{{ route('login') }}" class="{{ $primary }} w-full sm:w-auto">
                        <i class="bi bi-box-arrow-in-right"></i> {{ __('Sign in') }}
                    </a>
                @else
                    <a href="{{ url('/') }}" class="{{ $primary }} w-full sm:w-auto">
                        <i class="bi bi-house"></i> {{ __('Home') }}
                    </a>
                @endif
            </div>
        </div>
    </section>
</div>
