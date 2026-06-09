@props(['value'])

@php
    $palette = match ($value) {
        'aktif', 'hadir', 'Eligible' => 'bg-emerald-100 text-emerald-800',
        'nonaktif', 'alpha', 'Tidak Eligible' => 'bg-rose-100 text-rose-800',
        'izin' => 'bg-amber-100 text-amber-800',
        'sakit' => 'bg-sky-100 text-sky-800',
        'admin' => 'bg-stone-900 text-white',
        'pemimpin' => 'bg-[var(--color-brand-100)] text-[var(--color-brand-700)]',
        'sekretaris' => 'bg-indigo-100 text-indigo-800',
        'jemaat' => 'bg-stone-200 text-stone-800',
        default => 'bg-stone-100 text-stone-700',
    };
@endphp

<span class="{{ $palette }} inline-flex rounded-full px-3 py-1 text-xs font-semibold">
    {{ $value }}
</span>
