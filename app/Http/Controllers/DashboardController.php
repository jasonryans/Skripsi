<?php

namespace App\Http\Controllers;

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use App\Support\AttendanceService;
use App\Support\RoleRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function redirect(): RedirectResponse
    {
        return redirect()->route(RoleRoute::dashboard(auth()->user()));
    }

    public function adminDashboard(): View
    {
        $recentPertemuans = Pertemuan::with('komsel')->latest('tanggal')->limit(5)->get();
        $thisMonth = fn ($query) => $query->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year);
        $komselActivity = Komsel::where('status', 'aktif')
            ->withCount(['pertemuans as pertemuan_bulan_ini_count' => $thisMonth])
            ->withMax('pertemuans', 'tanggal')
            ->orderBy('pertemuan_bulan_ini_count')
            ->orderBy('nama_komsel')
            ->get();

        $stats = [
            'total_jemaat' => User::whereIn('role', User::ATTENDEE_ROLES)->where('status', 'aktif')->count(),
            'total_komsel' => Komsel::where('status', 'aktif')->count(),
            'pertemuan_bulan_ini' => Pertemuan::query()->tap($thisMonth)->count(),
            'rata_kehadiran' => round((float) Pertemuan::query()->tap($thisMonth)->avg('persentase_kehadiran'), 1),
            'jemaat_kehadiran_rendah' => $this->attendanceService->lowAttendanceCount(),
        ];

        $trend = $this->monthlyTrend(Pertemuan::query()->get());

        return view('admin.dashboard.index', compact('stats', 'recentPertemuans', 'komselActivity', 'trend'));
    }

    public function pemimpinDashboard(): View
    {
        return $this->leaderDashboard('pemimpin');
    }

    public function sekretarisDashboard(): View
    {
        return $this->leaderDashboard('sekretaris');
    }

    public function jemaatDashboard(): View
    {
        $user = auth()->user();
        $overall = $this->attendanceService->summaryForUser($user);
        $recent = $this->attendanceService->recentSummaryForUser($user);
        $recentAttendances = $user->kehadirans()
            ->select('kehadirans.*')
            ->join('pertemuans', 'kehadirans.pertemuan_id', '=', 'pertemuans.id')
            ->with('pertemuan.komsel')
            ->orderBy('pertemuans.tanggal', 'desc')
            ->limit(10)
            ->get();

        $upcomingPertemuans = Pertemuan::with('komsel')
            ->whereIn('komsel_id', $user->komsels()->pluck('komsels.id'))
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->limit(5)
            ->get();

        return view('jemaat.dashboard.index', compact('overall', 'recent', 'recentAttendances', 'upcomingPertemuans'));
    }

    private function leaderDashboard(string $role): View
    {
        $user = auth()->user();
        $managedKomsels = $user->komsels()->with('jemaats')->get();
        $managedIds = $managedKomsels->pluck('id');
        $managedKomsel = $managedKomsels->first();
        $fourMonthsStart = $this->fourMonthsStart();

        $pertemuans = Pertemuan::with('komsel')
            ->whereIn('komsel_id', $managedIds)
            ->latest('tanggal')
            ->get();
        $recentPeriodPertemuans = $pertemuans
            ->filter(fn(Pertemuan $pertemuan) => $pertemuan->tanggal->greaterThanOrEqualTo($fourMonthsStart))
            ->values();

        $stats = [
            'jumlah_anggota' => $managedKomsels
                ->flatMap(fn(Komsel $komsel) => $komsel->jemaats)
                ->whereIn('role', User::ATTENDEE_ROLES)
                ->where('status', 'aktif')
                ->unique('id')
                ->count(),
            'total_kehadiran' => (int) $recentPeriodPertemuans->sum('total_hadir'),
            'pertemuan_bulan_ini' => $pertemuans->filter(fn($pertemuan) => Carbon::parse($pertemuan->tanggal)->isCurrentMonth())->count(),
            'rata_kehadiran' => round((float) $recentPeriodPertemuans->avg('persentase_kehadiran'), 1),
        ];

        $trend = $this->monthlyTrend($recentPeriodPertemuans);

        $members = $managedKomsels
            ->flatMap(fn(Komsel $komsel) => $komsel->jemaats)
            ->whereIn('role', User::ATTENDEE_ROLES)
            ->where('status', 'aktif')
            ->unique('id')
            ->map(fn(User $jemaat) => [
                'user' => $jemaat,
                'summary' => $this->attendanceService->recentSummaryForUser($jemaat),
            ])
            ->sortBy([['summary.persentase', 'asc'], ['user.nama', 'asc']]);

        // Aktif = persentase kehadiran (16 pertemuan terakhir) minimal 50%, sama dengan halaman laporan persentase.
        $activeMembers = $members->filter(fn(array $row) => $row['summary']['eligible'])->values();
        $lowAttendanceMembers = $members->reject(fn(array $row) => $row['summary']['eligible'])->values();

        $managedKomselLabel = $managedKomsels->isEmpty()
            ? 'Komsel belum ditetapkan'
            : ($managedKomsels->count() === 1
                ? $managedKomsel?->nama_komsel
                : $managedKomsels->pluck('nama_komsel')->implode(', '));

        return view($role . '.dashboard.index', compact(
            'managedKomsel',
            'managedKomselLabel',
            'stats',
            'trend',
            'activeMembers',
            'lowAttendanceMembers',
        ));
    }

    private function monthlyTrend(Collection $pertemuans): array
    {
        $months = collect(range(3, 1))
            ->map(fn(int $offset) => now()->subMonths($offset)->startOfMonth())
            ->push(now()->startOfMonth());

        $data = [];

        foreach ($months as $month) {
            $data[] = round((float) $pertemuans
                ->filter(fn(Pertemuan $pertemuan) => $pertemuan->tanggal->isSameMonth($month))
                ->avg('persentase_kehadiran'), 1);
        }

        return [
            'labels' => $months->map(fn(Carbon $month) => $month->translatedFormat('M Y'))->values()->all(),
            'data' => $data,
        ];
    }

    private function fourMonthsStart(): Carbon
    {
        return now()->subMonths(3)->startOfMonth();
    }
}
