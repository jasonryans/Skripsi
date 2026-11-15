@extends('layouts.app')

@section('title', 'Detail Pertemuan')
@section('page_heading', $pertemuan->topik_firman)
@section('page_subtitle', 'Ringkasan pertemuan, daftar kehadiran, dan pintasan ke modul absensi maupun laporan.')

@section('content')
    <div class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
        <section class="panel p-4 sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :value="$pertemuan->komsel->nama_komsel" />
                <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-600">{{ $pertemuan->tanggal->translatedFormat('d M Y') }}</span>
            </div>

            <div class="mt-6 grid gap-4 text-sm text-stone-700">
                <div class="flex items-center justify-between">
                    <span>Waktu</span>
                    <span>{{ \Illuminate\Support\Carbon::parse($pertemuan->waktu_mulai)->format('H:i') }} - {{ \Illuminate\Support\Carbon::parse($pertemuan->waktu_selesai)->format('H:i') }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Total Peserta</span>
                    <span>{{ $pertemuan->total_peserta }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Total Hadir</span>
                    <span>{{ $pertemuan->total_hadir }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Persentase</span>
                    <span>{{ number_format($pertemuan->persentase_kehadiran, 1) }}%</span>
                </div>
            </div>

            <div class="mt-6 rounded-3xl bg-stone-50 p-5">
                <p class="text-sm font-semibold text-stone-800">Bahan</p>
                <p class="mt-2 text-sm leading-6 text-stone-600">{{ $pertemuan->bahan ?: 'Belum ada bahan yang diisikan.' }}</p>
                <p class="mt-4 text-sm font-semibold text-stone-800">Catatan</p>
                <p class="mt-2 text-sm leading-6 text-stone-600">{{ $pertemuan->catatan ?: 'Belum ada catatan.' }}</p>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route($routeBase.'.pertemuans.edit', $pertemuan) }}" class="btn-primary">Edit Pertemuan</a>
                <a href="{{ route($routeBase.'.reports.pertemuan', $pertemuan) }}" class="btn-secondary">Lihat Laporan</a>
                @can('take-attendance')
                    <a href="{{ route($routeBase.'.pertemuans.absensi', $pertemuan) }}" class="btn-secondary">Mulai Absensi</a>
                @endcan
            </div>
        </section>

        <div class="space-y-6">
            <section class="panel overflow-hidden">
                <div class="border-b border-stone-200 px-6 py-4">
                    <h2 class="text-lg font-semibold text-stone-900">Daftar Kehadiran</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-stone-50 text-left text-stone-500">
                            <tr>
                                <th class="px-3 sm:px-6 py-3 font-semibold">Nama</th>
                                <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                                <th class="px-3 sm:px-6 py-3 font-semibold">Waktu Hadir</th>
                                <th class="px-3 sm:px-6 py-3 font-semibold">Confidence</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($pertemuan->kehadirans as $kehadiran)
                                <tr>
                                    <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">{{ $kehadiran->jemaat->nama }}</td>
                                    <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$kehadiran->status_kehadiran" /></td>
                                    <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->waktu_kehadiran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->confidence_score ? number_format($kehadiran->confidence_score, 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 sm:px-6 py-6 text-center text-stone-500">Belum ada data kehadiran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-200 px-6 py-4">
                    <h2 class="text-lg font-semibold text-stone-900">Wajah Tidak Dikenali</h2>
                    @can('manage-pertemuan')
                        <a href="{{ route($routeBase.'.pertemuans.unknown-faces', $pertemuan) }}" class="text-sm font-semibold text-[var(--color-accent-700)]">Kelola tamu</a>
                    @endcan
                </div>
                <div class="grid gap-4 p-6 md:grid-cols-2">
                    @forelse ($pertemuan->unknownFaces->take(4) as $unknownFace)
                        <div class="rounded-3xl border border-stone-200 p-4">
                            <p class="text-sm font-semibold text-stone-900">Tamu {{ $loop->iteration }}</p>
                            <!-- <p class="mt-2 break-all text-xs text-stone-500">{{ $unknownFace->image_path }}</p> -->
                            <p class="mt-2 text-sm text-stone-600">Skor tertinggi: {{ $unknownFace->top_similarity_score ? number_format($unknownFace->top_similarity_score, 2) : '-' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-stone-500">Belum ada wajah tamu pada pertemuan ini.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
