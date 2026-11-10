@extends('layouts.app')

@section('title', 'Laporan Jemaat')
@section('page_heading', 'Laporan Kehadiran Jemaat')
@section('page_subtitle', 'Riwayat kehadiran per jemaat beserta ringkasan overall dan 16 pertemuan terakhir.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-stone-900">{{ $jemaat->nama }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $jemaat->komsels->pluck('nama_komsel')->implode(', ') }}</p>
            </div>
            <div class="flex gap-3">
                <x-status-badge :value="$recent['eligible'] ? 'Aktif' : 'Kurang Aktif'" />
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-metric-card label="Persentase Overall" :value="$overall['persentase'].'%'" />
            <x-metric-card label="Persentase 16 Pertemuan Terakhir" :value="$recent['persentase'].'%'" />
            <x-metric-card label="Total Hadir" :value="$overall['hadir']" />
            <x-metric-card label="Total Alpha" :value="$overall['alpha']" />
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">No</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Topik Firman</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Waktu Hadir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($jemaat->kehadirans as $kehadiran)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->pertemuan->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">{{ $kehadiran->pertemuan->topik_firman }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->pertemuan->komsel->nama_komsel }}</td>
                            <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$kehadiran->status_kehadiran" /></td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->waktu_kehadiran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada riwayat kehadiran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
