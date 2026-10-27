<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use App\Support\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function recentKomsel(): Komsel
{
    return Komsel::create(['nama_komsel' => 'Komsel Recent', 'wilayah' => 'Utara', 'status' => 'aktif']);
}

function recentAttendance(Komsel $komsel, User $jemaat, string $tanggal, string $status): void
{
    $pertemuan = Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => $tanggal,
        'tanggal' => $tanggal,
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 0,
        'total_hadir' => 0,
        'total_peserta' => 1,
    ]);

    Kehadiran::create(['pertemuan_id' => $pertemuan->id, 'jemaat_id' => $jemaat->id, 'status_kehadiran' => $status]);
}

it('only counts the 16 most recent meetings', function () {
    Carbon::setTestNow('2026-10-24 10:00:00');
    $komsel = recentKomsel();
    $jemaat = User::factory()->create();

    // 4 pertemuan lama (alpha) lalu 16 pertemuan terbaru (hadir)
    foreach (range(1, 4) as $i) {
        recentAttendance($komsel, $jemaat, Carbon::parse('2026-01-01')->addWeeks($i)->toDateString(), 'alpha');
    }
    foreach (range(1, 16) as $i) {
        recentAttendance($komsel, $jemaat, Carbon::parse('2026-05-01')->addWeeks($i)->toDateString(), 'hadir');
    }

    $summary = app(AttendanceService::class)->recentSummaryForUser($jemaat);

    expect($summary)->toMatchArray(['total' => 16, 'hadir' => 16, 'persentase' => 100.0, 'eligible' => true]);

    Carbon::setTestNow();
});

it('skips empty months instead of shrinking the sample', function () {
    Carbon::setTestNow('2026-10-24 10:00:00');
    $komsel = recentKomsel();
    $jemaat = User::factory()->create();

    // Pertemuan berhenti sejak Maret (>4 bulan lalu), semuanya masih masuk 16 terakhir.
    foreach (range(1, 8) as $i) {
        recentAttendance($komsel, $jemaat, Carbon::parse('2026-01-01')->addWeeks($i)->toDateString(), $i <= 4 ? 'hadir' : 'alpha');
    }

    $summary = app(AttendanceService::class)->recentSummaryForUser($jemaat);

    expect($summary)->toMatchArray(['total' => 8, 'hadir' => 4, 'persentase' => 50.0, 'eligible' => true]);

    Carbon::setTestNow();
});

it('ignores future meetings and uses what exists when under 16', function () {
    Carbon::setTestNow('2026-10-24 10:00:00');
    $komsel = recentKomsel();
    $jemaat = User::factory()->create();

    recentAttendance($komsel, $jemaat, '2026-10-10', 'hadir');
    recentAttendance($komsel, $jemaat, '2026-10-17', 'alpha');
    recentAttendance($komsel, $jemaat, '2026-11-07', 'alpha');

    $summary = app(AttendanceService::class)->recentSummaryForUser($jemaat);

    expect($summary)->toMatchArray(['total' => 2, 'hadir' => 1, 'persentase' => 50.0]);
    expect($summary['periode_mulai'])->toBe('2026-10-10');
    expect($summary['periode_selesai'])->toBe('2026-10-17');

    Carbon::setTestNow();
});

it('counts low-attendance jemaat from their last 16 meetings only', function () {
    Carbon::setTestNow('2026-10-24 10:00:00');
    $komsel = recentKomsel();
    $membaik = User::factory()->create();
    $menurun = User::factory()->create();

    foreach (range(1, 4) as $i) {
        recentAttendance($komsel, $membaik, Carbon::parse('2026-01-01')->addWeeks($i)->toDateString(), 'alpha');
    }
    foreach (range(1, 16) as $i) {
        $tanggal = Carbon::parse('2026-05-01')->addWeeks($i)->toDateString();
        recentAttendance($komsel, $membaik, $tanggal, 'hadir');
        recentAttendance($komsel, $menurun, $tanggal, $i <= 4 ? 'hadir' : 'alpha');
    }

    expect(app(AttendanceService::class)->lowAttendanceCount())->toBe(1);

    Carbon::setTestNow();
});
