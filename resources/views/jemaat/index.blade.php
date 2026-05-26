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
                        <li class="breadcrumb-item active"><a href="#">Daftar Mahasiswa</a></li>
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
            <h3 class="card-title mt-1">Daftar Mahasiswa</h3>
        </div>

        <div class="card-body">
            <div class="mb-2">
                <a href="{{ route('mahasiswa.create') }}" role="button" class="btn btn-outline-primary btn-sm"><i
                        class="fa fa-plus-circle"></i> Tambah</a>
            </div>
            <div>
                <!-- tambah table class dt untuk pakai datatable -->
                <table id="table" class="table table-bordered table-stripped table-hover dt">
                    <thead>
                        <tr>
                            <th width="5">No</th>
                            <th width="100">NRP</th>
                            <th>Nama</th>
                            <th width="400">Program Studi</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($model as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $row->nrp }}</td>
                                <td>{{ $row->nama }}</td>
                                <td>{{ $row->prodi }}</td>
                                <td>
                                    <a href="{{ route('mahasiswa.show', ['id' => encrypt($row->id)]) }}"
                                        class="btn btn-primary btn-sm mr-1 mt-1"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('mahasiswa.edit', ['id' => encrypt($row->id)]) }}"
                                        class="btn btn-warning btn-sm mr-1 mt-1"><i class="fas fa-edit"></i></a>
                                    <a href="#" class="btn btn-danger btn-sm mr-1 mt-1"
                                        onclick="confirmDel('{{ route('mahasiswa.destroy', ['id' => encrypt($row->id)]) }}','Apakah anda yakin menghapus NRP {{ $row->nrp }} ?')"><i
                                            class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endsection
