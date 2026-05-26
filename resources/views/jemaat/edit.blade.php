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

        <form action="{{ route('mahasiswa.update',['id'=>encrypt($model->id)]) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <!-- FORM -->
                <div class="form-group">
                    <label for="nrp">NRP *</label>
                    <input class="form-control" type="text" name="nrp" id="nrp" value="{{ old('nrp',$model->nrp) }}" required>
                </div>
                <div class="form-group">
                    <label for="nama">Nama *</label>
                    <input class="form-control" type="text" name="nama" id="nama" value="{{ old('nama',$model->nama) }}" required>
                </div>
                <div class="form-group">
                    <label for="prodi">Program Studi *</label>
                    <select class="form-control" name="prodi" id="prodi" style="width: 100%;" required>
                        <option value="">--Pilih Program Studi--</option>
                        @foreach ($prodi as $r)
                            <option value="{{ encrypt($r->id) }}">{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
@endsection
