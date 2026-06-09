@extends('layouts.app')

@section('title', 'Dashboard Jemaat')
@section('page_heading', 'Dashboard Jemaat')
@section('page_subtitle', 'Lihat riwayat kehadiran, persentase 4 bulan terakhir, dan agenda pertemuan mendatang.')

@section('content')
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <x-metric-card label="Persentase Kehadiran" :value="$fourMonths['persentase'].'%'" hint="Jumlah status hadir dari seluruh riwayat" />
        <x-metric-card label="Total Pertemuan Diikuti" :value="$overall['hadir']" hint="Jumlah status hadir dari seluruh riwayat" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Riwayat Kehadiran Terbaru</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($recentAttendances as $attendance)
                    <div class="px-6 py-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="font-medium text-stone-900">{{ $attendance->pertemuan->topik_firman }}</p>
                                <p class="mt-1 text-sm text-stone-500">{{ $attendance->pertemuan->komsel->nama_komsel }} • {{ $attendance->pertemuan->tanggal->translatedFormat('d M Y') }}</p>
                            </div>
                            <x-status-badge :value="$attendance->status_kehadiran" />
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-stone-500">Belum ada riwayat kehadiran.</p>
                @endforelse
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Pertemuan Mendatang</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($upcomingPertemuans as $pertemuan)
                    <div class="px-6 py-4">
                        <p class="font-medium text-stone-900">{{ $pertemuan->topik_firman }}</p>
                        <p class="mt-1 text-sm text-stone-500">{{ $pertemuan->komsel->nama_komsel }} • {{ $pertemuan->tanggal->translatedFormat('l, d M Y') }} • {{ \Illuminate\Support\Carbon::parse($pertemuan->waktu_mulai)->format('H:i') }}</p>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-stone-500">Belum ada jadwal pertemuan berikutnya.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
