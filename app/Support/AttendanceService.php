<?php

namespace App\Support;

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AttendanceService
{
    public const EVALUATION_MEETINGS = 16;

    public function managedKomselIds(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Komsel::query()->pluck('id');
        }

        return $user->komsels()->pluck('komsels.id');
    }

    public function canManageKomsel(User $user, int $komselId): bool
    {
        return $user->isAdmin() || $user->komsels()->whereKey($komselId)->exists();
    }

    public function summaryForUser(User $user, ?CarbonInterface $since = null): array
    {
        $query = $user->kehadirans()->with('pertemuan.komsel');

        if ($since) {
            $query->whereHas('pertemuan', function ($pertemuanQuery) use ($since): void {
                $pertemuanQuery->whereDate('tanggal', '>=', $since->toDateString());
            });
        }

        return $this->summarize($query->get());
    }

    /**
     * Ringkasan dari N pertemuan terakhir jemaat (tanggal <= hari ini). Bulan tanpa
     * pertemuan otomatis terlewati karena yang dihitung adalah pertemuan, bukan bulan.
     */
    public function recentSummaryForUser(User $user, int $limit = self::EVALUATION_MEETINGS): array
    {
        $kehadirans = $this->recentKehadiranQuery($user->kehadirans()->getQuery())
            ->limit($limit)
            ->get();

        return $this->summarize($kehadirans) + [
            'periode_mulai' => $kehadirans->isEmpty() ? null : Carbon::parse($kehadirans->min('tanggal_pertemuan'))->toDateString(),
            'periode_selesai' => $kehadirans->isEmpty() ? null : Carbon::parse($kehadirans->max('tanggal_pertemuan'))->toDateString(),
        ];
    }

    /**
     * Jumlah jemaat aktif yang persentase kehadirannya (N pertemuan terakhir) di bawah syarat eligible.
     */
    public function lowAttendanceCount(int $limit = self::EVALUATION_MEETINGS): int
    {
        return $this->recentKehadiranQuery(Kehadiran::query())
            ->join('users', 'kehadirans.jemaat_id', '=', 'users.id')
            ->whereIn('users.role', User::ATTENDEE_ROLES)
            ->where('users.status', 'aktif')
            ->get()
            ->groupBy('jemaat_id')
            ->filter(fn (Collection $rows) => ! $this->summarize($rows->take($limit))['eligible'])
            ->count();
    }

    private function recentKehadiranQuery(Builder $query): Builder
    {
        return $query
            ->select('kehadirans.*', 'pertemuans.tanggal as tanggal_pertemuan')
            ->join('pertemuans', 'kehadirans.pertemuan_id', '=', 'pertemuans.id')
            ->whereDate('pertemuans.tanggal', '<=', now()->toDateString())
            ->orderByDesc('pertemuans.tanggal')
            ->orderByDesc('pertemuans.id');
    }

    private function summarize(Collection $kehadirans): array
    {
        $total = $kehadirans->count();
        $hadir = $kehadirans->where('status_kehadiran', 'hadir')->count();
        $izin = $kehadirans->where('status_kehadiran', 'izin')->count();
        $sakit = $kehadirans->where('status_kehadiran', 'sakit')->count();
        $alpha = $kehadirans->where('status_kehadiran', 'alpha')->count();
        $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,
            'persentase' => $persentase,
            'eligible' => $persentase >= 50,
        ];
    }

    public function syncPertemuanParticipants(Pertemuan $pertemuan): void
    {
        $pertemuan->load('komsel');

        $memberIds = $pertemuan->komsel->jemaats()->pluck('users.id');
        $existing = $pertemuan->kehadirans()->pluck('id', 'jemaat_id');

        foreach ($memberIds as $memberId) {
            if (! $existing->has($memberId)) {
                Kehadiran::create([
                    'pertemuan_id' => $pertemuan->id,
                    'jemaat_id' => $memberId,
                    'status_kehadiran' => 'alpha',
                ]);
            }
        }

        if ($memberIds->isEmpty()) {
            $pertemuan->kehadirans()->delete();
        } else {
            $pertemuan->kehadirans()->whereNotIn('jemaat_id', $memberIds)->delete();
        }

        $pertemuan->update([
            'total_peserta' => $memberIds->count(),
        ]);

        $this->recalculatePertemuan($pertemuan->fresh('kehadirans'));
    }

    public function recalculatePertemuan(Pertemuan $pertemuan): void
    {
        $totalPeserta = $pertemuan->kehadirans()->count();
        $totalHadir = $pertemuan->kehadirans()->where('status_kehadiran', 'hadir')->count();

        $pertemuan->update([
            'total_peserta' => $totalPeserta,
            'total_hadir' => $totalHadir,
            'persentase_kehadiran' => $totalPeserta > 0 ? round(($totalHadir / $totalPeserta) * 100, 1) : 0,
        ]);
    }
}
