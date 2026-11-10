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
                    <p class="text-sm font-semibold text-stone-900">Tamu {{ $loop->iteration }}</p>
                    <p class="mt-3 break-all text-xs text-stone-500">{{ $unknownFace->image_path }}</p>
                    <p class="mt-3 text-sm text-stone-600">Top similarity score: {{ $unknownFace->top_similarity_score ? number_format($unknownFace->top_similarity_score, 2) : '-' }}</p>
                    <div class="mt-4 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-stone-200 px-3 py-1 text-stone-700">Abaikan</span>
                        <span class="rounded-full bg-stone-200 px-3 py-1 text-stone-700">Daftarkan Baru</span>
                        <span class="rounded-full bg-stone-200 px-3 py-1 text-stone-700">Cocokkan Manual</span>
                    </div>
                </div>
            @empty
                <div class="rounded-[26px] border border-dashed border-stone-300 bg-white p-8 text-sm text-stone-500">
                    Belum ada wajah tamu yang tersimpan pada pertemuan ini.
                </div>
            @endforelse
        </div>
    </section>
@endsection
