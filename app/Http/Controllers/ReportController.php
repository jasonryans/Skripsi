<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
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
            'total_jemaat' => User::where('role', 'jemaat')
                ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->whereIn('komsels.id', $managedIds)))
                ->count(),
        ];

        $statusDistribution = collect(['hadir', 'izin', 'sakit', 'alpha'])
            ->mapWithKeys(fn (string $status) => [$status => 0])
            ->merge(
                Kehadiran::query()
                    ->selectRaw('status_kehadiran, COUNT(*) as total')
                    ->whereHas(
                        'pertemuan',
                        fn ($pertemuanQuery) => $pertemuanQuery
                            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('komsel_id', $managedIds))
                            ->tap($inPeriode)
                    )
                    ->groupBy('status_kehadiran')
                    ->pluck('total', 'status_kehadiran')
            )
            ->map(fn ($total) => (int) $total)
            ->all();

        $statusDistributionTotal = array_sum($statusDistribution);

        $averageByKomsel = Komsel::withAvg(['pertemuans' => $inPeriode], 'persentase_kehadiran')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('id', $managedIds))
            ->orderByDesc('pertemuans_avg_persentase_kehadiran')
            ->get();

        return view('reports.dashboard', compact(
            'summary',
            'statusDistribution',
            'statusDistributionTotal',
            'averageByKomsel',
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
        $fourMonths = $this->attendanceService->summaryForUser($jemaat, now()->subMonths(4)->startOfDay());

        return view('reports.jemaat', [
            'jemaat' => $jemaat,
            'overall' => $overall,
            'fourMonths' => $fourMonths,
            'routeBase' => $user->role,
        ]);
    }

    public function eligibility(Request $request): View
    {
        $user = $request->user();
        $routeBase = $user->role;
        $managedIds = $this->attendanceService->managedKomselIds($user);
        $fourMonthsAgo = now()->subMonths(4)->startOfDay();

        $jemaats = User::where('role', 'jemaat')
            ->where('status', 'aktif')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->whereIn('komsels.id', $managedIds)))
            ->when($request->filled('komsel_id'), fn ($query) => $query->whereHas('komsels', fn ($komselQuery) => $komselQuery->where('komsels.id', $request->komsel_id)))
            ->with('komsels')
            ->get()
            ->map(function (User $jemaat) use ($fourMonthsAgo) {
                $summary = $this->attendanceService->summaryForUser($jemaat, $fourMonthsAgo);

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
