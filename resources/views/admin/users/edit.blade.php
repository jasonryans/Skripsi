@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('page_heading', 'Edit Pengguna')
@section('page_subtitle', 'Perbarui role, status, dan informasi akun yang sudah ada.')

@section('content')
    <section class="panel p-4 sm:p-6">
        <form action="{{ route('admin.users.update', $user) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.users._form')
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Perbarui Pengguna</button>
                <a href="{{ route('admin.users.show', $user) }}" class="btn-secondary">Lihat Detail</a>
            </div>
        </form>
    </section>
@endsection
