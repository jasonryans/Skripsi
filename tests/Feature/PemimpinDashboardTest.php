<?php

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('uses all managed komsels and only the last four months for leader statistics', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $pemimpin = User::factory()->create([
        'role' => 'pemimpin',
    ]);

    $jemaatA = User::factory()->create();
    $jemaatB = User::factory()->create();

    $komselA = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $komselB = Komsel::create([
        'nama_komsel' => 'Komsel Beta',
        'wilayah' => 'Selatan',
        'status' => 'aktif',
    ]);

    $pemimpin->komsels()->attach([$komselA->id, $komselB->id]);
    $jemaatA->komsels()->attach($komselA->id);
    $jemaatB->komsels()->attach($komselB->id);

    Pertemuan::create([
        'komsel_id' => $komselA->id,
        'topik_firman' => 'Maret',
        'tanggal' => '2026-03-12',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 50,
        'total_hadir' => 5,
        'total_peserta' => 10,
    ]);

    Pertemuan::create([
        'komsel_id' => $komselB->id,
        'topik_firman' => 'April',
        'tanggal' => '2026-04-12',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 75,
        'total_hadir' => 6,
        'total_peserta' => 8,
    ]);

    Pertemuan::create([
        'komsel_id' => $komselA->id,
        'topik_firman' => 'Mei',
        'tanggal' => '2026-05-12',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 80,
        'total_hadir' => 8,
        'total_peserta' => 10,
    ]);

    Pertemuan::create([
        'komsel_id' => $komselB->id,
        'topik_firman' => 'Juni',
        'tanggal' => '2026-06-02',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 100,
        'total_hadir' => 10,
        'total_peserta' => 10,
    ]);

    Pertemuan::create([
        'komsel_id' => $komselA->id,
        'topik_firman' => 'Terlalu Lama',
        'tanggal' => '2026-02-10',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 10,
        'total_hadir' => 1,
        'total_peserta' => 10,
    ]);

    $response = $this->actingAs($pemimpin)->get(route('pemimpin.dashboard'));

    $response->assertOk();
    expect($response->viewData('stats'))->toMatchArray([
        'jumlah_anggota' => 2,
        'total_pertemuan' => 4,
        'pertemuan_bulan_ini' => 1,
        'rata_kehadiran' => 76.3,
    ]);
    expect($response->viewData('managedKomselLabel'))->toBe('Komsel Alfa, Komsel Beta');
});

it('builds a four month trend without duplicating the current month', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $pemimpin = User::factory()->create([
        'role' => 'pemimpin',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $pemimpin->komsels()->attach($komsel->id);

    foreach ([
        ['2026-03-10', 40],
        ['2026-04-10', 55],
        ['2026-05-10', 70],
        ['2026-06-10', 85],
    ] as [$tanggal, $persentase]) {
        Pertemuan::create([
            'komsel_id' => $komsel->id,
            'topik_firman' => $tanggal,
            'tanggal' => $tanggal,
            'waktu_mulai' => '18:00:00',
            'waktu_selesai' => '20:00:00',
            'persentase_kehadiran' => $persentase,
            'total_hadir' => 1,
            'total_peserta' => 1,
        ]);
    }

    $response = $this->actingAs($pemimpin)->get(route('pemimpin.dashboard'));

    $response->assertOk();
    expect($response->viewData('trend'))->toBe([
        'labels' => ['Mar 2026', 'Apr 2026', 'May 2026', 'Jun 2026'],
        'data' => [40.0, 55.0, 70.0, 85.0],
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});
