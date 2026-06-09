<?php

namespace App\Http\Controllers;

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Support\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PertemuanController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('manage-pertemuan');

        $user = $request->user();
        $managedIds = $this->attendanceService->managedKomselIds($user);

        $pertemuans = Pertemuan::with('komsel')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('komsel_id', $managedIds))
            ->when($request->filled('komsel_id') && $user->isAdmin(), fn ($query) => $query->where('komsel_id', $request->komsel_id))
            ->when($request->filled('tanggal_mulai'), fn ($query) => $query->whereDate('tanggal', '>=', $request->tanggal_mulai))
            ->when($request->filled('tanggal_selesai'), fn ($query) => $query->whereDate('tanggal', '<=', $request->tanggal_selesai))
            ->orderByDesc('tanggal')
            ->paginate(10)
            ->withQueryString();

        $komsels = Komsel::when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $managedIds))
            ->orderBy('nama_komsel')
            ->get();

        return view('pertemuans.index', [
            'pertemuans' => $pertemuans,
            'komsels' => $komsels,
            'routeBase' => $this->routeBase(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-pertemuan');

        $user = auth()->user();
        $komsels = Komsel::when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $this->attendanceService->managedKomselIds($user)))
            ->orderBy('nama_komsel')
            ->get();

        return view('pertemuans.create', [
            'pertemuan' => new Pertemuan(),
            'komsels' => $komsels,
            'routeBase' => $this->routeBase(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-pertemuan');

        $validated = $request->validate([
            'komsel_id' => ['required', 'exists:komsels,id'],
            'topik_firman' => ['required', 'string', 'max:255'],
            'bahan' => ['nullable', 'string'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        if (! $this->attendanceService->canManageKomsel($request->user(), (int) $validated['komsel_id'])) {
            abort(403, 'Anda tidak berhak mengelola komsel tersebut.');
        }

        $pertemuan = Pertemuan::create([
            ...$validated,
            'total_peserta' => 0,
            'total_hadir' => 0,
            'persentase_kehadiran' => 0,
        ]);

        $this->attendanceService->syncPertemuanParticipants($pertemuan);

        return redirect()->route($this->routeBase().'.pertemuans.show', $pertemuan)
            ->with('success', 'Pertemuan berhasil dibuat dan data kehadiran awal telah disiapkan.');
    }

    public function show(Pertemuan $pertemuan): View
    {
        $this->authorize('view', $pertemuan);

        $pertemuan->load(['komsel', 'kehadirans.jemaat', 'unknownFaces']);

        return view('pertemuans.show', [
            'pertemuan' => $pertemuan,
            'routeBase' => $this->routeBase(),
        ]);
    }

    public function edit(Pertemuan $pertemuan): View
    {
        $this->authorize('update', $pertemuan);

        $user = auth()->user();
        $komsels = Komsel::when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $this->attendanceService->managedKomselIds($user)))
            ->orderBy('nama_komsel')
            ->get();

        return view('pertemuans.edit', [
            'pertemuan' => $pertemuan,
            'komsels' => $komsels,
            'routeBase' => $this->routeBase(),
        ]);
    }

    public function update(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        $this->authorize('update', $pertemuan);

        $validated = $request->validate([
            'komsel_id' => ['required', 'exists:komsels,id'],
            'topik_firman' => ['required', 'string', 'max:255'],
            'bahan' => ['nullable', 'string'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
            'catatan' => ['nullable', 'string'],
        ]);

        if (! $this->attendanceService->canManageKomsel($request->user(), (int) $validated['komsel_id'])) {
            abort(403, 'Anda tidak berhak mengelola komsel tersebut.');
        }

        $pertemuan->update($validated);
        $this->attendanceService->syncPertemuanParticipants($pertemuan);

        return redirect()->route($this->routeBase().'.pertemuans.show', $pertemuan)
            ->with('success', 'Data pertemuan berhasil diperbarui.');
    }

    public function destroy(Pertemuan $pertemuan): RedirectResponse
    {
        $this->authorize('delete', $pertemuan);

        $pertemuan->delete();

        return redirect()->route($this->routeBase().'.pertemuans.index')
            ->with('success', 'Pertemuan berhasil dihapus.');
    }

    public function updateKehadiran(Request $request, Pertemuan $pertemuan): RedirectResponse
    {
        $this->authorize('update', $pertemuan);

        $validated = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status_kehadiran' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpha'])],
            'attendance.*.evaluasi' => ['nullable', 'string'],
        ]);

        foreach ($validated['attendance'] as $kehadiranId => $row) {
            $record = $pertemuan->kehadirans()->whereKey($kehadiranId)->first();

            if (! $record) {
                continue;
            }

            $record->update([
                'status_kehadiran' => $row['status_kehadiran'],
                'evaluasi' => $row['evaluasi'] ?? null,
                'waktu_kehadiran' => $row['status_kehadiran'] === 'hadir' ? ($record->waktu_kehadiran ?? now()) : null,
            ]);
        }

        $this->attendanceService->recalculatePertemuan($pertemuan->fresh('kehadirans'));

        return redirect()->route($this->routeBase().'.pertemuans.show', $pertemuan)
            ->with('success', 'Data kehadiran manual berhasil diperbarui.');
    }

    private function routeBase(): string
    {
        return auth()->user()->role;
    }
}
