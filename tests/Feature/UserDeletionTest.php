<?php

use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use App\Support\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $komsel = Komsel::create(['nama_komsel' => 'Komsel Alfa', 'wilayah' => 'Utara', 'status' => 'aktif']);
    [$this->tetap, $this->dihapus] = User::factory()->count(2)->create(['role' => 'jemaat'])->all();
    $komsel->jemaats()->attach([$this->tetap->id, $this->dihapus->id]);

    $this->pertemuans = collect(['2026-10-02', '2026-10-09'])->map(function (string $tanggal) use ($komsel) {
        $pertemuan = Pertemuan::create([
            'komsel_id' => $komsel->id,
            'topik_firman' => 'Kasih',
            'tanggal' => $tanggal,
            'waktu_mulai' => '19:00:00',
            'waktu_selesai' => '21:00:00',
        ]);

        Kehadiran::create(['pertemuan_id' => $pertemuan->id, 'jemaat_id' => $this->tetap->id, 'status_kehadiran' => 'alpha']);
        Kehadiran::create(['pertemuan_id' => $pertemuan->id, 'jemaat_id' => $this->dihapus->id, 'status_kehadiran' => 'hadir']);
        app(AttendanceService::class)->recalculatePertemuan($pertemuan);

        return $pertemuan;
    });
});

it('menghitung ulang semua pertemuan saat admin menghapus jemaat', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->delete(route('admin.users.destroy', $this->dihapus))
        ->assertRedirect(route('admin.users.index'));

    expect(User::find($this->dihapus->id))->toBeNull();

    foreach ($this->pertemuans as $pertemuan) {
        expect($pertemuan->fresh())
            ->total_peserta->toBe(1)
            ->total_hadir->toBe(0)
            ->persentase_kehadiran->toBe(0.0);
    }
});

it('menolak penghapusan jemaat oleh pemimpin', function () {
    $this->actingAs(User::factory()->create(['role' => 'pemimpin']))
        ->delete(route('admin.users.destroy', $this->dihapus))
        ->assertForbidden();

    expect(User::find($this->dihapus->id))->not->toBeNull()
        ->and($this->pertemuans->first()->fresh()->total_peserta)->toBe(2);
});
