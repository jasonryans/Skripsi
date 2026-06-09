@extends('layouts.app')

@section('title', 'Absensi Pertemuan')
@section('page_heading', 'Absensi Wajah Pertemuan')
@section('page_subtitle', 'Gunakan kamera, upload foto grup, atau input manual jika backend Python belum dinyalakan.')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="space-y-6">
            <section class="panel p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">Absensi via Kamera</h2>
                        <p class="mt-1 text-sm text-stone-500">Ambil snapshot webcam lalu kirim ke endpoint recognition Laravel.</p>
                    </div>
                    <button type="button" id="start-camera" class="btn-secondary">Buka Kamera</button>
                </div>

                <div class="mt-5 grid gap-4 lg:grid-cols-2">
                    <div class="rounded-[24px] border border-stone-200 bg-stone-950 p-3">
                        <video id="camera-stream" class="aspect-video w-full rounded-[18px] object-cover" autoplay playsinline muted></video>
                    </div>
                    <div class="rounded-[24px] border border-stone-200 bg-stone-50 p-3">
                        <canvas id="camera-preview" class="aspect-video w-full rounded-[18px] bg-stone-100"></canvas>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" id="recognize-camera" class="btn-primary">Capture & Recognize</button>
                    <span id="camera-status" class="rounded-full bg-stone-100 px-4 py-2 text-sm text-stone-600">Menunggu kamera dibuka</span>
                </div>
            </section>

            <section class="panel p-6">
                <h2 class="text-lg font-semibold text-stone-900">Absensi via Upload Foto</h2>
                <form id="upload-form" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="label" for="upload-image">Foto Pertemuan</label>
                        <input id="upload-image" name="image" type="file" class="input" accept="image/*">
                    </div>
                    <button type="submit" class="btn-secondary">Kirim Foto untuk Dikenali</button>
                </form>
            </section>

            <section class="panel p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">Hasil Recognition</h2>
                        <p class="mt-1 text-sm text-stone-500">Hasil akan muncul di bawah ini dan bisa langsung disimpan ke tabel kehadiran.</p>
                    </div>
                    <form action="{{ route($routeBase.'.pertemuans.absensi.save', $pertemuan) }}" method="POST" id="recognition-save-form">
                        @csrf
                        <div id="result-fields"></div>
                        <button type="submit" class="btn-primary">Simpan Absensi Wajah</button>
                    </form>
                </div>
                <div id="recognition-results" class="mt-5 rounded-[24px] border border-dashed border-stone-300 bg-stone-50 p-5 text-sm text-stone-500">
                    Belum ada hasil recognition.
                </div>
            </section>
        </div>

        <section class="panel p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Input Absensi Manual</h2>
                    <p class="mt-1 text-sm text-stone-500">Gunakan fallback ini jika proses face recognition belum tersedia.</p>
                </div>
                <a href="{{ route($routeBase.'.pertemuans.show', $pertemuan) }}" class="btn-secondary">Kembali</a>
            </div>

            <form action="{{ route($routeBase.'.pertemuans.absensi.manual', $pertemuan) }}" method="POST" class="mt-6 space-y-5">
                @csrf
                @foreach ($pertemuan->kehadirans as $kehadiran)
                    <div class="rounded-[24px] border border-stone-200 p-4">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <p class="font-medium text-stone-900">{{ $kehadiran->jemaat->nama }}</p>
                                <p class="mt-1 text-sm text-stone-500">{{ $kehadiran->jemaat->email }}</p>
                            </div>
                            <div class="grid flex-1 gap-4 md:grid-cols-[180px_1fr]">
                                <select name="attendance[{{ $kehadiran->id }}][status]" class="select">
                                    @foreach (['hadir', 'izin', 'sakit', 'alpha'] as $status)
                                        <option value="{{ $status }}" @selected($kehadiran->status_kehadiran === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                                <input name="attendance[{{ $kehadiran->id }}][evaluasi]" type="text" value="{{ old('attendance.'.$kehadiran->id.'.evaluasi', $kehadiran->evaluasi) }}" class="input" placeholder="Evaluasi opsional">
                            </div>
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="btn-primary w-full">Simpan Absensi Manual</button>
            </form>
        </section>
    </div>

    <canvas id="hidden-canvas" class="hidden"></canvas>
@endsection

@push('scripts')
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
        const video = document.getElementById('camera-stream');
        const preview = document.getElementById('camera-preview');
        const hiddenCanvas = document.getElementById('hidden-canvas');
        const startCameraButton = document.getElementById('start-camera');
        const recognizeButton = document.getElementById('recognize-camera');
        const cameraStatus = document.getElementById('camera-status');
        const uploadForm = document.getElementById('upload-form');
        const resultsBox = document.getElementById('recognition-results');
        const resultFields = document.getElementById('result-fields');

        async function startCamera() {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { width: 1280, height: 720, facingMode: 'user' } });
            video.srcObject = stream;
            cameraStatus.textContent = 'Kamera aktif dan siap dipakai';
        }

        function renderResults(payload) {
            const faces = payload?.data?.faces || [];
            if (!faces.length) {
                resultsBox.innerHTML = '<p>Tidak ada wajah yang dikenali pada respons ini.</p>';
                resultFields.innerHTML = '';
                return;
            }

            resultsBox.innerHTML = faces.map((face, index) => {
                const name = face.matched ? (face.identity?.nama || 'Jemaat') : 'Tamu';
                const score = face.score ? Number(face.score).toFixed(2) : '-';
                return `
                    <div class="mb-3 rounded-3xl border border-stone-200 bg-white p-4">
                        <p class="font-semibold text-stone-900">${name}</p>
                        <p class="mt-1 text-sm text-stone-500">BBox: ${face.bbox?.join(', ') || '-'} • Score: ${score}</p>
                    </div>
                `;
            }).join('');

            resultFields.innerHTML = faces.map((face, index) => {
                const jemaatId = face.identity?.jemaat_id || '';
                const score = face.score || '';
                const matched = face.matched ? 1 : 0;
                const imagePath = face.image_path || '';
                const allScores = JSON.stringify(face.all_scores || []);

                return `
                    <input type="hidden" name="results[${index}][jemaat_id]" value="${jemaatId}">
                    <input type="hidden" name="results[${index}][score]" value="${score}">
                    <input type="hidden" name="results[${index}][matched]" value="${matched}">
                    <input type="hidden" name="results[${index}][image_path]" value="${imagePath}">
                    <input type="hidden" name="results[${index}][all_scores]" value='${allScores.replace(/'/g, "&apos;")}'>
                `;
            }).join('');
        }

        async function postRecognition(url, body, isJson = true) {
            const response = await fetch(url, {
                method: 'POST',
                headers: isJson ? {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                } : {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body,
            });

            const payload = await response.json();

            if (!response.ok) {
                resultsBox.innerHTML = `<p class="text-rose-600">${payload.message || 'Permintaan gagal diproses.'}</p>`;
                return;
            }

            renderResults(payload);
        }

        startCameraButton?.addEventListener('click', async () => {
            try {
                await startCamera();
            } catch (error) {
                cameraStatus.textContent = 'Kamera tidak bisa diakses';
            }
        });

        recognizeButton?.addEventListener('click', async () => {
            hiddenCanvas.width = video.videoWidth || 1280;
            hiddenCanvas.height = video.videoHeight || 720;
            hiddenCanvas.getContext('2d').drawImage(video, 0, 0);

            preview.width = hiddenCanvas.width;
            preview.height = hiddenCanvas.height;
            preview.getContext('2d').drawImage(hiddenCanvas, 0, 0);

            cameraStatus.textContent = 'Memproses recognition...';

            await postRecognition('{{ route($routeBase.'.pertemuans.recognize-camera', $pertemuan) }}', JSON.stringify({
                image: hiddenCanvas.toDataURL('image/jpeg', 0.9),
            }));

            cameraStatus.textContent = 'Recognition selesai';
        });

        uploadForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const formData = new FormData(uploadForm);
            await postRecognition('{{ route($routeBase.'.pertemuans.recognize-upload', $pertemuan) }}', formData, false);
        });
    </script>
@endpush
