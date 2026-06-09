<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('builds status distribution for pemimpin reports from managed komsels only', function () {
    $pemimpin = User::factory()->create([
        'role' => 'pemimpin',
    ]);

    $managedKomsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $otherKomsel = Komsel::create([
        'nama_komsel' => 'Komsel Beta',
        'wilayah' => 'Selatan',
        'status' => 'aktif',
    ]);

    $pemimpin->komsels()->attach($managedKomsel->id);

    $managedPertemuan = Pertemuan::create([
        'komsel_id' => $managedKomsel->id,
        'topik_firman' => 'Managed Meeting',
        'tanggal' => '2026-06-08',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 75,
        'total_hadir' => 3,
        'total_peserta' => 4,
    ]);

    $otherPertemuan = Pertemuan::create([
        'komsel_id' => $otherKomsel->id,
        'topik_firman' => 'Other Meeting',
        'tanggal' => '2026-06-09',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 100,
        'total_hadir' => 1,
        'total_peserta' => 1,
    ]);

    $managedMembers = User::factory()->count(4)->create();
    $otherMember = User::factory()->create();

    foreach ([
        [$managedMembers[0], 'hadir'],
        [$managedMembers[1], 'hadir'],
        [$managedMembers[2], 'izin'],
        [$managedMembers[3], 'alpha'],
        [$otherMember, 'sakit'],
    ] as [$user, $status]) {
        Kehadiran::create([
            'pertemuan_id' => $user->is($otherMember) ? $otherPertemuan->id : $managedPertemuan->id,
            'jemaat_id' => $user->id,
            'status_kehadiran' => $status,
        ]);
    }

    $response = $this->actingAs($pemimpin)->get(route('pemimpin.reports.dashboard'));

    $response->assertOk();
    expect($response->viewData('statusDistribution'))->toBe([
        'hadir' => 2,
        'izin' => 1,
        'sakit' => 0,
        'alpha' => 1,
    ]);
    expect($response->viewData('statusDistributionTotal'))->toBe(4);
});

it('keeps zeroed status distribution when report data has no attendances', function () {
    $pemimpin = User::factory()->create([
        'role' => 'pemimpin',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $pemimpin->komsels()->attach($komsel->id);

    Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => 'Meeting Tanpa Absensi',
        'tanggal' => '2026-06-08',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 0,
        'total_hadir' => 0,
        'total_peserta' => 0,
    ]);

    $response = $this->actingAs($pemimpin)->get(route('pemimpin.reports.dashboard'));

    $response->assertOk();
    expect($response->viewData('statusDistribution'))->toBe([
        'hadir' => 0,
        'izin' => 0,
        'sakit' => 0,
        'alpha' => 0,
    ]);
    expect($response->viewData('statusDistributionTotal'))->toBe(0);
    $response->assertSee('Belum ada data kehadiran untuk ditampilkan pada periode ini.');
});
