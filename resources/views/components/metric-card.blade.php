@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'default',
])

@php
    $isWarning = $tone === 'warning';
@endphp

<div {{ $attributes->merge(['class' => 'border-l-2 py-1 pl-4 ' . ($isWarning ? 'border-rose-400' : 'border-line-strong')]) }}>
    <p class="text-[13px] font-semibold text-stone-600">{{ $label }}</p>
    <p class="mt-1 text-[28px] font-semibold leading-tight tabular-nums {{ $isWarning ? 'text-rose-700' : 'text-stone-900' }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-[13px] {{ $isWarning ? 'font-semibold text-rose-700' : 'text-stone-600' }}">{{ $hint }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
