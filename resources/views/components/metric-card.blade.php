@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'default',
])

@php
    $isWarning = $tone === 'warning';
@endphp

<div {{ $attributes->merge(['class' => 'panel p-4 sm:p-6' . ($isWarning ? ' border-rose-300 bg-rose-50' : '')]) }}>
    <p class="text-sm font-medium {{ $isWarning ? 'text-rose-700' : 'text-stone-500' }}">{{ $label }}</p>
    <p class="mt-3 text-3xl font-semibold tracking-tight {{ $isWarning ? 'text-rose-700' : 'text-stone-900' }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-2 text-sm {{ $isWarning ? 'font-semibold text-rose-700' : 'text-stone-500' }}">{{ $hint }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
