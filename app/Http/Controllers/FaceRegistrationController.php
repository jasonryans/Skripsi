<?php

namespace App\Http\Controllers;

use App\Models\Face;
use App\Models\User;
use App\Support\AttendanceService;
use App\Support\FaceImageNormalizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FaceRegistrationController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(): View
    {
        Gate::authorize('register-face');

        $managedIds = $this->attendanceService->managedKomselIds(auth()->user());

        $jemaats = User::whereHas('komsels', fn ($query) => $query->whereIn('komsels.id', $managedIds))
            ->withCount('faces')
            ->with('komsels')
            ->orderBy('nama')
            ->get();

        return view('faces.index', [
            'jemaats' => $jemaats,
            'routeBase' => auth()->user()->role,
        ]);
    }

    public function show(User $jemaat): View
    {
        Gate::authorize('register-face');
        $this->ensureAccessibleJemaat($jemaat);

        $jemaat->load(['faces', 'komsels']);

        return view('faces.show', [
            'jemaat' => $jemaat,
            'routeBase' => auth()->user()->role,
        ]);
    }

    public function store(Request $request, FaceImageNormalizer $imageNormalizer): JsonResponse|RedirectResponse
    {
        Gate::authorize('register-face');

        $validated = $request->validate([
            'jemaat_id' => ['required', 'exists:users,id'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,bmp,webp,heic,heif', 'max:10240'],
        ], [
            'image.uploaded' => 'Foto gagal diunggah. Ukuran foto maksimal 10 MB.',
            'image.mimes' => 'Foto harus berformat JPG, PNG, GIF, BMP, WebP, HEIC, atau HEIF.',
            'image.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        $jemaat = User::findOrFail($validated['jemaat_id']);
        $this->ensureAccessibleJemaat($jemaat);

        $isPrimary = ! Face::where('jemaat_id', $jemaat->id)->exists();
        $flaskUrl = config('services.flask_api.url');

        if (blank($flaskUrl)) {
            $imagePath = $request->file('image')->store('faces/'.$jemaat->id, 'public');

            Face::create([
                'jemaat_id' => $jemaat->id,
                'image_path' => $imagePath,
                'embedding_vector' => [],
                'is_primary' => $isPrimary,
            ]);

            return $this->storeResponse($request, $jemaat, 'warning', 'Flask API belum dikonfigurasi. Foto wajah disimpan lokal sebagai placeholder.');
        }

        $temporaryImagePath = null;

        try {
            $normalizedImage = $imageNormalizer->normalize($request->file('image'));
            $temporaryImagePath = $normalizedImage['temporary_path'];

            $response = Http::timeout((int) config('services.flask_api.timeout', 20))
                ->attach(
                    'image',
                    file_get_contents($normalizedImage['path']),
                    $normalizedImage['filename'],
                )
                ->post(rtrim($flaskUrl, '/').'/api/register-face', [
                    'jemaat_id' => $jemaat->id,
                ]);
        } catch (ConnectionException) {
            return $this->storeResponse($request, $jemaat, 'error', 'Gagal terhubung ke Flask API. Cek konfigurasi backend Python nanti.');
        } catch (\RuntimeException $exception) {
            report($exception);

            return $this->storeResponse($request, $jemaat, 'error', $exception->getMessage());
        } finally {
            if ($temporaryImagePath !== null) {
                File::delete($temporaryImagePath);
            }
        }

        if (! $response->successful() || ! $response->json('success')) {
            return $this->storeResponse($request, $jemaat, 'error', $response->json('message') ?? 'Registrasi wajah gagal diproses.');
        }

        $data = $response->json('data', []);

        Face::create([
            'jemaat_id' => $jemaat->id,
            'image_path' => $data['image_path'] ?? '',
            'embedding_vector' => $data['embedding'] ?? [],
            'is_primary' => $isPrimary,
        ]);

        return $this->storeResponse($request, $jemaat, 'success', 'Wajah jemaat berhasil diregistrasi.');
    }

    public function destroy(Face $face): RedirectResponse
    {
        Gate::authorize('delete', $face);

        $jemaat = $face->jemaat;
        $wasPrimary = $face->is_primary;
        $imagePath = $face->image_path;

        $face->delete();

        if ($wasPrimary) {
            $replacement = Face::where('jemaat_id', $jemaat->id)->oldest()->first();
            if ($replacement) {
                $replacement->update(['is_primary' => true]);
            }
        }

        if ($imagePath && ! str_starts_with($imagePath, 'http')) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route(auth()->user()->role.'.faces.show', $jemaat)
            ->with('success', 'Data wajah berhasil dihapus.');
    }

    private function storeResponse(Request $request, User $jemaat, string $type, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $type === 'error' ? 422 : 200);
        }

        if ($type === 'error') {
            return back()->with('error', $message);
        }

        return redirect()->route(auth()->user()->role.'.faces.show', $jemaat)->with($type, $message);
    }

    private function ensureAccessibleJemaat(User $jemaat): void
    {
        $managedIds = $this->attendanceService->managedKomselIds(auth()->user());

        abort_unless(
            $jemaat->komsels()->whereIn('komsels.id', $managedIds)->exists(),
            403,
            'Jemaat tidak berada dalam komsel yang Anda kelola.',
        );
    }
}
