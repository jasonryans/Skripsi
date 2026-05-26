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


{{-- main content --}}
@section('content')
<style>
    #camera-stream {
        width: 100%;
        max-width: 640px;
        height: 480px;
        background: #333;
    }
    #photo {
        width: 100%;
        height: 100%;
        background: #eee;
        border: 1px solid #ccc;
    }
    #controls {
        margin-top: 10px;
    }
</style>
</head>
<body>

    <div class="container mt-5">
        <form id="dataForm" method="POST" onsubmit="return false;">
            @csrf
            <label for="user_id">User ID: </label>
            <input type="text" id="user_id" name="user_id" required>
            <label for="tipe_user_id">Tipe User ID: </label>
            <input type="number" id="tipe_user_id" name="tipe_user_id" required>

            <h2 class="text-center mb-4">Upload Picture</h2>

            <input type="file" name="gambar_upload" id="gambar_upload" accept="image/*" onchange="previewImage(event)">


            <div class="text-center mb-3">
                <img id="preview" src="" alt="Image Preview" class="img-fluid mb-3" style="display: none;">
            </div>

            <input type="text" style="display: none" id = "base64_holder" value="">


            <div class="text-center mb-3">
                <button style="display: none" id="default_button" class="btn btn-secondary" onclick="sendData('/send-flask-data')">Default Button</button>
                <button style="display: none" id="group_attendance_button" class="btn btn-secondary" onclick="sendData('/send-group-attendance')">Test Group Attendance</button>
                <button style="display: none" id="person_attendance_button" class="btn btn-secondary" onclick="sendData('/send-person-attendance')">Test One Person Attendance</button>
                <button style="display: none" id="register_button" class="btn btn-secondary" onclick="sendData('/send-register-person')">Test Register Person</button>
                <button style="display: none" id="update_person_button" class="btn btn-secondary" onclick="sendData('/send-update-person')">Test Update Person</button>
            </div>
        </form>

        <div id="response" class="mt-4"></div>
    </div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script>

    const defButton = document.getElementById('default_button');
    const groupAttButton = document.getElementById('group_attendance_button');
    const personAttButton = document.getElementById('person_attendance_button');
    const registerButton = document.getElementById('register_button');
    const updatePersonButton = document.getElementById('update_person_button');




    function previewImage(event) {
        const preview = document.getElementById('preview');
        const file = event.target.files[0];
        const reader = new FileReader();


        reader.onload = function(){
            preview.src = reader.result;
            preview.style.display = '';
            defButton.style.display = '';
            groupAttButton.style.display = '';
            personAttButton.style.display = '';
            registerButton.style.display = '';
            updatePersonButton.style.display = '';

        }
        reader.readAsDataURL(file);

    }


    function sendData(route){
        let form = document.getElementById('dataForm');



        let formData = new FormData(form);

        let prev = document.getElementById('preview').src.split(',')[1]

        console.log(prev)

        
        
        fetch(route, {
            method: 'POST',
            headers :{
                'x-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: formData.get('user_id'),
                tipe_user_id: formData.get('tipe_user_id'),
                image: prev,
            })
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('response').innerText = 'Response: ' + JSON.stringify(data);
        })
        .catch(error => console.error('Error: ', error));

    }




</script>
   
</body>

    @endsection
