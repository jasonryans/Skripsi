@extends('layouts.app')

@section('title', 'Laporan Kehadiran Jemaat')
@section('page_heading', 'Laporan Persentase Kehadiran')
@section('page_subtitle', 'Sorot jemaat yang sudah atau belum memenuhi syarat minimal 50% kehadiran pada 16 pertemuan terakhir.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route($routeBase.'.reports.eligibility') }}" method="GET" class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="label" for="komsel_id">Filter Komsel</label>
                <select id="komsel_id" name="komsel_id" class="select">
                    <option value="">Semua Komsel</option>
                    @foreach ($komsels as $komsel)
                        <option value="{{ $komsel->id }}" @selected((string) request('komsel_id') === (string) $komsel->id)>{{ $komsel->nama_komsel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="sort">Urut Persentase</label>
                <select id="sort" name="sort" class="select">
                    <option value="">Default</option>
                    <option value="asc" @selected(request('sort') === 'asc')>Terkecil ke Terbesar</option>
                    <option value="desc" @selected(request('sort') === 'desc')>Terbesar ke Terkecil</option>
                </select>
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary">Terapkan</button>
                <a href="{{ route($routeBase.'.reports.eligibility') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-line-strong bg-paper text-left text-stone-700">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">No</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Total Pertemuan</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Total Hadir</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Persentase</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($jemaats as $row)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 text-stone-500">{{ $loop->iteration }}</td>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">
                                {{ $row['user']->nama }}
                                @if ($row['user']->role !== 'jemaat')
                                    <span class="ml-2"><x-status-badge :value="$row['user']->role" /></span>
                                @endif
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['komsel'] ?: '-' }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['summary']['total'] }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['summary']['hadir'] }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $row['summary']['persentase'] }}%</td>
                            <td class="px-3 sm:px-6 py-4">
                                <x-status-badge :value="$row['summary']['eligible'] ? 'Aktif' : 'Kurang Aktif'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada data untuk dihitung.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
