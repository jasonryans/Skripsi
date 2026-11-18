@extends('layouts.app')

@section('title', 'Riwayat Kehadiran')
@section('page_heading', 'Riwayat Kehadiran')

@section('content')
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-metric-card label="Persentase Kehadiran" :value="$recent['persentase'].'%'">
            <x-status-badge :value="$recent['eligible'] ? 'Aktif' : 'Kurang Aktif'" />
        </x-metric-card>
        <x-metric-card label="Breakdown Hadir" :value="$overall['hadir']" hint="Izin: {{ $overall['izin'] }}, Sakit: {{ $overall['sakit'] }}, Alpha: {{ $overall['alpha'] }}" />
    </div>

    <section class="panel mt-6 p-4 sm:p-6">
        <form action="{{ route('jemaat.kehadiran.index') }}" method="GET" class="grid gap-4 md:grid-cols-4">
            <div>
                <label class="label" for="bulan">Bulan</label>
                <select id="bulan" name="bulan" class="select">
                    <option value="">Semua Bulan</option>
                    @foreach (range(1, 12) as $month)
                        <option value="{{ $month }}" @selected((string) request('bulan') === (string) $month)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="tahun">Tahun</label>
                <input id="tahun" name="tahun" type="number" value="{{ request('tahun', now()->year) }}" class="input" min="2020" max="{{ now()->year + 1 }}">
            </div>
            <div>
                <label class="label" for="status">Status Kehadiran</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua Status</option>
                    @foreach (['hadir', 'izin', 'sakit', 'alpha'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary">Filter</button>
                <a href="{{ route('jemaat.kehadiran.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-line-strong bg-paper text-left text-stone-700">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">No</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Topik Firman</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Waktu Hadir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($kehadirans as $kehadiran)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 text-stone-500">{{ $kehadirans->firstItem() + $loop->index }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->pertemuan->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">{{ $kehadiran->pertemuan->topik_firman }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->pertemuan->komsel->nama_komsel }}</td>
                            <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$kehadiran->status_kehadiran" /></td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $kehadiran->waktu_kehadiran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada data kehadiran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-line px-6 py-4">
            {{ $kehadirans->links() }}
        </div>
    </section>
@endsection
