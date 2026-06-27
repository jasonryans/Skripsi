<?php

namespace App\Http\Controllers\Jemaat;

use App\Http\Controllers\Controller;
use App\Models\Kehadiran;
use App\Support\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KehadiranController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(Request $request): View
    {
        $jemaat = $request->user();

        $query = Kehadiran::where('jemaat_id', $jemaat->id)
            ->join('pertemuans', 'kehadirans.pertemuan_id', '=', 'pertemuans.id')
            ->select('kehadirans.*')
            ->with('pertemuan.komsel')
            ->orderByDesc('pertemuans.tanggal');

        if ($request->filled('bulan') && $request->filled('tahun')) {
            $query->whereHas('pertemuan', function ($pertemuanQuery) use ($request): void {
                $pertemuanQuery
                    ->whereMonth('tanggal', $request->bulan)
                    ->whereYear('tanggal', $request->tahun);
            });
        }

        if ($request->filled('status')) {
            $query->where('status_kehadiran', $request->status);
        }

        $kehadirans = $query->paginate(10)->withQueryString();
        $overall = $this->attendanceService->summaryForUser($jemaat);
        $fourMonths = $this->attendanceService->summaryForUser($jemaat, now()->subMonths(4)->startOfDay());

        return view('jemaat.kehadiran.index', compact('kehadirans', 'overall', 'fourMonths'));
    }
}
