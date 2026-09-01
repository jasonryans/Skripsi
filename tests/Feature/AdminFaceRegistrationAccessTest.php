<?php

use App\Models\Komsel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows only admins to access face registration', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pemimpin = User::factory()->create(['role' => 'pemimpin']);
    $jemaat = User::factory()->create(['role' => 'jemaat']);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $jemaat->komsels()->attach($komsel->id);

    $this->actingAs($admin)
        ->get(route('admin.faces.index'))
        ->assertOk()
        ->assertSee($jemaat->nama);

    $this->actingAs($pemimpin)
        ->get('/admin/faces')
        ->assertForbidden();
});
