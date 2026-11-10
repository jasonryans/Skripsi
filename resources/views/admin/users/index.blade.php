@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_heading', 'Manajemen Pengguna')
@section('page_subtitle', 'Kelola admin, pemimpin, sekretaris, dan jemaat dari satu halaman terpusat.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <form action="{{ route('admin.users.index') }}" method="GET" class="grid flex-1 gap-4 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label class="label" for="search">Cari Nama / Email</label>
                    <input id="search" name="search" value="{{ request('search') }}" class="input" placeholder="Ketik nama atau email">
                </div>
                <div>
                    <label class="label" for="role">Filter Role</label>
                    <select id="role" name="role" class="select">
                        <option value="">Semua Role</option>
                        @foreach ($roleOptions as $role)
                            <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="status">Filter Status</label>
                    <select id="status" name="status" class="select">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4 flex gap-3">
                    <button type="submit" class="btn-primary">Terapkan Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>

            @can('create', App\Models\User::class)
                <a href="{{ route('admin.users.create') }}" class="btn-primary">Tambah Pengguna</a>
            @endcan
        </div>
    </section>

    <section class="panel mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-500">
                    <tr>
                        <th class="px-3 sm:px-6 py-3 font-semibold">No</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Nama</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Email</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Phone</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Role</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Status</th>
                        <th class="px-3 sm:px-6 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-3 sm:px-6 py-4 text-stone-500">{{ $users->firstItem() + $loop->index }}</td>
                            <td class="px-3 sm:px-6 py-4 font-medium text-stone-900">{{ $user->nama }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $user->email }}</td>
                            <td class="px-3 sm:px-6 py-4 text-stone-600">{{ $user->phone_number ?: '-' }}</td>
                            <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$user->role" /></td>
                            <td class="px-3 sm:px-6 py-4"><x-status-badge :value="$user->status" /></td>
                            <td class="px-3 sm:px-6 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn-secondary px-3 py-2 text-xs">Detail</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn-secondary px-3 py-2 text-xs">Edit</a>
                                    @can('delete', $user)
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" data-swal-confirm="Pengguna ini akan dihapus secara permanen." data-swal-title="Hapus pengguna?" data-swal-confirm-button="Ya, hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger px-3 py-2 text-xs">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 sm:px-6 py-10 text-center text-stone-500">Belum ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-stone-200 px-6 py-4">
            {{ $users->links() }}
        </div>
    </section>
@endsection
