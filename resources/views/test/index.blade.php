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
            <input type="hidden" id="user_id" name="user_id" value="{{ Auth::user()->id }}">
            <input type="hidden" id="tipe_user_id" name="tipe_user_id" value="{{ Auth::user()->tipe_user_id }}">

            <h2 class="text-center mb-4">Take a Picture</h2>
            <div class="text-center mb-3">
                <button type="button" id="startCameraButton" class="btn btn-primary" onclick="startCamera()">Start Camera</button>
            </div>
            <div class="text-center">
                <!-- Adjusted video size -->
                <video id="video" width="640" height="480" autoplay></video>
            </div>
            <br>

            <div class="text-center mb-3">
                <button style="display: none" type="button" id="captureButton" class="btn btn-success" onclick="captureImage()">Capture Face</button>
            </div>
            <canvas id="canvas" width="640" height="480" style="display: none;"></canvas>
            <input type="hidden" name="webcam_image" id="webcam_image">

            <div class="text-center mb-3">
                <img style="display: none" id="capturedImage" src="" alt="Captured Image" class="img-fluid mb-3">
            </div>
            <br><br>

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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    let startCameraButton = document.getElementById('startCameraButton');
    let video = document.getElementById('video');
    let canvas = document.getElementById('canvas');
    let webcamImageInput = document.getElementById('webcam_image');
    let capturedImage = document.getElementById('capturedImage');
    let captureButton = document.getElementById('captureButton');
    let defaultButton = document.getElementById('default_button');
    let groupAttendanceButton = document.getElementById('group_attendance_button');
    let personAttendanceButton = document.getElementById('person_attendance_button');
    let registerButton = document.getElementById('register_button');
    let updateButton = document.getElementById('update_person_button');


    // function startCamera(){
    //     defaultButton.style.display = 'none';
    //     groupAttendanceButton.style.display = 'none';
    //     personAttendanceButton.style.display = 'none';
    //     registerButton.style.display = 'none';
    //     updateButton.style.display = 'none';


    //     capturedImage.style.display = 'none';
    //     capturedImage.src = '';

    //     startCameraButton.style.display = 'none';

    //     navigator.mediaDevices.getUserMedia({video: true})
    //     .then(mediaStream =>{
    //         video.style.display = '';
    //         captureButton.style.display = '';
    //         stream = mediaStream;
    //         video.srcObject = stream;
    //     })
    //     .catch(err =>{
    //         console.error("Error Accessing Webcam: " + err)
    //     });
    // }
        function startCamera(){
        // Check if mediaDevices is supported
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            Swal.fire({
                icon: 'error',
                title: 'Kamera tidak didukung',
                text: 'Browser Anda tidak mendukung akses kamera. Gunakan Chrome, Firefox, atau Edge versi terbaru.',
            });
            return;
        }

        defaultButton.style.display = 'none';
        groupAttendanceButton.style.display = 'none';
        personAttendanceButton.style.display = 'none';
        registerButton.style.display = 'none';
        updateButton.style.display = 'none';

        capturedImage.style.display = 'none';
        capturedImage.src = '';
        startCameraButton.style.display = 'none';

        navigator.mediaDevices.getUserMedia({video: true})
        .then(mediaStream =>{
            video.style.display = '';
            captureButton.style.display = '';
            stream = mediaStream;
            video.srcObject = stream;
        })
        .catch(err =>{
            console.error("Error Accessing Webcam: " + err)
            // Show user-friendly error message
            if (err.name === 'NotAllowedError') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Izin kamera ditolak',
                    text: 'Izinkan akses kamera pada browser Anda, lalu coba lagi.',
                });
            } else if (err.name === 'NotFoundError') {
                Swal.fire({
                    icon: 'error',
                    title: 'Kamera tidak ditemukan',
                    text: 'Tidak ada perangkat kamera yang terdeteksi.',
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal mengakses kamera',
                    text: err.message,
                });
            }
        });
    }

    function captureImage(){
        let context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        let dataUrl = canvas.toDataURL('image/jpeg');
        console.log(dataUrl);
        console.log(dataUrl.split(',')[1]);
        webcamImageInput.value = dataUrl.split(',')[1];


        video.style.display = 'none';
        captureButton.style.display = 'none';
        if (stream){
            stream.getTracks().forEach(track => track.stop());
        }
        capturedImage.style.display = '';
        capturedImage.src = dataUrl;

        defaultButton.style.display = '';
        groupAttendanceButton.style.display = '';
        personAttendanceButton.style.display = '';
        registerButton.style.display = '';
        updateButton.style.display = '';
        startCameraButton.style.display = '';

    }

    function sendData(route){
        let form = document.getElementById('dataForm');

        let formData = new FormData(form);

        fetch(route, {
            method: 'POST',
            headers :{
                'x-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: formData.get('user_id'),
                tipe_user_id: formData.get('tipe_user_id'),
                image: formData.get('webcam_image'),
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
