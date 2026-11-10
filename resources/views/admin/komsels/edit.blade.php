@extends('layouts.app')

@section('title', 'Edit Komsel')
@section('page_heading', 'Edit Komunitas Sel')
@section('page_subtitle', 'Perbarui informasi wilayah, nama komsel, dan status aktifnya.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route('admin.komsels.update', $komsel) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.komsels._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Perbarui Komsel</button>
                <a href="{{ route('admin.komsels.show', $komsel) }}" class="btn-secondary">Lihat Detail</a>
            </div>
        </form>
    </section>
@endsection
