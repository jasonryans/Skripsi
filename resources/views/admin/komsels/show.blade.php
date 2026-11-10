@extends('layouts.app')

@section('title', 'Detail Komsel')
@section('page_heading', $komsel->nama_komsel)
@section('page_subtitle', 'Kelola tim pelayan, anggota jemaat, dan pertemuan yang terhubung ke komunitas sel ini.')

@section('content')
    <div class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
        <section class="panel p-4 sm:p-6">
            <h2 class="text-xl font-semibold text-stone-900">{{ $komsel->nama_komsel }}</h2>
            <div class="mt-5 space-y-4 text-sm text-stone-700">
                <div class="flex items-center justify-between">
                    <span>Wilayah</span>
                    <span>{{ $komsel->wilayah }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Status</span>
                    <x-status-badge :value="$komsel->status" />
                </div>
                <div class="flex items-center justify-between">
                    <span>Pemimpin Komsel</span>
                    <span>{{ $leadershipMembers->count() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Anggota Jemaat</span>
                    <span>{{ $jemaatMembers->count() }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Total Pertemuan</span>
                    <span>{{ $komsel->pertemuans->count() }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('admin.komsels.edit', $komsel) }}" class="btn-primary">Edit Komsel</a>
                <a href="{{ route('admin.komsels.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </section>

        <div class="space-y-6">
            <section class="panel p-4 sm:p-6">
                <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">Tetapkan Pemimpin dan Sekretaris</h2>
                        <p class="mt-1 text-sm text-stone-500">Pemimpin dan sekretaris aktif dapat ditautkan ke lebih dari satu komsel.</p>
                    </div>
                </div>
                <form action="{{ route('admin.komsels.add-leader', $komsel) }}" method="POST" class="mt-4 flex flex-col gap-4 md:flex-row">
                    @csrf
                    <div class="flex-1">
                        <label class="label" for="leader_id">Pilih Pemimpin atau Sekretaris</label>
                        <select id="leader_id" name="leader_id" class="select" required>
                            <option value="">Pilih pemimpin atau sekretaris yang ingin ditambahkan</option>
                            @foreach ($availableLeaders as $leader)
                                <option value="{{ $leader->id }}" @selected(old('leader_id') == $leader->id)>{{ $leader->nama }} • {{ $leader->email }} • {{ $leader->role }}</option>
                            @endforeach
                        </select>
                        @error('leader_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="pt-7">
                        <button type="submit" class="btn-primary" @disabled($availableLeaders->isEmpty())>Tautkan Pelayan</button>
                    </div>
                </form>
                @if ($availableLeaders->isEmpty())
                    <p class="mt-3 text-sm text-stone-500">Semua pemimpin dan sekretaris aktif sudah terhubung ke komsel ini.</p>
                @endif
            </section>

            <section class="panel p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-stone-900">Tambah Anggota Jemaat</h2>
                <p class="mt-1 text-sm text-stone-500">Gunakan bagian ini untuk menambahkan jemaat aktif ke daftar peserta komsel.</p>
                <form action="{{ route('admin.komsels.add-member', $komsel) }}" method="POST" class="mt-4 flex flex-col gap-4 md:flex-row">
                    @csrf
                    <div class="flex-1">
                        <label class="label" for="jemaat_id">Pilih Jemaat</label>
                        <select id="jemaat_id" name="jemaat_id" class="select" required>
                            <option value="">Pilih jemaat aktif yang belum masuk komsel ini</option>
                            @foreach ($availableJemaats as $jemaat)
                                <option value="{{ $jemaat->id }}" @selected(old('jemaat_id') == $jemaat->id)>{{ $jemaat->nama }} • {{ $jemaat->email }}</option>
                            @endforeach
                        </select>
                        @error('jemaat_id')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="pt-7">
                        <button type="submit" class="btn-primary" @disabled($availableJemaats->isEmpty())>Tambah Jemaat</button>
                    </div>
                </form>
                @if ($availableJemaats->isEmpty())
                    <p class="mt-3 text-sm text-stone-500">Belum ada jemaat aktif lain yang bisa ditambahkan ke komsel ini.</p>
                @endif
            </section>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Tim Pelayan Komsel</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($leadershipMembers as $leader)
                    <div class="flex flex-col gap-3 px-6 py-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-medium text-stone-900">{{ $leader->nama }}</p>
                            <p class="mt-1 text-sm text-stone-500">{{ $leader->email }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-status-badge :value="$leader->role" />
                            <form action="{{ route('admin.komsels.remove-member', [$komsel, $leader]) }}" method="POST" data-swal-confirm="Pelayan ini akan dilepas dari komsel." data-swal-title="Lepas pelayan?" data-swal-confirm-button="Ya, lepas">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger px-3 py-2 text-xs">Lepas</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada pemimpin atau sekretaris yang ditautkan ke komsel ini.</p>
                @endforelse
            </div>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-stone-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Daftar Jemaat</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($jemaatMembers as $jemaat)
                    <div class="flex flex-col gap-3 px-6 py-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-medium text-stone-900">{{ $jemaat->nama }}</p>
                            <p class="mt-1 text-sm text-stone-500">{{ $jemaat->email }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-status-badge :value="$jemaat->role" />
                            <form action="{{ route('admin.komsels.remove-member', [$komsel, $jemaat]) }}" method="POST" data-swal-confirm="Jemaat ini akan dihapus dari komsel." data-swal-title="Hapus jemaat?" data-swal-confirm-button="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger px-3 py-2 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada jemaat pada komsel ini.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
