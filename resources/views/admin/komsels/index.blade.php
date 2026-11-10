@extends('layouts.app')

@section('title', 'Manajemen Komsel')
@section('page_heading', 'Manajemen Komunitas Sel')
@section('page_subtitle', 'Atur komsel, wilayah pelayanan, status aktif, dan anggota jemaat.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <form action="{{ route('admin.komsels.index') }}" method="GET" class="grid flex-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="label" for="search">Cari Nama Komsel / Wilayah</label>
                    <input id="search" name="search" value="{{ request('search') }}" class="input" placeholder="Contoh: Hosana atau Surabaya Barat">
                </div>
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="select">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3 flex gap-3">
                    <button type="submit" class="btn-primary">Terapkan</button>
                    <a href="{{ route('admin.komsels.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>

            <a href="{{ route('admin.komsels.create') }}" class="btn-primary">Tambah Komsel</a>
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">No</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama Komsel</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Wilayah</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Jumlah Anggota</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($komsels as $komsel)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 text-stone-500">{{ $komsels->firstItem() + $loop->index }}</td>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">
                                <a href="{{ route('admin.komsels.show', $komsel) }}" class="hover:text-[var(--color-accent-700)]">{{ $komsel->nama_komsel }}</a>
                            </td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $komsel->wilayah }}</td>
                            <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$komsel->status" /></td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $komsel->jemaats_count }}</td>
                            <td class="px-3 sm:px-6 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.komsels.edit', $komsel) }}" class="btn-secondary px-3 py-2 text-xs">Edit</a>
                                    <form action="{{ route('admin.komsels.destroy', $komsel) }}" method="POST" data-swal-confirm="Komsel ini akan dihapus secara permanen." data-swal-title="Hapus komsel?" data-swal-confirm-button="Ya, hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger px-3 py-2 text-xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada data komsel.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-stone-200 px-6 py-4">
            {{ $komsels->links() }}
        </div>
    </section>
@endsection
