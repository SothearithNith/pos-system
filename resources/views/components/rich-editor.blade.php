@props(['model', 'placeholder' => ''])
@php
    $tools = [
        ['bold', 'bi-type-bold', __('Bold')],
        ['italic', 'bi-type-italic', __('Italic')],
        ['underline', 'bi-type-underline', __('Underline')],
        ['strikeThrough', 'bi-type-strikethrough', __('Strikethrough')],
        ['insertUnorderedList', 'bi-list-ul', __('Bulleted list')],
        ['insertOrderedList', 'bi-list-ol', __('Numbered list')],
        ['removeFormat', 'bi-eraser', __('Clear formatting')],
    ];
@endphp

<div wire:ignore
    x-data="{
        value: $wire.entangle(@js($model)),
        active: {},
        empty: true,
        init() {
            this.$refs.area.innerHTML = this.value || '';
            this.check();
            this.$watch('value', v => {
                if (v !== this.$refs.area.innerHTML) this.$refs.area.innerHTML = v || '';
                this.check();
            });
        },
        check() {
            this.empty = ! this.$refs.area.textContent.trim() && ! this.$refs.area.querySelector('li');
        },
        sync() {
            this.value = this.$refs.area.innerHTML;
            this.check();
        },
        refresh() {
            if (! this.$refs.area.contains(document.getSelection().anchorNode)) return;
            @js(array_column($tools, 0)).forEach(c => this.active[c] = c !== 'removeFormat' && document.queryCommandState(c));
        },
        run(command) {
            this.$refs.area.focus();
            document.execCommand(command, false, null);
            this.sync();
            this.refresh();
        },
        paste(event) {
            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        },
    }"
    @selectionchange.document="refresh()"
    class="overflow-hidden rounded-xl ring-1 ring-slate-200 focus-within:ring-2 focus-within:ring-indigo-500 dark:ring-white/10">
    <div class="flex flex-wrap gap-0.5 border-b border-slate-100 bg-slate-50 p-1 dark:border-white/10 dark:bg-white/5">
        @foreach ($tools as [$command, $icon, $label])
            <button type="button" @mousedown.prevent @click="run('{{ $command }}')" title="{{ $label }}" aria-label="{{ $label }}"
                :aria-pressed="!! active['{{ $command }}']"
                :class="active['{{ $command }}'] ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-white/10'"
                class="flex h-8 w-8 items-center justify-center rounded-lg"><i class="bi {{ $icon }}"></i></button>
        @endforeach
    </div>
    <div class="relative">
        <span x-show="empty" class="pointer-events-none absolute left-3 top-2 text-sm text-slate-400">{{ $placeholder }}</span>
        <div x-ref="area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $placeholder }}"
            @input="sync()" @paste.prevent="paste($event)" @drop.prevent
            class="max-h-60 min-h-[6rem] overflow-y-auto break-words px-3 py-2 text-sm text-slate-800 outline-none dark:text-slate-100 [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:pl-5"></div>
    </div>
</div>
