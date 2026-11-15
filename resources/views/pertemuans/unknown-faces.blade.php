@extends('layouts.app')

@section('title', 'Wajah Tamu')
@section('page_heading', 'Wajah Tidak Dikenali')
@section('page_subtitle', 'Review wajah tamu yang terdeteksi pada pertemuan ini untuk tindak lanjut manual.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-stone-900">{{ $pertemuan->topik_firman }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $pertemuan->komsel->nama_komsel }} • {{ $pertemuan->tanggal->translatedFormat('d M Y') }}</p>
            </div>
            <a href="{{ route($routeBase.'.pertemuans.show', $pertemuan) }}" class="btn-secondary">Kembali ke Detail</a>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($pertemuan->unknownFaces as $unknownFace)
                <div class="rounded-[26px] border border-stone-200 bg-stone-50 p-5">
                    <img src="{{ $unknownFace->image_url }}" alt="Foto Tamu {{ $loop->iteration }}" loading="lazy" class="aspect-square w-full rounded-2xl border border-stone-200 bg-stone-100 object-cover">
                    <p class="mt-4 text-sm font-semibold text-stone-900">Tamu {{ $loop->iteration }}</p>
                    <!-- <p class="mt-3 break-all text-xs text-stone-500">{{ $unknownFace->image_path }}</p> -->
                    <p class="mt-3 text-sm text-stone-600">Top similarity score: {{ $unknownFace->top_similarity_score ? number_format($unknownFace->top_similarity_score, 2) : '-' }}</p>
                    @if ($unknownFace->registeredUser)
                        <p class="mt-4 text-sm font-semibold text-emerald-700">Sudah didaftarkan sebagai {{ $unknownFace->registeredUser->nama }}</p>
                    @else
                        @can('register-face')
                            <form method="POST" action="{{ route('admin.unknown-faces.register', $unknownFace) }}" class="mt-4 space-y-3">
                                @csrf
                                <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                                <input type="text" name="phone_number" value="{{ old('phone_number') }}" placeholder="No. telepon (opsional)" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                                <button type="submit" class="btn-primary w-full">Daftarkan sebagai Jemaat</button>
                            </form>
                        @endcan
                    @endif
                </div>
            @empty
                <div class="rounded-[26px] border border-dashed border-stone-300 bg-white p-8 text-sm text-stone-500">
                    Belum ada wajah tamu yang tersimpan pada pertemuan ini.
                </div>
            @endforelse
        </div>
    </section>
@endsection
