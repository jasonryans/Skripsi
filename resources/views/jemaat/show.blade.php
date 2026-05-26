{{-- parent layout --}}
@extends('layouts.1')

{{-- header page dan breadcrumb --}}
@section('page_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Mahasiswa</h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item active"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active"><a href="{{ route('mahasiswa.index') }}">Daftar Mahasiswa</a></li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->
@endsection


{{-- main content --}}
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mt-1">Detail Mahasiswa</h3>
            <div class="card-tools">
                <a href="{{ route('mahasiswa.index') }}" role="button" class="btn btn-secondary btn-sm"><i
                        class="fa fa-arrow-circle-left"></i> Kembali</a>
            </div>
        </div>

        <div class="card-body">
            <!-- FORM -->
            <div class="row">
                <div class="col-sm-2">
                    <label for="nrp">NRP *</label>
                </div>
                <div class="col-sm-4" id="nrp">
                    {{ $model->nrp }}
                </div>
                <div class="col-sm-2">
                    <label for="nama">Nama *</label>
                </div>
                <div class="col-sm-4" id="nama">
                    {{ $model->nama}}
                </div>
            </div>
            <div class="row">
                <div class="col-sm-2">
                    <label for="prodi">Program Studi *</label>
                </div>
                <div class="col-sm-10" id="prodi">
                    {{ $model->prodi}}
                </div>
            </div>
        </div>
    </div>
@endsection
