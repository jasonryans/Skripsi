<?php

namespace App\Http\Controllers;

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use App\Support\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {
    }

    public function dashboard(Request $request): View
    {
        $filters = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $user = $request->user();
        $routeBase = $user->role;
        $managedIds = $this->attendanceService->managedKomselIds($user);
        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? null;

        $inPeriode = fn ($query) => $query
            ->when($tanggalMulai, fn ($query) => $query->whereDate('tanggal', '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn ($query) => $query->whereDate('tanggal', '<=', $tanggalSelesai));

        $periode = match (true) {
            $tanggalMulai && $tanggalSelesai => Carbon::parse($tanggalMulai)->translatedFormat('d M Y').' – '.Carbon::parse($tanggalSelesai)->translatedFormat('d M Y'),
            (bool) $tanggalMulai => 'Sejak '.Carbon::parse($tanggalMulai)->translatedFormat('d M Y'),
            (bool) $tanggalSelesai => 'Hingga '.Carbon::parse($tanggalSelesai)->translatedFormat('d M Y'),
            default => 'Semua waktu',
        };

        $pertemuans = Pertemuan::with('komsel')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('komsel_id', $managedIds))
            ->tap($inPeriode)
            ->get();

        $summary = [
            'total_pertemuan' => $pertemuans->count(),
            'rata_kehadiran' => round((float) $pertemuans->avg('persentase_kehadiran'), 1),
            'total_jemaat' => User::whereIn('role', User::ATTENDEE_ROLES)
                ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->whereIn('komsels.id', $managedIds)))
                ->count(),
        ];

        $komselEvaluasi = Komsel::where('status', 'aktif')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $managedIds))
            ->withCount(['pertemuans' => $inPeriode])
            ->withAvg(['pertemuans' => $inPeriode], 'persentase_kehadiran')
            ->withMax(['pertemuans' => $inPeriode], 'tanggal')
            ->orderBy('pertemuans_count')
            ->orderBy('nama_komsel')
            ->get();

        return view('reports.dashboard', compact(
            'summary',
            'komselEvaluasi',
            'routeBase',
            'periode',
        ));
    }

    public function pertemuan(Pertemuan $pertemuan): View
    {
        $this->authorize('view', $pertemuan);

        $pertemuan->load(['komsel', 'kehadirans.jemaat']);

        return view('reports.pertemuan', [
            'pertemuan' => $pertemuan,
            'routeBase' => auth()->user()->role,
        ]);
    }

    public function jemaat(User $jemaat): View
    {
        $user = auth()->user();

        if (! $user->isAdmin()) {
            abort_unless(
                $jemaat->komsels()->whereIn('komsels.id', $this->attendanceService->managedKomselIds($user))->exists(),
                403,
                'Jemaat tidak berada pada komsel yang Anda kelola.',
            );
        }

        $jemaat->load(['kehadirans.pertemuan.komsel', 'komsels']);
        $overall = $this->attendanceService->summaryForUser($jemaat);
        $recent = $this->attendanceService->recentSummaryForUser($jemaat);

        return view('reports.jemaat', [
            'jemaat' => $jemaat,
            'overall' => $overall,
            'recent' => $recent,
            'routeBase' => $user->role,
        ]);
    }

    public function komsel(Komsel $komsel): View
    {
        $user = auth()->user();

        abort_unless(
            $this->attendanceService->canManageKomsel($user, $komsel->id),
            403,
            'Komsel ini tidak berada dalam pengelolaan Anda.',
        );

        $pertemuans = $komsel->pertemuans()
            ->with('kehadirans')
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(AttendanceService::EVALUATION_MEETINGS)
            ->get()
            ->sortBy(fn (Pertemuan $pertemuan) => [$pertemuan->tanggal->timestamp, $pertemuan->id])
            ->values();

        $statuses = $pertemuans
            ->flatMap(fn (Pertemuan $pertemuan) => $pertemuan->kehadirans)
            ->groupBy('jemaat_id')
            ->map(fn ($kehadirans) => $kehadirans->pluck('status_kehadiran', 'pertemuan_id'));

        $jemaats = $komsel->jemaats()
            ->whereIn('role', User::ATTENDEE_ROLES)
            ->orderBy('nama')
            ->get()
            ->map(function (User $jemaat) use ($statuses) {
                $jemaatStatuses = $statuses->get($jemaat->id, collect());
                $total = $jemaatStatuses->count();
                $hadir = $jemaatStatuses->filter(fn (string $status) => $status === 'hadir')->count();
                $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;

                return [
                    'user' => $jemaat,
                    'statuses' => $jemaatStatuses,
                    'summary' => [
                        'total' => $total,
                        'hadir' => $hadir,
                        'persentase' => $persentase,
                        'eligible' => $persentase >= 50,
                    ],
                ];
            });

        $summary = [
            'total_pertemuan' => $pertemuans->count(),
            'rata_kehadiran' => round((float) $pertemuans->avg('persentase_kehadiran'), 1),
            'jumlah_anggota' => $jemaats->count(),
            'jumlah_eligible' => $jemaats->where('summary.eligible', true)->count(),
        ];

        return view('reports.komsel', [
            'komsel' => $komsel,
            'pertemuans' => $pertemuans,
            'jemaats' => $jemaats,
            'summary' => $summary,
            'periode' => $pertemuans->isEmpty()
                ? 'Belum ada pertemuan'
                : $pertemuans->first()->tanggal->translatedFormat('d M Y').' – '.$pertemuans->last()->tanggal->translatedFormat('d M Y'),
            'routeBase' => $user->role,
        ]);
    }

    public function eligibility(Request $request): View
    {
        $user = $request->user();
        $routeBase = $user->role;
        $managedIds = $this->attendanceService->managedKomselIds($user);

        $jemaats = User::whereIn('role', User::ATTENDEE_ROLES)
            ->where('status', 'aktif')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->whereIn('komsels.id', $managedIds)))
            ->when($request->filled('komsel_id'), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->where('komsels.id', $request->komsel_id)))
            ->with('komsels')
            ->get()
            ->map(function (User $jemaat) {
                $summary = $this->attendanceService->recentSummaryForUser($jemaat);

                return [
                    'user' => $jemaat,
                    'komsel' => $jemaat->komsels->pluck('nama_komsel')->implode(', '),
                    'summary' => $summary,
                ];
            });

        if ($request->get('sort') === 'asc') {
            $jemaats = $jemaats->sortBy('summary.persentase')->values();
        } elseif ($request->get('sort') === 'desc') {
            $jemaats = $jemaats->sortByDesc('summary.persentase')->values();
        }

        $komsels = Komsel::when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $managedIds))
            ->orderBy('nama_komsel')
            ->get();

        return view('reports.eligibility', compact('jemaats', 'komsels', 'routeBase'));
    }
}
