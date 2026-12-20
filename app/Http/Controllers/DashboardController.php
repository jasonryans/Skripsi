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

        $trend = $this->weeklyTrend();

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

        $pertemuans = Pertemuan::with('komsel')
            ->whereIn('komsel_id', $managedIds)
            ->latest('tanggal')
            ->get();
        $recentPeriodPertemuans = $this->recentPertemuans($pertemuans);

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

        $trend = $this->recentMeetingsTrend($recentPeriodPertemuans);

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

    /**
     * N pertemuan terakhir yang sudah berlangsung, urut dari tanggal terlama ke terbaru.
     */
    private function recentPertemuans(Collection $pertemuans): Collection
    {
        return $pertemuans
            ->filter(fn(Pertemuan $pertemuan) => $pertemuan->tanggal->lte(now()))
            ->sortByDesc('tanggal')
            ->take(AttendanceService::EVALUATION_MEETINGS)
            ->sortBy('tanggal')
            ->values();
    }

    /**
     * Rata-rata persentase kehadiran semua komsel per minggu (Senin-Minggu) selama 16 minggu terakhir,
     * termasuk minggu berjalan. Minggu tanpa pertemuan bernilai null agar tampil kosong di grafik.
     */
    private function weeklyTrend(int $weeks = 16): array
    {
        $start = now()->startOfWeek()->subWeeks($weeks - 1);

        $byWeek = Pertemuan::query()
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', now()->toDateString())
            ->get(['tanggal', 'persentase_kehadiran'])
            ->groupBy(fn(Pertemuan $pertemuan) => $pertemuan->tanggal->copy()->startOfWeek()->toDateString());

        $weekStarts = collect(range(0, $weeks - 1))->map(fn(int $i) => $start->copy()->addWeeks($i));

        return [
            'labels' => $weekStarts->map(fn(Carbon $week) => $week->translatedFormat('d M'))->all(),
            'data' => $weekStarts->map(function (Carbon $week) use ($byWeek) {
                $pertemuans = $byWeek->get($week->toDateString());

                return $pertemuans ? round((float) $pertemuans->avg('persentase_kehadiran'), 1) : null;
            })->all(),
        ];
    }

    private function recentMeetingsTrend(Collection $pertemuans): array
    {
        return [
            'labels' => $pertemuans->map(fn(Pertemuan $pertemuan) => $pertemuan->tanggal->translatedFormat('d M'))->all(),
            'data' => $pertemuans->map(fn(Pertemuan $pertemuan) => (float) $pertemuan->persentase_kehadiran)->all(),
        ];
    }
}
