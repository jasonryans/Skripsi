@extends('layouts.app')

@section('title', 'Edit Pertemuan')
@section('page_heading', 'Edit Pertemuan')
@section('page_subtitle', 'Ubah detail pertemuan dan sinkronkan peserta sesuai komsel terpilih.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route($routeBase.'.pertemuans.update', $pertemuan) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            @include('pertemuans._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Perbarui Pertemuan</button>
                <a href="{{ route($routeBase.'.pertemuans.show', $pertemuan) }}" class="btn-secondary">Lihat Detail</a>
            </div>
        </form>
    </section>
@endsection
