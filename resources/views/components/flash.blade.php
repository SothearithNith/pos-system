@php
    $flash = collect(['success', 'error', 'warning', 'info'])
        ->filter(fn($type) => session()->has($type))
        ->map(fn($type) => ['type' => $type, 'message' => session($type)])
        ->values();
@endphp

@if ($flash->isNotEmpty())
    <div id="flash-data" data-flash="{{ $flash->toJson() }}" hidden></div>
@endif
