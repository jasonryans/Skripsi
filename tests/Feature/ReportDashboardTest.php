<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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
    expect((float) $response->viewData('komselEvaluasi')->first()->pertemuans_avg_persentase_kehadiran)->toBe(80.0);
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

it('lists active komsels with this month\'s meeting count on the admin dashboard', function () {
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
    $activity = $response->viewData('komselActivity');
    expect($activity->pluck('id')->all())->toBe([$idleKomsel->id, $activeKomsel->id]);
    expect($activity->pluck('pertemuan_bulan_ini_count')->all())->toBe([0, 1]);
    expect($response->viewData('stats')['rata_kehadiran'])->toBe(90.0);
});
