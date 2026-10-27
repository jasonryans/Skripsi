<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function makeKomsel(string $nama): Komsel
{
    return Komsel::create([
        'nama_komsel' => $nama,
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);
}

function makePertemuan(Komsel $komsel, string $tanggal, string $topik, float $persentase = 50): Pertemuan
{
    return Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => $topik,
        'tanggal' => $tanggal,
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => $persentase,
        'total_hadir' => 1,
        'total_peserta' => 2,
    ]);
}

it('shows komsel meeting dates and per-jemaat attendance for admin', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $komsel = makeKomsel('Komsel Alfa');
    $rajin = User::factory()->create(['nama' => 'Jemaat Rajin']);
    $jarang = User::factory()->create(['nama' => 'Jemaat Jarang']);
    $komsel->jemaats()->attach([$rajin->id, $jarang->id]);

    // Bulan Feb–Mar kosong: pertemuan Januari tetap dihitung karena yang diambil adalah 16 pertemuan terakhir.
    $lama = makePertemuan($komsel, '2026-01-10', 'Topik Januari');
    $april = makePertemuan($komsel, '2026-04-12', 'Topik April');
    $mei = makePertemuan($komsel, '2026-05-10', 'Topik Mei');

    Kehadiran::create(['pertemuan_id' => $lama->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $april->id, 'jemaat_id' => $rajin->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $rajin->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $april->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'alpha']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'izin']);

    $response = $this->actingAs($admin)->get(route('admin.reports.komsel', $komsel));

    $response->assertOk();
    expect($response->viewData('summary')['total_pertemuan'])->toBe(3);
    expect($response->viewData('pertemuans')->pluck('id')->all())->toBe([$lama->id, $april->id, $mei->id]);

    $rows = $response->viewData('jemaats')->keyBy(fn ($row) => $row['user']->id);
    expect($rows[$rajin->id]['summary'])->toMatchArray(['total' => 2, 'hadir' => 2, 'persentase' => 100.0, 'eligible' => true]);
    expect($rows[$jarang->id]['summary'])->toMatchArray(['total' => 3, 'hadir' => 1, 'persentase' => 33.3, 'eligible' => false]);
    expect($response->viewData('summary')['jumlah_eligible'])->toBe(1);

    Carbon::setTestNow();
});

it('lets pemimpin open only the komsel they manage', function () {
    $pemimpin = User::factory()->create(['role' => 'pemimpin']);
    $managed = makeKomsel('Komsel Alfa');
    $other = makeKomsel('Komsel Beta');
    $pemimpin->komsels()->attach($managed->id);

    $this->actingAs($pemimpin)->get(route('pemimpin.reports.komsel', $managed))->assertOk();
    $this->actingAs($pemimpin)->get(route('pemimpin.reports.komsel', $other))->assertForbidden();
});

it('summarises komsel meetings on the report page and low-attendance jemaat on the admin dashboard', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $aktif = makeKomsel('Komsel Alfa');
    $kosong = makeKomsel('Komsel Kosong');
    $rajin = User::factory()->create();
    $jarang = User::factory()->create();

    $lama = makePertemuan($aktif, '2026-01-10', 'Terlalu Lama');
    $april = makePertemuan($aktif, '2026-04-12', 'Topik April', 80);
    $mei = makePertemuan($aktif, '2026-05-10', 'Topik Mei', 60);

    Kehadiran::create(['pertemuan_id' => $lama->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $april->id, 'jemaat_id' => $rajin->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $rajin->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $april->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'alpha']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $jarang->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => User::factory()->create()->id, 'status_kehadiran' => 'alpha']);

    $report = $this->actingAs($admin)->get(route('admin.reports.dashboard', ['tanggal_mulai' => '2026-02-08']));

    $report->assertOk();

    $evaluasi = $report->viewData('komselEvaluasi')->keyBy('id');
    expect($evaluasi[$aktif->id]->pertemuans_count)->toBe(2);
    expect($evaluasi[$kosong->id]->pertemuans_count)->toBe(0);
    expect($report->viewData('komselEvaluasi')->first()->id)->toBe($kosong->id);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();

    // rajin 100%, jarang 66.7% (2 dari 3 pertemuan terakhir), satu jemaat lain 0%
    expect($response->viewData('stats')['jemaat_kehadiran_rendah'])->toBe(1);

    Carbon::setTestNow();
});

it('includes pemimpin and sekretaris as attendees in komsel and eligibility reports', function () {
    Carbon::setTestNow('2026-06-08 10:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $komsel = makeKomsel('Komsel Alfa');
    $pemimpin = User::factory()->create(['role' => 'pemimpin', 'nama' => 'Pak Pemimpin']);
    $sekretaris = User::factory()->create(['role' => 'sekretaris', 'nama' => 'Bu Sekretaris']);
    $jemaat = User::factory()->create(['nama' => 'Jemaat Biasa']);
    $komsel->jemaats()->attach([$pemimpin->id, $sekretaris->id, $jemaat->id]);

    $mei = makePertemuan($komsel, '2026-05-10', 'Topik Mei');
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $pemimpin->id, 'status_kehadiran' => 'hadir']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $sekretaris->id, 'status_kehadiran' => 'alpha']);
    Kehadiran::create(['pertemuan_id' => $mei->id, 'jemaat_id' => $jemaat->id, 'status_kehadiran' => 'hadir']);

    $komselResponse = $this->actingAs($admin)->get(route('admin.reports.komsel', $komsel));
    $komselResponse->assertOk()->assertSee('Pak Pemimpin')->assertSee('Bu Sekretaris');
    $rows = $komselResponse->viewData('jemaats')->keyBy(fn ($row) => $row['user']->id);
    expect($rows)->toHaveCount(3);
    expect($rows[$pemimpin->id]['summary']['persentase'])->toBe(100.0);
    expect($rows[$sekretaris->id]['summary']['eligible'])->toBeFalse();

    $eligibility = $this->actingAs($admin)->get(route('admin.reports.eligibility'));
    $eligibility->assertOk();
    expect($eligibility->viewData('jemaats')->pluck('user.id')->sort()->values()->all())
        ->toBe(collect([$pemimpin->id, $sekretaris->id, $jemaat->id])->sort()->values()->all());

    $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
    expect($dashboard->viewData('stats')['jemaat_kehadiran_rendah'])->toBe(1);

    Carbon::setTestNow();
});

it('limits the komsel matrix to the 16 most recent meetings', function () {
    Carbon::setTestNow('2026-10-24 10:00:00');

    $admin = User::factory()->create(['role' => 'admin']);
    $komsel = makeKomsel('Komsel Alfa');
    $jemaat = User::factory()->create();
    $komsel->jemaats()->attach([$jemaat->id]);

    $pertemuans = collect(range(1, 18))->map(
        fn (int $i) => makePertemuan($komsel, Carbon::parse('2026-03-01')->addWeeks($i)->toDateString(), "Topik $i"),
    );
    $pertemuans->each(fn (Pertemuan $p) => Kehadiran::create(['pertemuan_id' => $p->id, 'jemaat_id' => $jemaat->id, 'status_kehadiran' => 'hadir']));

    $response = $this->actingAs($admin)->get(route('admin.reports.komsel', $komsel));

    $response->assertOk();
    expect($response->viewData('summary')['total_pertemuan'])->toBe(16);
    expect($response->viewData('pertemuans')->pluck('id')->all())->toBe($pertemuans->slice(2)->pluck('id')->values()->all());

    Carbon::setTestNow();
});
