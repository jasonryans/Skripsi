<?php

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function filterKomsel(string $nama): Komsel
{
    return Komsel::create([
        'nama_komsel' => $nama,
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);
}

function filterPertemuan(Komsel $komsel, string $topik): Pertemuan
{
    return Pertemuan::create([
        'komsel_id' => $komsel->id,
        'topik_firman' => $topik,
        'tanggal' => '2026-06-01',
        'waktu_mulai' => '18:00:00',
        'waktu_selesai' => '20:00:00',
        'persentase_kehadiran' => 50,
        'total_hadir' => 1,
        'total_peserta' => 2,
    ]);
}

function topiks($response): array
{
    return $response->viewData('pertemuans')->pluck('topik_firman')->all();
}

it('lets a pemimpin with several komsels filter meetings by komsel', function (string $role) {
    $leader = User::factory()->create(['role' => $role]);
    $alfa = filterKomsel('Komsel Alfa');
    $beta = filterKomsel('Komsel Beta');
    $leader->komsels()->attach([$alfa->id, $beta->id]);
    filterPertemuan($alfa, 'Topik Alfa');
    filterPertemuan($beta, 'Topik Beta');

    $semua = $this->actingAs($leader)->get(route($role.'.pertemuans.index'));
    $semua->assertOk()->assertSee('Semua Komsel');
    expect(topiks($semua))->toEqualCanonicalizing(['Topik Alfa', 'Topik Beta']);

    $filtered = $this->actingAs($leader)->get(route($role.'.pertemuans.index', ['komsel_id' => $alfa->id]));
    expect(topiks($filtered))->toBe(['Topik Alfa']);
})->with(['pemimpin', 'sekretaris']);

it('hides the komsel picker for a pemimpin with a single komsel', function () {
    $leader = User::factory()->create(['role' => 'pemimpin']);
    $alfa = filterKomsel('Komsel Alfa');
    $leader->komsels()->attach($alfa->id);
    filterPertemuan($alfa, 'Topik Alfa');

    $this->actingAs($leader)->get(route('pemimpin.pertemuans.index'))
        ->assertOk()
        ->assertDontSee('Semua Komsel');
});

it('does not expose meetings of komsels the pemimpin does not lead', function () {
    $leader = User::factory()->create(['role' => 'pemimpin']);
    $alfa = filterKomsel('Komsel Alfa');
    $beta = filterKomsel('Komsel Beta');
    $luar = filterKomsel('Komsel Luar');
    $leader->komsels()->attach([$alfa->id, $beta->id]);
    filterPertemuan($luar, 'Topik Luar');

    $response = $this->actingAs($leader)->get(route('pemimpin.pertemuans.index', ['komsel_id' => $luar->id]));

    expect(topiks($response))->toBe([]);
});

it('keeps the komsel filter working for admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $alfa = filterKomsel('Komsel Alfa');
    $beta = filterKomsel('Komsel Beta');
    filterPertemuan($alfa, 'Topik Alfa');
    filterPertemuan($beta, 'Topik Beta');

    $response = $this->actingAs($admin)->get(route('admin.pertemuans.index', ['komsel_id' => $beta->id]));

    expect(topiks($response))->toBe(['Topik Beta']);
});
