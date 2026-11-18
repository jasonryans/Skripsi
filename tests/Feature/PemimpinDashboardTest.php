<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('uses all managed komsels and only the last 16 meetings for leader statistics', function () {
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

    // 16 pertemuan mingguan terakhir (1 Juni mundur), selang-seling antar komsel.
    foreach (range(0, 15) as $i) {
        Pertemuan::create([
            'komsel_id' => ($i % 2 === 0 ? $komselA : $komselB)->id,
            'topik_firman' => 'Pertemuan '.$i,
            'tanggal' => Carbon::parse('2026-06-01')->subWeeks($i)->toDateString(),
            'waktu_mulai' => '18:00:00',
            'waktu_selesai' => '20:00:00',
            'persentase_kehadiran' => 80,
            'total_hadir' => 8,
            'total_peserta' => 10,
        ]);
    }

    Pertemuan::create([
        'komsel_id' => $komselA->id,
        'topik_firman' => 'Terlalu Lama',
        'tanggal' => '2025-12-01',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 10,
        'total_hadir' => 1,
        'total_peserta' => 10,
    ]);

    $response = $this->actingAs($pemimpin)->get(route('pemimpin.dashboard'));

    $response->assertOk();
    expect($response->viewData('stats'))->toMatchArray([
        'jumlah_anggota' => 3,
        'total_kehadiran' => 128,
        'pertemuan_bulan_ini' => 1,
        'rata_kehadiran' => 80.0,
    ]);
    expect($response->viewData('managedKomselLabel'))->toBe('Komsel Alfa, Komsel Beta');
});

it('builds the trend from the last 16 meetings, oldest first, skipping future meetings', function () {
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

    // 17 pertemuan lampau (i = 0 paling baru) + 1 pertemuan yang belum berlangsung.
    $tanggals = collect(range(0, 16))
        ->map(fn (int $i) => [Carbon::parse('2026-06-01')->subWeeks($i)->toDateString(), 50 + $i])
        ->push(['2026-06-20', 99]);

    foreach ($tanggals as [$tanggal, $persentase]) {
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
    $trend = $response->viewData('trend');

    expect($trend['data'])->toHaveCount(16);
    expect($trend['data'])->toBe(array_map('floatval', range(65, 50)));
    expect($trend['labels'][0])->toBe('16 Feb');
    expect($trend['labels'][15])->toBe('01 Jun');
});

it('shows an empty state without the chart canvas when the leader has no meetings', function () {
    $pemimpin = User::factory()->create(['role' => 'pemimpin']);

    $this->actingAs($pemimpin)->get(route('pemimpin.dashboard'))
        ->assertOk()
        ->assertSee('Belum ada pertemuan tercatat.')
        ->assertDontSee('<canvas', false);
});

it('shows a chart summary line with average and highest attendance', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $pemimpin = User::factory()->create(['role' => 'pemimpin']);
    $komsel = Komsel::create(['nama_komsel' => 'Komsel Alfa', 'wilayah' => 'Utara', 'status' => 'aktif']);
    $pemimpin->komsels()->attach($komsel->id);

    foreach ([['2026-05-25', 60], ['2026-06-01', 100]] as [$tanggal, $persentase]) {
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

    $this->actingAs($pemimpin)->get(route('pemimpin.dashboard'))
        ->assertOk()
        ->assertSee('Rata-rata 80%, tertinggi 100% (01 Jun)')
        ->assertSee('<canvas id="leaderTrendChart"', false);
});

it('builds the admin trend from the last 16 meetings across all komsels', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $komsel = Komsel::create(['nama_komsel' => 'Komsel Alfa', 'wilayah' => 'Utara', 'status' => 'aktif']);

    foreach (range(0, 16) as $i) {
        Pertemuan::create([
            'komsel_id' => $komsel->id,
            'topik_firman' => 'Pertemuan '.$i,
            'tanggal' => Carbon::parse('2026-06-01')->subWeeks($i)->toDateString(),
            'waktu_mulai' => '18:00:00',
            'waktu_selesai' => '20:00:00',
            'persentase_kehadiran' => 50 + $i,
            'total_hadir' => 1,
            'total_peserta' => 1,
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();
    expect($response->viewData('trend')['data'])->toBe(array_map('floatval', range(65, 50)));
});

it('splits komsel members into active and low attendance tabs by attendance percentage', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    foreach (['pemimpin', 'sekretaris'] as $role) {
        $leader = User::factory()->create(['role' => $role, 'nama' => 'Leader '.$role]);
        $rajin = User::factory()->create(['nama' => 'Jemaat Rajin '.$role]);
        $batas = User::factory()->create(['nama' => 'Jemaat Tepat 50 '.$role]);
        $jarang = User::factory()->create(['nama' => 'Jemaat Jarang '.$role]);
        $baru = User::factory()->create(['nama' => 'Jemaat Baru '.$role]);
        $nonaktif = User::factory()->create(['nama' => 'Akun Nonaktif '.$role, 'status' => 'nonaktif']);
        $lain = User::factory()->create(['nama' => 'Jemaat Komsel Lain '.$role]);

        $komsel = Komsel::create(['nama_komsel' => 'Komsel '.$role, 'wilayah' => 'Utara', 'status' => 'aktif']);
        $komselLain = Komsel::create(['nama_komsel' => 'Komsel Lain '.$role, 'wilayah' => 'Selatan', 'status' => 'aktif']);

        $komsel->jemaats()->attach([$leader->id, $rajin->id, $batas->id, $jarang->id, $baru->id, $nonaktif->id]);
        $komselLain->jemaats()->attach($lain->id);

        $statuses = [
            $rajin->id => ['hadir', 'hadir'],
            $batas->id => ['hadir', 'alpha'],
            $jarang->id => ['alpha', 'izin'],
        ];

        foreach (['2026-05-10', '2026-05-17'] as $index => $tanggal) {
            $pertemuan = Pertemuan::create([
                'komsel_id' => $komsel->id,
                'topik_firman' => 'Topik '.$tanggal,
                'tanggal' => $tanggal,
                'waktu_mulai' => '18:00:00',
                'waktu_selesai' => '20:00:00',
            ]);

            foreach ($statuses as $jemaatId => $perPertemuan) {
                Kehadiran::create(['pertemuan_id' => $pertemuan->id, 'jemaat_id' => $jemaatId, 'status_kehadiran' => $perPertemuan[$index]]);
            }
        }

        $response = $this->actingAs($leader)->get(route($role.'.dashboard'));

        $response->assertOk()
            ->assertSee('Aktif (2)', false)
            ->assertSee('Kurang Aktif (3)', false)
            ->assertDontSee('Jemaat Komsel Lain')
            ->assertDontSee('Akun Nonaktif');

        expect($response->viewData('activeMembers')->pluck('user.id')->all())
            ->toBe([$batas->id, $rajin->id]);
        expect($response->viewData('lowAttendanceMembers')->pluck('user.id')->sort()->values()->all())
            ->toBe(collect([$leader->id, $jarang->id, $baru->id])->sort()->values()->all());
    }
});

afterEach(function () {
    Carbon::setTestNow();
});
