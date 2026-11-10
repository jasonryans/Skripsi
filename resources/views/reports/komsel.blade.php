@extends('layouts.app')

@section('title', 'Evaluasi Komsel')
@section('page_heading', 'Evaluasi Komsel 16 Pertemuan Terakhir')
@section('page_subtitle', 'Tanggal pertemuan komsel dan kehadiran tiap jemaat dalam satu tampilan.')

@section('content')
    @php
        $statusStyles = [
            'hadir' => ['H', 'bg-emerald-100 text-emerald-800'],
            'izin' => ['I', 'bg-amber-100 text-amber-800'],
            'sakit' => ['S', 'bg-sky-100 text-sky-800'],
            'alpha' => ['A', 'bg-rose-100 text-rose-800'],
        ];
    @endphp

    <section class="panel p-4 sm:p-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-stone-900">{{ $komsel->nama_komsel }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $komsel->wilayah }} • Periode {{ $periode }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route($routeBase.'.reports.dashboard') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-metric-card label="Jumlah Pertemuan" :value="$summary['total_pertemuan']" />
            <x-metric-card label="Rata-rata Kehadiran" :value="$summary['rata_kehadiran'].'%'" />
            <x-metric-card label="Jumlah Anggota" :value="$summary['jumlah_anggota']" />
            <x-metric-card label="Jemaat Aktif" :value="$summary['jumlah_eligible'].' / '.$summary['jumlah_anggota']" />
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="border-b border-stone-200 px-6 py-4">
            <h2 class="text-lg font-semibold text-stone-900">Matriks Kehadiran</h2>
            <p class="mt-1 text-sm text-stone-500">H = Hadir, I = Izin, S = Sakit, A = Alpha, – = belum ada data.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama</th>
                        @foreach ($pertemuans as $pertemuan)
                            <th class="px-3 py-3 text-center font-semibold whitespace-nowrap">
                                <a href="{{ route($routeBase.'.reports.pertemuan', $pertemuan) }}" title="{{ $pertemuan->topik_firman }}" class="hover:underline">
                                    {{ $pertemuan->tanggal->translatedFormat('d M') }}
                                </a>
                            </th>
                        @endforeach
                        <th class="px-3 sm:px-6 py-3 font-semibold whitespace-nowrap">Hadir / Total</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Persentase</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($jemaats as $row)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900 whitespace-nowrap">
                                <a href="{{ route($routeBase.'.reports.jemaat', $row['user']) }}" class="hover:underline">{{ $row['user']->nama }}</a>
                                @if ($row['user']->role !== 'jemaat')
                                    <span class="ml-2"><x-status-badge :value="$row['user']->role" /></span>
                                @endif
                            </td>
                            @foreach ($pertemuans as $pertemuan)
                                @php($status = $row['statuses']->get($pertemuan->id))
                                <td class="px-3 py-4 text-center">
                                    @if ($status && isset($statusStyles[$status]))
                                        <span class="{{ $statusStyles[$status][1] }} inline-flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold" title="{{ ucfirst($status) }}">{{ $statusStyles[$status][0] }}</span>
                                    @else
                                        <span class="text-stone-400">–</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['summary']['hadir'] }} / {{ $row['summary']['total'] }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['summary']['persentase'] }}%</td>
                            <td class="px-3 sm:px-6 py-4">
                                <x-status-badge :value="$row['summary']['eligible'] ? 'Aktif' : 'Kurang Aktif'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $pertemuans->count() + 4 }}" class="px-4 sm:px-6 py-10 text-center text-stone-500">Komsel ini belum memiliki anggota jemaat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pertemuans->isEmpty())
            <p class="border-t border-stone-100 px-6 py-6 text-sm text-stone-500">Belum ada pertemuan.</p>
        @endif
    </section>
@endsection
