@php $size = $size ?? 'h-10 w-10 rounded-xl text-sm'; @endphp
@if ($client->logo)
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('r2')->url($client->logo) }}" alt=""
        class="{{ $size }} shrink-0 object-cover ring-1 ring-slate-200 dark:ring-white/10">
@else
    <span
        class="{{ $size }} flex shrink-0 items-center justify-center bg-gradient-to-br from-indigo-500 to-violet-600 font-bold text-white">
        {{ strtoupper(mb_substr($client->name_en, 0, 1)) }}
    </span>
@endif
