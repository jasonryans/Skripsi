<?php

namespace App\Support;

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AttendanceService
{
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

        $kehadirans = $query->get();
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
