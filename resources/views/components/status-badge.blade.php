@props(['value'])

@php
    [$palette, $dot] = match ($value) {
        'aktif', 'hadir', 'Aktif', 'Memenuhi syarat' => ['bg-emerald-50 text-emerald-800', 'bg-emerald-600'],
        'nonaktif', 'alpha', 'Kurang Aktif', 'Di bawah syarat' => ['bg-rose-50 text-rose-800', 'bg-rose-600'],
        'izin' => ['bg-amber-50 text-amber-800', 'bg-amber-600'],
        'sakit' => ['bg-sky-50 text-sky-800', 'bg-sky-600'],
        'admin' => ['bg-stone-900 text-white', 'bg-white'],
        'pemimpin' => ['bg-[var(--color-brand-100)] text-[var(--color-brand-700)]', 'bg-[var(--color-brand-500)]'],
        'sekretaris' => ['bg-indigo-50 text-indigo-800', 'bg-indigo-600'],
        'jemaat' => ['bg-stone-100 text-stone-800', 'bg-stone-500'],
        default => ['bg-stone-100 text-stone-700', 'bg-stone-500'],
    };
@endphp

<span class="{{ $palette }} inline-flex w-fit items-center gap-1.5 rounded px-2 py-0.5 text-xs font-semibold">
    <span class="{{ $dot }} h-1.5 w-1.5 rounded-full" aria-hidden="true"></span>
    {{ $value }}
</span>
