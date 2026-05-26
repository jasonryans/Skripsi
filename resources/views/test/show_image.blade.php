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

        img {
            max-width: 100%;
            max-height: 80vh;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        h1 {
            margin-bottom: 20px;
        }
        .back-button {
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
</style>


{{-- main content --}}
@section('content')

<body>
    <ul style="display:none">
        <li >Seq ID: {{ $seq_id }}</li> <!-- Display seq_id -->
        <li>Image Feature: {{ $image_feature }}</li> <!-- Display image_feature -->
    </ul>
    <h1>Image Details</h1>
    @if(isset($image))
        <img src="{{ $image }}" alt="Image"/>
    @else
        <p>No image available.</p>
    @endif

    <h2>Add User Information</h2>
    <form action="{{route('send-user-data')}}" method="POST"> <!-- Adjust the action as needed -->
        @csrf <!-- Include CSRF token for security -->

        <label for="user_id">User  ID:</label>
        <input type="text" id="user_id" name="user_id" required>

        <label for="tipe_user_id">Tipe User ID:</label>
        <input type="text" id="tipe_user_id" name="tipe_user_id" required>

        <label for="institusi">Institusi:</label>
        <input type="text" id="institusi" name="institusi">

        <input type="hidden" name="seq_id" value="{{ $seq_id }}"> <!-- Pass seq_id as hidden input -->
        <input type="hidden" name="image_feature" value="{{ $image_feature }}"> <!-- Pass image_feature as hidden input -->

        <button type="submit">Submit</button>
    </form>

    <a href="{{ url('show_data') }}">
        <button>Back to Show Data</button>
    </a>
</body>



@endsection
