<?php

use App\Models\Face;
use App\Models\Komsel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.flask_api.url' => 'http://flask.test']);

    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->jemaat = User::factory()->create(['role' => 'jemaat']);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);
    $this->jemaat->komsels()->attach($komsel->id);

    $this->kirimFoto = fn () => $this->post('/admin/faces', [
        'jemaat_id' => $this->jemaat->id,
        'image' => UploadedFile::fake()->image('wajah.jpg'),
    ], ['Accept' => 'application/json']);
});

it('menyimpan beberapa foto wajah dan melaporkan foto yang gagal', function () {
    Http::fakeSequence()
        ->push(['success' => true, 'data' => ['image_path' => 'faces/1.jpg', 'embedding' => [0.1]]])
        ->push(['success' => false, 'message' => 'Wajah tidak terdeteksi pada gambar.'], 422)
        ->push(['success' => true, 'data' => ['image_path' => 'faces/3.jpg', 'embedding' => [0.3]]]);

    $this->actingAs($this->admin);

    ($this->kirimFoto)()->assertOk();
    ($this->kirimFoto)()->assertStatus(422)->assertJson(['message' => 'Wajah tidak terdeteksi pada gambar.']);
    ($this->kirimFoto)()->assertOk();

    expect(Face::where('jemaat_id', $this->jemaat->id)->count())->toBe(2)
        ->and(Face::where('is_primary', true)->count())->toBe(1);
});

it('menolak registrasi wajah dari pemimpin', function () {
    Http::fake();

    $this->actingAs(User::factory()->create(['role' => 'pemimpin']));

    ($this->kirimFoto)()->assertForbidden();

    Http::assertNothingSent();
    expect(Face::count())->toBe(0);
});
