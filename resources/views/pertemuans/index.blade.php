@extends('layouts.app')

@section('title', 'Daftar Pertemuan')
@section('page_heading', 'Daftar Pertemuan')
@section('page_subtitle', 'Kelola agenda pertemuan komsel, data peserta, dan progres kehadiran.')

@section('content')
    <section class="panel p-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <form action="{{ route($routeBase.'.pertemuans.index') }}" method="GET" class="grid flex-1 gap-4 md:grid-cols-4">
                @if ($routeBase === 'admin')
                    <div>
                        <label class="label" for="komsel_id">Komsel</label>
                        <select id="komsel_id" name="komsel_id" class="select">
                            <option value="">Semua Komsel</option>
                            @foreach ($komsels as $komsel)
                                <option value="{{ $komsel->id }}" @selected((string) request('komsel_id') === (string) $komsel->id)>{{ $komsel->nama_komsel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="label" for="tanggal_mulai">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ request('tanggal_mulai') }}" class="input">
                </div>

                <div>
                    <label class="label" for="tanggal_selesai">Tanggal Selesai</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ request('tanggal_selesai') }}" class="input">
                </div>

                <div class="flex items-end gap-3 {{ $routeBase === 'admin' ? '' : 'md:col-span-2' }}">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route($routeBase.'.pertemuans.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>

            <a href="{{ route($routeBase.'.pertemuans.create') }}" class="btn-primary">Buat Pertemuan</a>
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">No</th>
                        <th class="px-6 py-3 font-semibold">Topik Firman</th>
                        <th class="px-6 py-3 font-semibold">Komsel</th>
                        <th class="px-6 py-3 font-semibold">Tanggal</th>
                        <th class="px-6 py-3 font-semibold">Waktu</th>
                        <th class="px-6 py-3 font-semibold">Hadir / Peserta</th>
                        <th class="px-6 py-3 font-semibold">Persentase</th>
                        <th class="px-6 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($pertemuans as $pertemuan)
                        <tr>
                            <td class="px-6 py-4 text-stone-500">{{ $pertemuans->firstItem() + $loop->index }}</td>
                            <td class="px-6 py-4 font-medium text-stone-900">{{ $pertemuan->topik_firman }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pertemuan->komsel->nama_komsel }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pertemuan->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ \Illuminate\Support\Carbon::parse($pertemuan->waktu_mulai)->format('H:i') }} - {{ \Illuminate\Support\Carbon::parse($pertemuan->waktu_selesai)->format('H:i') }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pertemuan->total_hadir }} / {{ $pertemuan->total_peserta }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ number_format($pertemuan->persentase_kehadiran, 1) }}%</td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route($routeBase.'.pertemuans.show', $pertemuan) }}" class="btn-secondary px-3 py-2 text-xs">Detail</a>
                                    <a href="{{ route($routeBase.'.pertemuans.edit', $pertemuan) }}" class="btn-secondary px-3 py-2 text-xs">Edit</a>
                                    @if ($routeBase === 'admin')
                                        <form action="{{ route($routeBase.'.pertemuans.destroy', $pertemuan) }}" method="POST" onsubmit="return confirm('Hapus pertemuan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger px-3 py-2 text-xs">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-stone-500">Belum ada data pertemuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-stone-200 px-6 py-4">
            {{ $pertemuans->links() }}
        </div>
    </section>
@endsection
