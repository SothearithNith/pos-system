@php
    $spinner =
        'inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent align-[-2px]';
    $total = $activeCount + $inactiveCount;
    // [label, value, icon, color, status]
    $tiles = [
        [__('All categories'), $total, 'bi-tags', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15', ''],
        [
            __('Active'),
            $activeCount,
            'bi-check2-circle',
            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15',
            'active',
        ],
        [
            __('Inactive'),
            $inactiveCount,
            'bi-pause-circle',
            'bg-amber-50 text-amber-600 dark:bg-amber-500/15',
            'inactive',
        ],
    ];
    $label = 'mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-300';
    $err = 'mt-1 text-xs text-rose-500';
    $input = 'pf-input';
@endphp

<div class="space-y-5">
    <x-busy target="save,delete,toggle" />

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            {{ __('Group your expenses so reports are easy to read.') }}</p>
        <button type="button" wire:click="create" wire:loading.attr="disabled" wire:target="create" class="pf-btn">
            <i class="bi bi-plus-lg" wire:loading.remove wire:target="create"></i><span wire:loading wire:target="create"
                class="{{ $spinner }}"></span> {{ __('New category') }}
        </button>
    </div>

    <div
        class="grid grid-cols-1 gap-px overflow-hidden rounded-2xl bg-slate-200/70 ring-1 ring-slate-200/70 sm:grid-cols-3 dark:bg-white/10 dark:ring-white/10">
        @foreach ($tiles as [$text, $value, $icon, $color, $filter])
            <button type="button" wire:key="tile-{{ $filter ?: 'all' }}"
                wire:click="$set('status', '{{ $filter }}')"
                aria-pressed="{{ $status === $filter ? 'true' : 'false' }}"
                class="flex items-center gap-3 bg-white px-5 py-4 text-left hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $color }}"><i
                        class="bi {{ $icon }}"></i></span>
                <span>
                    <span class="block text-xs text-slate-500">{{ $text }}</span>
                    <span
                        class="block text-xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $value }}</span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
        <div class="flex flex-col gap-2 border-b border-slate-100 p-3 sm:flex-row dark:border-white/10">
            <div class="relative flex-1">
                <i
                    class="bi bi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search categories…') }}" class="pf-input pl-10 pr-10">
                <span wire:loading wire:target="search"
                    class="{{ $spinner }} absolute right-4 top-3 text-indigo-600"></span>
            </div>
            @if ($isAdmin)
                <div class="w-full sm:w-60">
                    <x-searchable-select wire:model.live="clientFilter" :options="$clients" :placeholder="__('All clients')" />
                </div>
            @endif
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60"
            wire:target="search,status,clientFilter,gotoPage,nextPage,previousPage">
            <table class="w-full min-w-[46rem] text-left text-sm">
                <thead
                    class="border-b border-slate-100 bg-slate-50 text-xs font-semibold text-slate-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3">#</th>
                        <th scope="col" class="px-4 py-3">{{ __('Category') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Description') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Client') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($categories as $category)
                        @php $editable = $isAdmin || $category->client_id; @endphp
                        <tr wire:key="cat-{{ $category->id }}" class="hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                            <td class="px-4 py-3 tabular-nums text-slate-400">
                                {{ $categories->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-white/10"><i
                                            class="bi bi-tag"></i></span>
                                    <div>
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $category->name_en }}
                                        </p>
                                        <p class="text-xs text-slate-500">{{ $category->name_kh }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-[16rem] truncate px-4 py-3 text-slate-500">
                                {{ $category->description ?: '—' }}</td>
                            <td class="px-4 py-3 text-indigo-500">
                                {{ $category->client_id ? db_translation($category->client, 'name') ?? '—' : __('Shared with all clients') }}
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" wire:click="toggle({{ $category->id }})"
                                    @disabled(!$editable)
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    {{ $category->is_active ? __('Active') : __('Inactive') }}
                                </button>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    @if ($editable)
                                        <button type="button" wire:click="edit({{ $category->id }})"
                                            class="pf-icon-btn" aria-label="{{ __('Edit') }}"
                                            title="{{ __('Edit') }}"><i class="bi bi-pencil-square"></i></button>
                                        <button type="button" wire:click="askDelete({{ $category->id }})"
                                            class="pf-icon-btn !text-rose-600" aria-label="{{ __('Delete') }}"
                                            title="{{ __('Delete') }}"><i class="bi bi-trash3"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center text-slate-500"><i
                                    class="bi bi-tags mb-2 block text-3xl text-slate-300"></i>{{ __('No categories found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-slate-100 p-4 dark:border-white/10"><x-pill-pagination :paginator="$categories" />
            </div>
        @endif
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-[60] flex items-start justify-center px-3 pt-4 sm:pt-10" wire:key="form-modal"
            x-data="{ show: false }" x-init="$nextTick(() => show = true)" @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>

            <form wire:submit="save" role="dialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-300 ease-out"
                x-transition:enter-start="-translate-y-8 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">

                <div class="h-1.5 shrink-0 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500"></div>

                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-4 dark:border-white/10 dark:from-indigo-500/10 dark:via-slate-900 dark:to-violet-500/10">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25">
                            <i class="bi {{ $editingId ? 'bi-pencil-square' : 'bi-tags' }}"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $editingId ? __('Edit category') : __('New category') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $editingId ? __('Update category details.') : __('Add a new category to organize expenses.') }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-white/80 text-slate-500 ring-1 ring-slate-200 transition hover:rotate-90 hover:bg-rose-50 hover:text-rose-600 dark:bg-white/10 dark:text-slate-300 dark:ring-white/10">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    {{-- Live preview --}}
                    <div
                        class="flex items-center gap-3 rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/50 p-3 dark:border-indigo-400/30 dark:bg-indigo-500/10">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm dark:bg-slate-900"><i
                                class="bi bi-tag-fill"></i></span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900 dark:text-white"
                                x-text="$wire.name_en || @js(__('Category name'))"></p>
                            <p class="truncate text-xs text-slate-500" x-text="$wire.name_kh"></p>
                        </div>
                    </div>

                    @if ($isAdmin)
                        <div>
                            <label class="{{ $label }}">{{ __('Client') }}</label>
                            <x-searchable-select wire:model="formClientId" :options="$clients" :placeholder="__('Shared with all clients')"
                                :disabled="(bool) $editingId" />
                            @if ($editingId)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('The client cannot be changed after creation.') }}</p>
                            @endif
                            @error('formClientId')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name_en" class="{{ $label }}">{{ __('Name (English)') }} <span
                                    class="text-rose-500">*</span></label>
                            <input id="name_en" type="text" wire:model="name_en" class="{{ $input }}"
                                autofocus>
                            @error('name_en')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="name_kh" class="{{ $label }}">{{ __('Name (Khmer)') }}</label>
                            <input id="name_kh" type="text" wire:model="name_kh" class="{{ $input }}">
                            @error('name_kh')
                                <p class="{{ $err }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="description" class="{{ $label }}">{{ __('Description') }}</label>
                        <textarea id="description" rows="3" wire:model="description" class="{{ $input }}"></textarea>
                        @error('description')
                            <p class="{{ $err }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <label
                        class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80 dark:bg-slate-800/60 dark:ring-white/10">
                        <span
                            class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Category is active') }}</span>
                        <input type="checkbox" wire:model="is_active" class="peer sr-only">
                        <span
                            class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:bg-emerald-500 peer-checked:after:left-[1.375rem] peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/30 dark:bg-slate-600"></span>
                    </label>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/50 px-6 py-4 sm:flex-row sm:justify-end dark:border-white/10 dark:bg-white/[0.02]">
                    <button type="button" wire:click="closeModal"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Close') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 disabled:opacity-60">
                        <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="save"></i>
                        <i class="bi bi-check2-circle" wire:loading.remove wire:target="save"></i>
                        {{ $editingId ? __('Save changes') : __('Create category') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" wire:key="delete-modal"
            x-data="{ show: false }" x-init="$nextTick(() => show = true)" @keydown.escape.window="$wire.closeModal()">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" x-show="show" x-transition.opacity></div>
            <div role="alertdialog" aria-modal="true" x-show="show"
                x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="scale-90 opacity-0"
                x-transition:enter-end="scale-100 opacity-100"
                class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10">
                <span
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-xl text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><i
                        class="bi bi-exclamation-triangle"></i></span>
                <h3 class="mt-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Delete this category?') }}
                </h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('It will be removed from your list.') }}</p>
                <div class="mt-5 flex gap-2">
                    <button type="button" wire:click="closeModal"
                        class="flex-1 rounded-xl bg-slate-100 py-2.5 text-sm font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60">{{ __('Delete') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
