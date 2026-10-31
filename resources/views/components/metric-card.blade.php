@props([
    'label',
    'value',
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'panel p-6']) }}>
    <p class="text-sm font-medium text-stone-500">{{ $label }}</p>
    <p class="mt-3 text-3xl font-semibold tracking-tight text-stone-900">{{ $value }}</p>
    @if ($hint)
        <p class="mt-2 text-sm text-stone-500">{{ $hint }}</p>
    @endif
</div>
