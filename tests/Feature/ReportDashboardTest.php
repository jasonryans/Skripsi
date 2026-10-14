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

it('filters report data by the selected period', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $insidePertemuan = Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => 'Inside Period',
        'tanggal' => '2026-06-08',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 80,
        'total_hadir' => 4,
        'total_peserta' => 5,
    ]);

    $outsidePertemuan = Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => 'Outside Period',
        'tanggal' => '2026-08-10',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 20,
        'total_hadir' => 1,
        'total_peserta' => 5,
    ]);

    $member = User::factory()->create();

    Kehadiran::create([
        'pertemuan_id' => $insidePertemuan->id,
        'jemaat_id' => $member->id,
        'status_kehadiran' => 'hadir',
    ]);

    Kehadiran::create([
        'pertemuan_id' => $outsidePertemuan->id,
        'jemaat_id' => $member->id,
        'status_kehadiran' => 'alpha',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reports.dashboard', [
        'tanggal_mulai' => '2026-06-01',
        'tanggal_selesai' => '2026-06-30',
    ]));

    $response->assertOk();
    expect($response->viewData('summary')['total_pertemuan'])->toBe(1);
    expect($response->viewData('summary')['rata_kehadiran'])->toBe(80.0);
    expect($response->viewData('statusDistribution'))->toBe([
        'hadir' => 1,
        'izin' => 0,
        'sakit' => 0,
        'alpha' => 0,
    ]);
    expect((float) $response->viewData('averageByKomsel')->first()->pertemuans_avg_persentase_kehadiran)->toBe(80.0);
    expect($response->viewData('periode'))->toBe('01 Jun 2026 – 30 Jun 2026');
});

it('rejects a report period that ends before it starts', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.dashboard', [
            'tanggal_mulai' => '2026-06-30',
            'tanggal_selesai' => '2026-06-01',
        ]))
        ->assertSessionHasErrors('tanggal_selesai');
});

it('links the report page to the eligibility report', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.reports.eligibility'))
        ->assertSee('Semua waktu');
});

it('lists active komsels without a meeting this month on the admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $idleKomsel = Komsel::create([
        'nama_komsel' => 'Komsel Diam',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $activeKomsel = Komsel::create([
        'nama_komsel' => 'Komsel Rajin',
        'wilayah' => 'Selatan',
        'status' => 'aktif',
    ]);

    Pertemuan::create([
        'komsel_id' => $activeKomsel->id,
        'topik_firman' => 'This Month',
        'tanggal' => now()->toDateString(),
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 90,
        'total_hadir' => 9,
        'total_peserta' => 10,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();
    expect($response->viewData('komselsWithoutPertemuan')->pluck('id')->all())->toBe([$idleKomsel->id]);
    expect($response->viewData('stats')['rata_kehadiran'])->toBe(90.0);
});
