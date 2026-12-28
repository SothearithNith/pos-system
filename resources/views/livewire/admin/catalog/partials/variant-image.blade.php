                                {{-- Variant Image (File or URL) --}}
                                <div class="max-w-40 space-y-2.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span
                                            class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Image') }}</span>
                                        <div
                                            class="inline-flex rounded-lg bg-slate-100 p-0.5 text-[11px] font-semibold dark:bg-white/10">
                                            <button type="button" wire:click="$set('v_imageMode', 'upload')"
                                                class="rounded-md px-2 py-0.5 transition {{ $v_imageMode === 'upload' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ __('File') }}
                                            </button>
                                            <button type="button" wire:click="$set('v_imageMode', 'url')"
                                                class="rounded-md px-2 py-0.5 transition {{ $v_imageMode === 'url' ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-800 dark:text-indigo-300' : 'text-slate-500 dark:text-slate-400' }}">
                                                {{ __('URL') }}
                                            </button>
                                        </div>
                                    </div>

                                    @if ($v_imageMode === 'upload')
                                        <div
                                            class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                                            @if ($v_image && method_exists($v_image, 'temporaryUrl'))
                                                <img src="{{ $v_image->temporaryUrl() }}"
                                                    class="h-full w-full object-cover" alt="">
                                            @elseif ($v_existingImage)
                                                <img src="{{ $v_existingImage }}" class="h-full w-full object-cover"
                                                    alt="">
                                            @else
                                                <div
                                                    class="flex h-full w-full flex-col items-center justify-center gap-1 border-2 border-dashed border-slate-300 p-3 text-center dark:border-white/15">
                                                    <i class="bi bi-cloud-arrow-up text-lg text-indigo-500"></i>
                                                    <p class="text-[11px] font-semibold text-slate-500">
                                                        {{ __('Upload') }}</p>
                                                </div>
                                            @endif
                                            <input type="file" wire:model="v_image"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                            <div wire:loading.flex wire:target="v_image"
                                                class="absolute inset-0 items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-slate-900/70">
                                                <i class="bi bi-arrow-repeat animate-spin text-xl text-indigo-500"></i>
                                            </div>
                                        </div>
                                        @error('v_image')
                                            <p class="text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    @else
                                        <div
                                            class="relative aspect-square overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-200 dark:bg-slate-800/60 dark:ring-white/10">
                                            @if (trim($v_image_link) !== '')
                                                <img src="{{ $v_image_link }}" class="h-full w-full object-cover"
                                                    alt="" onerror="this.style.display='none'">
                                            @else
                                                <div
                                                    class="flex h-full w-full flex-col items-center justify-center gap-1 p-3 text-center text-slate-400">
                                                    <i class="bi bi-image text-xl"></i>
                                                    <p class="text-[10px]">{{ __('Paste URL') }}</p>
                                                </div>
                                            @endif
                                        </div>
                                        <input type="url" wire:model.live.debounce.400ms="v_image_link"
                                            placeholder="https://..." aria-label="{{ __('Variant image URL') }}"
                                            class="{{ $input }} py-1.5 text-xs">
                                        @error('v_image_link')
                                            <p class="text-xs text-rose-500">{{ __($message) }}</p>
                                        @enderror
                                    @endif

                                    @if ($v_existingImage || $v_image || trim($v_image_link) !== '')
                                        <button type="button" wire:click="clearVariantImage"
                                            class="w-full rounded-lg py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                            <i class="bi bi-trash3 mr-1"></i>{{ __('Remove') }}
                                        </button>
                                    @endif
                                </div>

