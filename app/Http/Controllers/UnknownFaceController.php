<?php

namespace App\Http\Controllers;

use App\Models\Face;
use App\Models\UnknownFace;
use App\Models\User;
use App\Support\AttendanceService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class UnknownFaceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function register(Request $request, UnknownFace $unknownFace): RedirectResponse
    {
        Gate::authorize('register-face');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
        ]);

        if ($unknownFace->registered_user_id) {
            return back()->with('error', 'Wajah tamu ini sudah didaftarkan sebagai jemaat.');
        }

        $flaskUrl = config('services.flask_api.url');

        if (blank($flaskUrl)) {
            return back()->with('error', 'Flask API belum dikonfigurasi, wajah tamu tidak bisa didaftarkan.');
        }

        $timeout = (int) config('services.flask_api.timeout', 20);
        $pertemuan = $unknownFace->pertemuan;

        try {
            // Flask membaca user dari DB lewat koneksi sendiri, jadi user harus sudah ter-commit sebelum dipanggil.
            $jemaat = User::create([
                'nama' => $validated['nama'],
                'email' => 'tamu-'.Str::lower(Str::random(12)).'@tamu.invalid',
                'password' => Str::random(32),
                'phone_number' => $validated['phone_number'] ?? null,
                'role' => 'jemaat',
                'status' => 'aktif',
            ]);

            // Storage foto tamu bersifat privat, jadi Flask yang mengambil fotonya sendiri.
            $response = Http::timeout($timeout)
                ->post(rtrim($flaskUrl, '/').'/api/register-face', [
                    'jemaat_id' => $jemaat->id,
                    'source_image_path' => $unknownFace->image_path,
                ]);
        } catch (ConnectionException) {
            isset($jemaat) && $jemaat->delete();

            return back()->withInput()->with('error', 'Gagal terhubung ke Flask API.');
        }

        if (! $response->successful() || ! $response->json('success')) {
            $jemaat->delete();

            return back()->withInput()->with('error', $response->json('message') ?? 'Registrasi wajah gagal diproses.');
        }

        $data = $response->json('data', []);

        DB::transaction(function () use ($jemaat, $pertemuan, $unknownFace, $data): void {
            Face::create([
                'jemaat_id' => $jemaat->id,
                'image_path' => $data['image_path'] ?? '',
                'embedding_vector' => $data['embedding'] ?? [],
                'is_primary' => true,
            ]);

            $jemaat->komsels()->attach($pertemuan->komsel_id);
            $this->attendanceService->syncPertemuanParticipants($pertemuan);

            $pertemuan->kehadirans()->where('jemaat_id', $jemaat->id)->update([
                'status_kehadiran' => 'hadir',
                'waktu_kehadiran' => now(),
            ]);

            $unknownFace->update(['registered_user_id' => $jemaat->id]);

            $this->attendanceService->recalculatePertemuan($pertemuan->fresh('kehadirans'));
        });

        return back()->with('success', 'Tamu berhasil didaftarkan sebagai jemaat dan dicatat hadir pada pertemuan ini.');
    }
}
