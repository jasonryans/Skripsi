@extends('layouts.app')

@section('title', 'Laporan Pertemuan')
@section('page_heading', 'Laporan Pertemuan')
@section('page_subtitle', 'Detail kehadiran per pertemuan lengkap dengan status, waktu hadir, dan confidence score.')

@section('content')
    <section class="panel p-6">
        <div class="flex flex-col gap-2">
            <h2 class="text-xl font-semibold text-stone-900">{{ $pertemuan->topik_firman }}</h2>
            <p class="text-sm text-stone-500">{{ $pertemuan->komsel->nama_komsel }} • {{ $pertemuan->tanggal->translatedFormat('d M Y') }}</p>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <x-metric-card label="Total Hadir" :value="$pertemuan->total_hadir" />
            <x-metric-card label="Total Peserta" :value="$pertemuan->total_peserta" />
            <x-metric-card label="Persentase Kehadiran" :value="number_format($pertemuan->persentase_kehadiran, 1).'%'"/>
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">No</th>
                        <th class="px-6 py-3 font-semibold">Nama Jemaat</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold">Waktu Hadir</th>
                        <th class="px-6 py-3 font-semibold">Confidence</th>
                        <th class="px-6 py-3 font-semibold">Evaluasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($pertemuan->kehadirans as $kehadiran)
                        <tr>
                            <td class="px-6 py-4 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-6 py-4 font-medium text-stone-900">{{ $kehadiran->jemaat->nama }}</td>
                            <td class="px-6 py-4"><x-status-badge :value="$kehadiran->status_kehadiran" /></td>
                            <td class="px-6 py-4 text-stone-600">{{ $kehadiran->waktu_kehadiran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $kehadiran->confidence_score ? number_format($kehadiran->confidence_score, 2) : '-' }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $kehadiran->evaluasi ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-stone-500">Belum ada data kehadiran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
