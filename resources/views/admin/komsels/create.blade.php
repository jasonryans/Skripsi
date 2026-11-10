@extends('layouts.app')

@section('title', 'Tambah Komsel')
@section('page_heading', 'Tambah Komunitas Sel')
@section('page_subtitle', 'Buat komsel baru dan siapkan detail wilayah serta status aktifnya.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route('admin.komsels.store') }}" method="POST" class="space-y-6">
            @csrf
            @include('admin.komsels._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Simpan Komsel</button>
                <a href="{{ route('admin.komsels.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </form>
    </section>
@endsection
