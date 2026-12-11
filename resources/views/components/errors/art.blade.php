@props(['code'])

@php
    $code = (string) $code;
@endphp

<svg {{ $attributes }} viewBox="0 0 320 220" fill="none" xmlns="http://www.w3.org/2000/svg" role="img"
    aria-label="{{ __('Error') }} {{ $code }}">
    <defs>
        <linearGradient id="art-g" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="currentColor" />
            <stop offset="1" stop-color="currentColor" stop-opacity=".62" />
        </linearGradient>
    </defs>

    {{-- shared backdrop --}}
    <circle cx="160" cy="108" r="92" fill="currentColor" opacity=".07" />
    <circle cx="160" cy="108" r="64" fill="currentColor" opacity=".08" />
    <ellipse cx="160" cy="200" rx="64" ry="7" fill="currentColor" opacity=".12" />

    {{-- twinkles --}}
    <circle class="st-twinkle" cx="66" cy="58" r="4" fill="currentColor" />
    <circle class="st-twinkle" cx="258" cy="46" r="3" fill="currentColor" />
    <circle class="st-twinkle" cx="254" cy="170" r="4" fill="currentColor" />
    <circle class="st-twinkle" cx="62" cy="160" r="3" fill="currentColor" />

    @switch($code)
        {{-- ============ 401: padlock + user badge + key ============ --}}
        @case('401')
            <g class="st-float">
                <path d="M134 98V76a26 26 0 0 1 52 0v22" stroke="currentColor" stroke-width="12" stroke-linecap="round" />
                <rect x="112" y="96" width="96" height="76" rx="18" fill="url(#art-g)" />
                <circle cx="160" cy="126" r="10" class="fill-white dark:fill-slate-900" />
                <rect x="155.5" y="130" width="9" height="20" rx="4.5" class="fill-white dark:fill-slate-900" />

                {{-- user badge --}}
                <circle cx="240" cy="64" r="26"
                    class="fill-white stroke-slate-200 dark:fill-slate-900 dark:stroke-white/15" stroke-width="3" />
                <circle cx="240" cy="57" r="8" fill="currentColor" />
                <path d="M224 84a16 13 0 0 1 32 0z" fill="currentColor" />

                {{-- key --}}
                <circle cx="78" cy="138" r="11" class="stroke-slate-300 dark:stroke-slate-500" stroke-width="5" />
                <path d="M89 138h30M108 138v9M117 138v7" class="stroke-slate-300 dark:stroke-slate-500" stroke-width="5"
                    stroke-linecap="round" />
            </g>
        @break

        {{-- ============ 403: shield + forbidden sign ============ --}}
        @case('403')
            <g class="st-float">
                <path d="M160 34l58 21v52c0 36-25 62-58 78-33-16-58-42-58-78V55z" fill="url(#art-g)" />
                <path d="M160 46l46 17v44c0 29-19 50-46 64-27-14-46-35-46-64V63z" fill="currentColor" opacity=".25" />
                <circle cx="160" cy="112" r="27" stroke="white" stroke-width="9" />
                <path d="M141 131l38-38" stroke="white" stroke-width="9" stroke-linecap="round" />
            </g>
        @break

        {{-- ============ 404: document + magnifier ============ --}}
        @case('404')
            <g class="st-float">
                <rect x="92" y="40" width="108" height="140" rx="14"
                    class="fill-white stroke-slate-200 dark:fill-slate-900 dark:stroke-white/15" stroke-width="3" />
                <rect x="108" y="62" width="52" height="9" rx="4.5" fill="currentColor" opacity=".35" />
                <rect x="108" y="82" width="76" height="7" rx="3.5" class="fill-slate-200 dark:fill-white/15" />
                <rect x="108" y="98" width="64" height="7" rx="3.5"
                    class="fill-slate-200 dark:fill-white/15" />
                <rect x="108" y="114" width="72" height="7" rx="3.5"
                    class="fill-slate-200 dark:fill-white/15" />
                <rect x="108" y="130" width="40" height="7" rx="3.5"
                    class="fill-slate-200 dark:fill-white/15" />

                {{-- magnifier --}}
                <path d="M222 160l28 28" stroke="currentColor" stroke-width="12" stroke-linecap="round" />
                <circle cx="200" cy="136" r="36" class="fill-white/90 dark:fill-slate-900/90"
                    stroke="currentColor" stroke-width="9" />
                <text x="200" y="150" text-anchor="middle" font-size="40" font-weight="800" fill="currentColor"
                    font-family="ui-sans-serif, system-ui, sans-serif">?</text>
            </g>
        @break

        {{-- ============ 419: hourglass ============ --}}
        @case('419')
            <g class="st-float">
                <rect x="118" y="34" width="84" height="12" rx="6" fill="currentColor" />
                <rect x="118" y="174" width="84" height="12" rx="6" fill="currentColor" />
                <path d="M128 46h64c0 38-22 50-32 64 10 14 32 26 32 64h-64c0-38 22-50 32-64-10-14-32-26-32-64z"
                    class="fill-white/80 stroke-current dark:fill-slate-900/80" stroke-width="6" stroke-linejoin="round" />
                {{-- sand --}}
                <path d="M142 54h36c-2 18-12 28-18 36-6-8-16-18-18-36z" fill="currentColor" opacity=".55" />
                <path d="M132 172c8-18 18-26 28-26s20 8 28 26z" fill="currentColor" />
                <path d="M160 96v48" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 7" />
            </g>
            {{-- little clock --}}
            <g>
                <circle cx="246" cy="62" r="22"
                    class="fill-white stroke-slate-200 dark:fill-slate-900 dark:stroke-white/15" stroke-width="3" />
                <path d="M246 50v13l9 6" stroke="currentColor" stroke-width="4" stroke-linecap="round"
                    stroke-linejoin="round" />
            </g>
        @break

        {{-- ============ 429: speedometer ============ --}}
        @case('429')
            <g class="st-float">
                <path d="M92 156a68 68 0 0 1 136 0" class="stroke-slate-200 dark:stroke-white/15" stroke-width="18"
                    stroke-linecap="round" />
                <path d="M92 156a68 68 0 0 1 120-44" stroke="url(#art-g)" stroke-width="18" stroke-linecap="round" />
                {{-- ticks --}}
                <path d="M104 156h-8M110 120l-6-4M132 98l-4-7M160 90v-8M188 98l4-7"
                    class="stroke-slate-300 dark:stroke-slate-500" stroke-width="4" stroke-linecap="round" />
                {{-- needle --}}
                <path d="M160 156l40-34" class="stroke-slate-700 dark:stroke-white" stroke-width="7"
                    stroke-linecap="round" />
                <circle cx="160" cy="156" r="13" class="fill-slate-700 dark:fill-white" />
                <circle cx="160" cy="156" r="5" fill="currentColor" />
                {{-- speed lines --}}
                <path d="M232 70h28M240 84h24M236 98h20" stroke="currentColor" stroke-width="5" stroke-linecap="round"
                    opacity=".45" />
                <rect x="124" y="178" width="72" height="14" rx="7" fill="currentColor" opacity=".18" />
            </g>
        @break

        {{-- ============ 500: server + warning ============ --}}
        @case('500')
            <g class="st-float">
                @foreach ([46, 90, 134] as $y)
                    <rect x="96" y="{{ $y }}" width="128" height="36" rx="11"
                        class="fill-white stroke-slate-200 dark:fill-slate-900 dark:stroke-white/15" stroke-width="3" />
                    <circle cx="116" cy="{{ $y + 18 }}" r="5" fill="currentColor" />
                    <circle cx="132" cy="{{ $y + 18 }}" r="5" class="fill-slate-200 dark:fill-white/20" />
                    <rect x="158" y="{{ $y + 14 }}" width="48" height="8" rx="4"
                        class="fill-slate-200 dark:fill-white/15" />
                @endforeach

                {{-- warning --}}
                <path d="M232 52l30 52H202z" fill="url(#art-g)" stroke-linejoin="round" />
                <path d="M232 52l30 52H202z" stroke="currentColor" stroke-width="8" stroke-linejoin="round"
                    stroke-linecap="round" />
                <rect x="229" y="70" width="6" height="18" rx="3" fill="white" />
                <circle cx="232" cy="96" r="3.5" fill="white" />

                {{-- smoke --}}
                <circle cx="104" cy="32" r="6" fill="currentColor" opacity=".25" />
                <circle cx="116" cy="22" r="4" fill="currentColor" opacity=".18" />
            </g>
        @break

        {{-- ============ 503: gear + wrench ============ --}}
        @case('503')
            <g class="st-float">
                <circle cx="146" cy="108" r="52" stroke="currentColor" stroke-width="14"
                    stroke-dasharray="9 5.1" opacity=".55" />
                <circle cx="146" cy="108" r="44" fill="url(#art-g)" />
                <circle cx="146" cy="108" r="18" class="fill-white dark:fill-slate-900" />
                <circle cx="146" cy="108" r="7" fill="currentColor" opacity=".5" />

                {{-- wrench --}}
                <g transform="translate(228 138) rotate(40)">
                    <rect x="-7" y="-40" width="14" height="92" rx="7"
                        class="fill-slate-300 dark:fill-slate-500" />
                    <circle cx="0" cy="-46" r="19" class="fill-slate-300 dark:fill-slate-500" />
                    <rect x="-7" y="-70" width="14" height="22" rx="3"
                        class="fill-white dark:fill-slate-900" />
                </g>
            </g>
        @break

        @default
            <g class="st-float">
                <circle cx="160" cy="106" r="46" fill="url(#art-g)" />
                <rect x="154" y="78" width="12" height="34" rx="6" fill="white" />
                <circle cx="160" cy="128" r="6.5" fill="white" />
            </g>
    @endswitch
</svg>
