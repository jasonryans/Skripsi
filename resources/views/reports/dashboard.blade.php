@extends('layouts.app')

@section('title', 'Laporan Kehadiran')
@section('page_heading', 'Laporan Kehadiran')
@section('page_subtitle', 'Evaluasi kehadiran tiap komsel berdasarkan periode yang dipilih.')

@section('content')
    <section class="panel p-4 sm:p-6 print:hidden">
        <form action="{{ route($routeBase.'.reports.dashboard') }}" method="GET" class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="label" for="tanggal_mulai">Tanggal Mulai</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" class="input" value="{{ request('tanggal_mulai') }}">
            </div>
            <div>
                <label class="label" for="tanggal_selesai">Tanggal Selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" class="input" value="{{ request('tanggal_selesai') }}">
                @error('tanggal_selesai')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary">Terapkan</button>
                <a href="{{ route($routeBase.'.reports.dashboard') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">
            Periode: <span class="font-semibold text-stone-900">{{ $periode }}</span>
        </p>
        <div class="flex flex-wrap gap-3 print:hidden">
            <a href="{{ route($routeBase.'.reports.eligibility') }}" class="btn-secondary">Laporan Kehadiran Jemaat →</a>
        </div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-3">
        <x-metric-card label="Total Pertemuan" :value="$summary['total_pertemuan']" />
        <x-metric-card label="Rata-rata Kehadiran" :value="$summary['rata_kehadiran'].'%'" />
        <x-metric-card label="Total Jemaat Terjangkau" :value="$summary['total_jemaat']" />
    </div>

    <section class="panel mt-6 overflow-hidden">
        <div class="border-b border-stone-200 px-6 py-4">
            <h2 class="text-lg font-semibold text-stone-900">Evaluasi Kehadiran Komsel</h2>
            <p class="mt-1 text-sm text-stone-500">Klik komsel untuk melihat tanggal pertemuan dan kehadiran tiap jemaat.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Jumlah Pertemuan</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Pertemuan Terakhir</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Rata-rata Kehadiran</th>
                        <th class="px-3 sm:px-6 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($komselEvaluasi as $komsel)
                        <tr class="transition hover:bg-stone-50">
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">
                                <a href="{{ route($routeBase.'.reports.komsel', $komsel) }}" class="hover:underline">{{ $komsel->nama_komsel }}</a>
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">
                                {{ $komsel->pertemuans_count }}
                                @if ($komsel->pertemuans_count === 0)
                                    <span class="ml-2 inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-800">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">
                                {{ $komsel->pertemuans_max_tanggal ? \Illuminate\Support\Carbon::parse($komsel->pertemuans_max_tanggal)->translatedFormat('d M Y') : '-' }}
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">
                                {{ $komsel->pertemuans_count > 0 ? number_format((float) $komsel->pertemuans_avg_persentase_kehadiran, 1).'%' : '-' }}
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-right">
                                <a href="{{ route($routeBase.'.reports.komsel', $komsel) }}" class="btn-secondary whitespace-nowrap">Lihat detail →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 sm:px-6 py-6 text-center text-stone-500">Belum ada komsel aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
