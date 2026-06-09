<?php

namespace App\Http\Controllers;

use App\Models\Pertemuan;
use App\Models\UnknownFace;
use App\Support\AttendanceService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {
    }

    public function show(Pertemuan $pertemuan): View
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $pertemuan->load(['komsel', 'kehadirans.jemaat', 'unknownFaces']);

        return view('pertemuans.absensi', [
            'pertemuan' => $pertemuan,
            'routeBase' => auth()->user()->role,
        ]);
    }

    public function recognizeFromCamera(Request $request, Pertemuan $pertemuan): JsonResponse
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $validated = $request->validate([
            'image' => ['required', 'string'],
        ]);

        if (blank(config('services.flask_api.url'))) {
            return response()->json([
                'success' => false,
                'message' => 'Flask API belum dikonfigurasi. Endpoint Laravel sudah siap, backend Python bisa dilanjutkan nanti.',
            ], 422);
        }

        $imageData = base64_decode((string) preg_replace('#^data:image/\w+;base64,#i', '', $validated['image']));

        try {
            $response = Http::timeout((int) config('services.flask_api.timeout', 20))
                ->attach('image', $imageData, 'capture.jpg')
                ->post(rtrim(config('services.flask_api.url'), '/').'/api/recognize-faces', [
                    'komsel_id' => $pertemuan->komsel_id,
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi Flask API.',
            ], 502);
        }

        return response()->json($response->json(), $response->status());
    }

    public function recognizeFromUpload(Request $request, Pertemuan $pertemuan): JsonResponse
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $request->validate([
            'image' => ['required', 'image', 'max:10240'],
        ]);

        if (blank(config('services.flask_api.url'))) {
            return response()->json([
                'success' => false,
                'message' => 'Flask API belum dikonfigurasi. Fitur upload sudah disiapkan di sisi Laravel.',
            ], 422);
        }

        try {
            $response = Http::timeout((int) config('services.flask_api.timeout', 20))
                ->attach(
                    'image',
                    file_get_contents($request->file('image')->getRealPath()),
                    $request->file('image')->getClientOriginalName(),
                )
                ->post(rtrim(config('services.flask_api.url'), '/').'/api/batch-recognize', [
                    'komsel_id' => $pertemuan->komsel_id,
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi Flask API.',
            ], 502);
        }

        return response()->json($response->json(), $response->status());
    }

    public function save(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $validated = $request->validate([
            'results' => ['required', 'array'],
        ]);

        foreach ($validated['results'] as $result) {
            if (($result['matched'] ?? false) && ! empty($result['jemaat_id'])) {
                $pertemuan->kehadirans()
                    ->where('jemaat_id', $result['jemaat_id'])
                    ->update([
                        'status_kehadiran' => 'hadir',
                        'waktu_kehadiran' => now(),
                        'confidence_score' => $result['score'] ?? null,
                    ]);

                continue;
            }

            if (! empty($result['image_path'])) {
                $scores = $result['all_scores'] ?? null;

                if (is_string($scores)) {
                    $decoded = json_decode($scores, true);
                    $scores = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
                }

                UnknownFace::create([
                    'pertemuan_id' => $pertemuan->id,
                    'image_path' => $result['image_path'],
                    'top_similarity_score' => $result['top_similarity_score'] ?? ($result['score'] ?? null),
                    'similarity_scores' => $scores,
                ]);
            }
        }

        $this->attendanceService->recalculatePertemuan($pertemuan->fresh('kehadirans'));

        return redirect()->route(auth()->user()->role.'.pertemuans.show', $pertemuan)
            ->with('success', 'Hasil absensi wajah berhasil disimpan.');
    }

    public function manual(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $validated = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', 'in:hadir,izin,sakit,alpha'],
            'attendance.*.evaluasi' => ['nullable', 'string'],
        ]);

        foreach ($validated['attendance'] as $kehadiranId => $payload) {
            $record = $pertemuan->kehadirans()->whereKey($kehadiranId)->first();

            if (! $record) {
                continue;
            }

            $record->update([
                'status_kehadiran' => $payload['status'],
                'evaluasi' => $payload['evaluasi'] ?? null,
                'waktu_kehadiran' => $payload['status'] === 'hadir' ? ($record->waktu_kehadiran ?? now()) : null,
            ]);
        }

        $this->attendanceService->recalculatePertemuan($pertemuan->fresh('kehadirans'));

        return redirect()->route(auth()->user()->role.'.pertemuans.absensi', $pertemuan)
            ->with('success', 'Absensi manual berhasil disimpan.');
    }

    public function unknownFaces(Pertemuan $pertemuan): View
    {
        Gate::authorize('take-attendance');
        $this->authorize('update', $pertemuan);

        $pertemuan->load('unknownFaces');

        return view('pertemuans.unknown-faces', [
            'pertemuan' => $pertemuan,
            'routeBase' => auth()->user()->role,
        ]);
    }
}
