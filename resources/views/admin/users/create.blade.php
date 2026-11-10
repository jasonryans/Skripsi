@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('page_heading', 'Tambah Pengguna')
@section('page_subtitle', 'Buat akun baru dan tetapkan peran akses sesuai kebutuhan pelayanan.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('admin.users._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Simpan Pengguna</button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </form>
    </section>
@endsection
