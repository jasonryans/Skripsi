@extends('layouts.app')

@section('title', 'Registrasi Wajah Jemaat')
@section('page_heading', 'Registrasi Wajah '.$jemaat->nama)

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
        <section class="panel p-4 sm:p-6">
            <h2 class="text-lg font-semibold text-stone-900">Tambah Sampel Wajah</h2>
            <form action="{{ route($routeBase.'.faces.store') }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="jemaat_id" value="{{ $jemaat->id }}">

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="rounded-md border border-line bg-stone-950 p-3">
                        <video id="face-camera" class="aspect-video w-full rounded-md object-cover" autoplay playsinline muted></video>
                    </div>
                    <div class="rounded-md border border-line bg-stone-50 p-3">
                        <canvas id="face-preview" class="aspect-video w-full rounded-md bg-stone-100"></canvas>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="button" id="open-face-camera" class="btn-secondary">Buka Kamera</button>
                    <button type="button" id="capture-face" class="btn-secondary">Capture ke Upload</button>
                </div>

                <div>
                    <label for="image" class="label">Upload Foto Wajah</label>
                    <!-- <input id="image" name="image" type="file" class="input" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.heic,.heif,image/*" required> -->
                    <input id="image" name="image" type="file" class="input" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.heic,.heif,image/*" multiple required>
                    <p class="hint mt-1">Format: JPG, PNG, GIF, BMP, WebP, HEIC, atau HEIF. Maksimal 10 MB.</p>
                    @error('image')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary">Simpan Registrasi Wajah</button>
            </form>
        </section>

        <section class="panel overflow-hidden">
            <div class="border-b border-line px-6 py-4">
                <h2 class="text-lg font-semibold text-stone-900">Wajah Tersimpan</h2>
            </div>
            <div class="divide-y divide-line">
                @forelse ($jemaat->faces as $face)
                    <div class="px-6 py-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="font-medium text-stone-900">{{ $face->is_primary ? 'Primary Face' : 'Face Sample' }}</p>
                            </div>
                            <form action="{{ route($routeBase.'.faces.destroy', $face) }}" method="POST" data-swal-confirm="Data wajah ini akan dihapus secara permanen." data-swal-title="Hapus data wajah?" data-swal-confirm-button="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger px-3 py-2 text-xs">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada sampel wajah tersimpan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <canvas id="face-canvas" class="hidden"></canvas>
@endsection

@push('scripts')
    <script>
        const faceVideo = document.getElementById('face-camera');
        const facePreview = document.getElementById('face-preview');
        const faceCanvas = document.getElementById('face-canvas');
        const openFaceCamera = document.getElementById('open-face-camera');
        const captureFace = document.getElementById('capture-face');
        const fileInput = document.getElementById('image');

        openFaceCamera?.addEventListener('click', async () => {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { width: 1280, height: 720, facingMode: 'user' } });
            faceVideo.srcObject = stream;
        });

        captureFace?.addEventListener('click', () => {
            faceCanvas.width = faceVideo.videoWidth || 1280;
            faceCanvas.height = faceVideo.videoHeight || 720;
            faceCanvas.getContext('2d').drawImage(faceVideo, 0, 0);

            facePreview.width = faceCanvas.width;
            facePreview.height = faceCanvas.height;
            facePreview.getContext('2d').drawImage(faceCanvas, 0, 0);

            faceCanvas.toBlob((blob) => {
        //         const file = new File([blob], 'captured-face.jpg', { type: 'image/jpeg' });
        //         const transfer = new DataTransfer();
        //         transfer.items.add(file);
        //         fileInput.files = transfer.files;
        //     }, 'image/jpeg', 0.92);
        // });
                    const file = new File([blob], `captured-face-${fileInput.files.length + 1}.jpg`, { type: 'image/jpeg' });
                    const transfer = new DataTransfer();
                    [...fileInput.files, file].forEach((item) => transfer.items.add(item));
                    fileInput.files = transfer.files;
                }, 'image/jpeg', 0.92);
            });

            fileInput.form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const form = event.target;
                const submitButton = form.querySelector('button[type="submit"]');
                const submitLabel = submitButton.textContent;
                const files = [...fileInput.files];
                const messages = new Set();
                let saved = 0;

                submitButton.disabled = true;

                for (const [index, file] of files.entries()) {
                    submitButton.textContent = `Memproses foto ${index + 1} dari ${files.length}...`;

                    const formData = new FormData(form);
                    formData.set('image', file);

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json' },
                            body: formData,
                        });
                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(payload.message || 'Permintaan gagal diproses.');
                        }

                        saved++;
                        messages.add(payload.message);
                    } catch (error) {
                        messages.add(`${file.name}: ${error.message}`);
                    }
                }

                submitButton.disabled = false;
                submitButton.textContent = submitLabel;

                const detail = document.createElement('div');
                detail.style.whiteSpace = 'pre-line';
                detail.textContent = [...messages].join('\n');

                await Swal.fire({
                    icon: saved === files.length ? 'success' : 'warning',
                    title: `${saved} dari ${files.length} foto tersimpan`,
                    html: detail,
                    confirmButtonColor: '#8d6b2d',
                });

                if (saved > 0) {
                    window.location.reload();
                }
            });
    </script>
@endpush
