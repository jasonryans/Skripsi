<?php

use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\UnknownFace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.flask_api.url' => 'http://flask.test']);

    $this->komsel = Komsel::create(['nama_komsel' => 'Komsel Alfa', 'wilayah' => 'Utara', 'status' => 'aktif']);
    $this->member = User::factory()->create(['role' => 'jemaat']);
    $this->member->komsels()->attach($this->komsel->id);

    $this->pertemuan = Pertemuan::create([
        'komsel_id' => $this->komsel->id,
        'topik_firman' => 'Kasih',
        'tanggal' => now()->toDateString(),
        'waktu_mulai' => '19:00:00',
        'waktu_selesai' => '21:00:00',
    ]);

    $this->unknownFace = UnknownFace::create([
        'pertemuan_id' => $this->pertemuan->id,
        'image_path' => 'http://flask.test/storage/unknown-faces/a.jpg',
        'top_similarity_score' => 0.41,
    ]);
});

it('lets admin register a guest face as a new jemaat and marks them present', function () {
    Http::fake([
        'flask.test/api/register-face' => Http::response([
            'success' => true,
            'data' => ['image_path' => 'http://flask.test/storage/faces/9/x.jpg', 'embedding' => [0.1, 0.2]],
        ]),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.unknown-faces.register', $this->unknownFace), ['nama' => 'Budi Tamu', 'phone_number' => '0812'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $jemaat = User::where('nama', 'Budi Tamu')->firstOrFail();

    Http::assertSent(fn ($request) => $request->url() === 'http://flask.test/api/register-face'
        && $request['jemaat_id'] === $jemaat->id
        && $request['source_image_path'] === $this->unknownFace->image_path);
    Http::assertSentCount(1);

    expect($jemaat->role)->toBe('jemaat')
        ->and($jemaat->komsels->pluck('id')->all())->toBe([$this->komsel->id])
        ->and($jemaat->faces)->toHaveCount(1)
        ->and($jemaat->faces->first()->is_primary)->toBeTrue()
        ->and($this->unknownFace->fresh()->registered_user_id)->toBe($jemaat->id);

    $this->assertDatabaseHas('kehadirans', [
        'pertemuan_id' => $this->pertemuan->id,
        'jemaat_id' => $jemaat->id,
        'status_kehadiran' => 'hadir',
    ]);

    expect($this->pertemuan->fresh()->total_peserta)->toBe(2)
        ->and($this->pertemuan->fresh()->total_hadir)->toBe(1);

    $this->actingAs($admin)
        ->get(route('admin.pertemuans.unknown-faces', $this->pertemuan))
        ->assertOk()
        ->assertSee('Sudah didaftarkan sebagai Budi Tamu');
});

it('forbids pemimpin from registering a guest', function () {
    Http::fake();

    $pemimpin = User::factory()->create(['role' => 'pemimpin']);
    $pemimpin->komsels()->attach($this->komsel->id);

    $this->actingAs($pemimpin)
        ->post('/admin/unknown-faces/'.$this->unknownFace->id.'/register', ['nama' => 'Budi'])
        ->assertForbidden();

    $this->actingAs($pemimpin)
        ->get(route('pemimpin.pertemuans.unknown-faces', $this->pertemuan))
        ->assertOk()
        ->assertDontSee('Daftarkan sebagai Jemaat');

    expect(User::where('nama', 'Budi')->exists())->toBeFalse();
});

it('rolls back the new user when Flask rejects the face', function () {
    Http::fake([
        'flask.test/api/register-face' => Http::response(['success' => false, 'message' => 'Wajah tidak terdeteksi pada gambar.'], 422),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.unknown-faces.register', $this->unknownFace), ['nama' => 'Budi Tamu'])
        ->assertSessionHas('error', 'Wajah tidak terdeteksi pada gambar.');

    expect(User::where('nama', 'Budi Tamu')->exists())->toBeFalse()
        ->and($this->unknownFace->fresh()->registered_user_id)->toBeNull();
});

it('does not register the same guest twice', function () {
    Http::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->unknownFace->update(['registered_user_id' => $this->member->id]);

    $this->actingAs($admin)
        ->post(route('admin.unknown-faces.register', $this->unknownFace), ['nama' => 'Budi Tamu'])
        ->assertSessionHas('error');

    Http::assertNothingSent();
    expect(User::where('nama', 'Budi Tamu')->exists())->toBeFalse();
});
