@props(['decimals' => 2])

@php($binding = ['wire:model', 'x-model', 'x-on:number-input'])

<div x-data="numberInput({{ (int) $decimals }})" x-modelable="value" {{ $attributes->whereStartsWith($binding) }}>
    <input type="text" inputmode="{{ $decimals > 0 ? 'decimal' : 'numeric' }}" autocomplete="off"
        x-bind:value="format(value)" x-on:input="value = type($el); $dispatch('number-input', value)"
        {{ $attributes->whereDoesntStartWith($binding) }}>
</div>
