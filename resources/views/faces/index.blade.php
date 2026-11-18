@extends('layouts.app')

@section('title', 'Registrasi Wajah')
@section('page_heading', 'Registrasi Wajah Jemaat')
@section('page_subtitle', 'Pilih jemaat pada komsel yang Anda kelola lalu simpan beberapa sampel wajah untuk akurasi lebih baik.')

@section('content')
    <section class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-line-strong bg-paper text-left text-stone-700">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama Jemaat</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Email</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Jumlah Wajah</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($jemaats as $jemaat)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">{{ $jemaat->nama }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $jemaat->email }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $jemaat->komsels->pluck('nama_komsel')->implode(', ') }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $jemaat->faces_count }}</td>
                            <td class="px-3 sm:px-6 py-4">
                                <x-status-badge :value="$jemaat->faces_count > 0 ? 'aktif' : 'nonaktif'" />
                            </td>
                            <td class="px-3 sm:px-6 py-4">
                                <a href="{{ route($routeBase.'.faces.show', $jemaat) }}" class="btn-primary px-3 py-2 text-xs">Registrasi</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada jemaat yang bisa diregistrasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
