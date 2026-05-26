{{-- parent layout --}}
@extends('layouts.1')

{{-- header page dan breadcrumb --}}
@section('page_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Test</h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item active"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active"><a href="#">Test</a></li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->
@endsection

<style>
    /* Optional: Add some basic styling for the table */
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
    }
    .hidden {
        display: none; /* Hides the hidden columns */
    }
    .pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    .pagination button {
        margin: 0 5px;
        padding: 8px 12px;
        border: 1px solid #ddd;
        background-color: #007bff;
        color: white;
        cursor: pointer;
    }
    .pagination button.disabled {
        background-color: #ccc;
        border-color: #aaa;
        color: #666;
        cursor: not-allowed;
    }
</style>


{{-- main content --}}
@section('content')

    <h1> Temporary Faces</h1>
    <table>
        <thead>
            <tr>
                <th> Seq ID </th>
                <th> Image </th>
                <th> Action </th>
            </tr>
        </thead>
        <tbody>
            @foreach($imageData as $data)
            <tr>
                <td>Peserta {{$data['seq_id']}}</td>
                <td>
                    @if($data['image_base64'])
                    <img src=" {{ $data['image_base64'] }}" alt="Image" style="width:100px; height: auto;">
                    @else
                        <span class="text-danger"> Image Not Found</span>
                    @endif
                <td>
                    <a href="{{ route('show.image', $data['seq_id']) }}">
                        <button>Add User</button>
                    </a>
                </td>
                </td>
                <td class="hidden">{{$data['image_feature']}}</td>
            </tr>
            @endforeach

        </tbody>

    </table>

    <div class="pagination">
        @if ($temporaryFaces->onFirstPage())
            {{-- <button class="disabled" disabled></button> --}}
        @else
            <a href="{{ $temporaryFaces->previousPageUrl() }}">
                <button>Previous</button>
            </a>
        @endif

        @if ($temporaryFaces->hasMorePages())
            <a href="{{ $temporaryFaces->nextPageUrl() }}">
                <button>Next</button>
            </a>
        @else
            {{-- <button class="disabled" disabled></button> --}}
        @endif
    </div>



@endsection
