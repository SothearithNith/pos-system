{{-- Full logo preview (lightbox) --}}
<div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null"
    @click="preview = null"
    class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm"
    role="dialog" aria-modal="true">
    <figure class="relative max-w-3xl" @click.stop>
        <img :src="preview?.src" :alt="preview?.name"
            class="max-h-[78vh] w-auto max-w-full rounded-2xl bg-white object-contain shadow-2xl ring-1 ring-white/20">
        <figcaption class="mt-3 text-center text-sm font-semibold text-white" x-text="preview?.name"></figcaption>
        <button type="button" @click="preview = null" aria-label="{{ __('Close') }}"
            class="absolute -right-3 -top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-700 shadow-lg transition hover:bg-slate-900 hover:text-white">
            <i class="bi bi-x-lg"></i>
        </button>
    </figure>
</div>
