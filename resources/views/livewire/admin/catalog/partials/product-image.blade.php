{{-- Image (File or URL) --}}
<section class="{{ $card }} space-y-3" x-data="{ drag: false }">
    <div class="flex items-center justify-between gap-2">
        <h2 class="pf-title">{{ __('Product image') }}
        </h2>

        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold dark:bg-white/10">
            <button type="button" wire:click="$set('imageMode', 'upload')"
                class="rounded-md px-2.5 py-1 transition {{ $imageMode === 'upload' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                <i class="bi bi-upload mr-1"></i>{{ __('File') }}
            </button>
            <button type="button" wire:click="$set('imageMode', 'url')"
                class="rounded-md px-2.5 py-1 transition {{ $imageMode === 'url' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                <i class="bi bi-link-45deg mr-1"></i>{{ __('URL') }}
            </button>
        </div>
    </div>

    @if ($imageMode === 'upload')
        <div class="relative aspect-square overflow-hidden rounded-2xl ring-1 transition"
            :class="drag ? 'bg-indigo-50 ring-2 ring-indigo-500 dark:bg-indigo-500/10' :
                'bg-slate-50 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10'"
            @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop="drag = false">

            @if ($image && method_exists($image, 'temporaryUrl'))
                <img src="{{ $image->temporaryUrl() }}" class="h-full w-full object-cover" alt="">
            @elseif ($existingImage)
                <img src="{{ $existingImage }}" class="h-full w-full object-cover" alt="">
            @else
                <div
                    class="flex h-full w-full flex-col items-center justify-center gap-2 border-2 border-dashed border-slate-300 p-4 text-center dark:border-white/15">
                    <span
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-lg text-indigo-500 shadow-sm dark:bg-slate-800">
                        <i class="bi bi-cloud-arrow-up"></i>
                    </span>
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                        {{ __('Drop an image or click') }}</p>
                    <p class="text-[11px] text-slate-400">{{ __('JPG, PNG, WebP · 5 MB') }}</p>
                </div>
            @endif

            <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp"
                class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
            <div wire:loading.flex wire:target="image"
                class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                <i class="bi bi-arrow-repeat animate-spin text-2xl text-indigo-500"></i>
            </div>
        </div>
        @error('image')
            <p class="text-xs text-rose-500">{{ __($message) }}</p>
        @enderror
    @else
        <div class="space-y-3">
            <div
                class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                @if (trim($image_link) !== '')
                    <img src="{{ $image_link }}" class="h-full w-full object-cover" alt=""
                        onerror="this.style.display='none'">
                @else
                    <div
                        class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-center text-slate-400">
                        <i class="bi bi-image text-3xl"></i>
                        <p class="text-xs">{{ __('Paste an image URL below to preview') }}</p>
                    </div>
                @endif
            </div>

            <div>
                <input type="url" wire:model.live.debounce.400ms="image_link"
                    placeholder="https://example.com/product.jpg" aria-label="{{ __('Image URL') }}"
                    class="{{ $input }}">
                @error('image_link')
                    <p class="mt-1 text-xs text-rose-500">{{ __($message) }}</p>
                @enderror
            </div>
        </div>
    @endif

    @if ($existingImage || $image || trim($image_link) !== '')
        <button type="button" wire:click="clearImage"
            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
            <i class="bi bi-trash3"></i> {{ __('Remove image') }}
        </button>
    @endif
</section>
