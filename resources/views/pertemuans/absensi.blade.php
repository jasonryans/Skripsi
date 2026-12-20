@extends('layouts.app')

@section('title', 'Absensi Pertemuan')
@section('page_heading', 'Absensi Wajah Pertemuan')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="space-y-6">
            <section class="panel p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">Kamera</h2>
                    </div>
                    <button type="button" id="start-camera" class="btn-secondary">Buka Kamera</button>
                </div>

                <div class="mt-5 grid gap-4 lg:grid-cols-2">
                    <video id="camera-stream" class="aspect-video w-full rounded-md bg-stone-950 object-cover" autoplay playsinline muted></video>
                    <canvas id="camera-preview" class="aspect-video w-full rounded-md border border-line bg-paper"></canvas>
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" id="recognize-camera" class="btn-primary">Ambil Gambar &amp; Kenali</button>
                    <span id="camera-status" class="rounded bg-stone-100 px-3 py-1.5 text-sm text-stone-600">Menunggu kamera dibuka</span>
                </div>
            </section>

            <section class="panel p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-stone-900">Unggah Foto</h2>
                <form id="upload-form" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="label" for="upload-image">Foto Pertemuan</label>
                        <!-- <input id="upload-image" name="image" type="file" class="input" accept="image/*"> -->
                        <input id="upload-image" name="image" type="file" class="input" accept="image/*" multiple required>
                        <p class="hint mt-1">Maksimal 10 MB per foto.</p>
                        <p id="upload-status" class="mt-2 whitespace-pre-line text-sm text-stone-600"></p>
                    </div>
                    <button type="submit" class="btn-secondary">Kenali Wajah dari Foto</button>
                </form>
            </section>

            <section class="panel p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">Hasil Pengenalan</h2>
                    </div>
                    <form action="{{ route($routeBase.'.pertemuans.absensi.save', $pertemuan) }}" method="POST" id="recognition-save-form">
                        @csrf
                        <div id="result-fields"></div>
                        <button type="submit" class="btn-primary">Simpan Absensi</button>
                    </form>
                </div>
                <div id="recognition-results" class="mt-5 rounded-md border border-line bg-paper p-4 text-sm text-stone-600">
                    Belum ada hasil pengenalan.
                </div>
            </section>
        </div>

        <section class="panel p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Absensi Manual</h2>
                </div>
                <a href="{{ route($routeBase.'.pertemuans.show', $pertemuan) }}" class="btn-secondary">Kembali</a>
            </div>

            <form action="{{ route($routeBase.'.pertemuans.absensi.manual', $pertemuan) }}" method="POST" class="mt-6">
                @csrf
                <div class="divide-y divide-line border-y border-line">
                    @foreach ($pertemuan->kehadirans as $kehadiran)
                        <div class="flex flex-col gap-3 py-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <p class="font-medium text-stone-900">{{ $kehadiran->jemaat->nama }}</p>
                                <p class="truncate text-sm text-stone-600">{{ $kehadiran->jemaat->email }}</p>
                            </div>
                            <div class="grid w-full grid-cols-4 gap-1.5 lg:w-[300px]">
                                @foreach (['hadir', 'izin', 'sakit', 'alpha'] as $status)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="attendance[{{ $kehadiran->id }}][status]" value="{{ $status }}" class="peer sr-only" @checked($kehadiran->status_kehadiran === $status)>
                                        <span class="flex min-h-11 items-center justify-center rounded-md border border-line-strong bg-white text-sm font-semibold text-stone-700 transition peer-checked:border-[var(--color-brand-500)] peer-checked:bg-[var(--color-brand-500)] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--color-brand-500)]/40 sm:min-h-10">{{ ucfirst($status) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="submit" class="btn-primary mt-5 w-full">Simpan Absensi Manual</button>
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
                resultsBox.className = 'mt-5 rounded-md border border-line bg-paper p-4 text-sm text-stone-600';
                resultsBox.innerHTML = '<p>Tidak ada wajah yang terdeteksi pada gambar ini.</p>';
                resultFields.innerHTML = '';
                return;
            }

            resultsBox.className = 'mt-5 divide-y divide-line border-y border-line text-sm';
            resultsBox.innerHTML = faces.map((face, index) => {
                const name = face.matched ? (face.identity?.nama || 'Jemaat') : 'Tamu';
                const score = face.score ? Number(face.score).toFixed(2) : '-';
                return `
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <p class="font-semibold text-stone-900">${name}</p>
                        <p class="text-sm text-stone-600"><span class="tabular-nums">${score}</span> · ${face.matched ? 'Dikenali' : 'Tidak dikenali'}</p>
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

            // const payload = await response.json();

            // if (!response.ok) {
            //     resultsBox.innerHTML = `<p class="text-rose-600">${payload.message || 'Permintaan gagal diproses.'}</p>`;
            //     return;
            // }

            // renderResults(payload);
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(payload.message || 'Permintaan gagal diproses.');
            }

            return payload;
        }

        // Jemaat yang dikenali di beberapa foto cukup satu kali, ambil skor tertinggi.
        // Wajah tamu tidak bisa dibandingkan antar foto, jadi semuanya dipertahankan.
        function mergeFaces(faces) {
            const recognized = new Map();
            const guests = [];

            faces.forEach((face) => {
                if (!face.matched) {
                    guests.push(face);
                    return;
                }

                const existing = recognized.get(face.identity.jemaat_id);
                if (!existing || face.score > existing.score) {
                    recognized.set(face.identity.jemaat_id, face);
                }
            });

            return [...recognized.values(), ...guests];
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

            cameraStatus.textContent = 'Memproses...';

            // await postRecognition('{{ route($routeBase.'.pertemuans.recognize-camera', $pertemuan) }}', JSON.stringify({
            //     image: hiddenCanvas.toDataURL('image/jpeg', 0.9),
            // }));
            try {
                renderResults(await postRecognition('{{ route($routeBase.'.pertemuans.recognize-camera', $pertemuan) }}', JSON.stringify({
                    image: hiddenCanvas.toDataURL('image/jpeg', 0.9),
                })));
                cameraStatus.textContent = 'Selesai';
            } catch (error) {
                cameraStatus.textContent = error.message;
            }
        });

        // uploadForm?.addEventListener('submit', async (event) => {
        //     event.preventDefault();
        //     const formData = new FormData(uploadForm);
        //     await postRecognition('{{ route($routeBase.'.pertemuans.recognize-upload', $pertemuan) }}', formData, false);
        // });
                uploadForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            const files = [...document.getElementById('upload-image').files];
            const uploadStatus = document.getElementById('upload-status');
            const submitButton = uploadForm.querySelector('button[type="submit"]');
            const faces = [];
            const errors = [];

            submitButton.disabled = true;
            resultFields.innerHTML = '';

            for (const [index, file] of files.entries()) {
                uploadStatus.textContent = `Memproses foto ${index + 1} dari ${files.length}...`;

                const formData = new FormData(uploadForm);
                formData.set('image', file);

                try {
                    const payload = await postRecognition('{{ route($routeBase.'.pertemuans.recognize-upload', $pertemuan) }}', formData, false);
                    faces.push(...(payload.data?.faces || []));
                } catch (error) {
                    errors.push(`${file.name}: ${error.message}`);
                }
            }

            renderResults({ data: { faces: mergeFaces(faces) } });
            uploadStatus.textContent = [`${files.length - errors.length} dari ${files.length} foto berhasil diproses.`, ...errors].join('\n');
            submitButton.disabled = false;
        });
    </script>
@endpush
