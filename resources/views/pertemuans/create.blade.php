@extends('layouts.app')

@section('title', 'Buat Pertemuan')
@section('page_heading', 'Buat Pertemuan')
@section('page_subtitle', 'Siapkan topik, jadwal, dan peserta awal sebelum absensi dimulai.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route($routeBase.'.pertemuans.store') }}" method="POST" class="space-y-6">
            @csrf
            @include('pertemuans._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Simpan Pertemuan</button>
                <a href="{{ route($routeBase.'.pertemuans.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </form>
    </section>
@endsection
