<?php

use App\Models\Komsel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows an admin to assign the same leader to multiple komsels', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $leader = User::factory()->create([
        'role' => 'pemimpin',
    ]);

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

    $this->actingAs($admin)
        ->post(route('admin.komsels.add-leader', $komselA), [
            'leader_id' => $leader->id,
        ])
        ->assertRedirect(route('admin.komsels.show', $komselA));

    $this->actingAs($admin)
        ->post(route('admin.komsels.add-leader', $komselB), [
            'leader_id' => $leader->id,
        ])
        ->assertRedirect(route('admin.komsels.show', $komselB));

    expect($leader->fresh()->komsels()->orderBy('komsels.id')->pluck('komsels.id')->all())
        ->toBe([$komselA->id, $komselB->id]);
});

it('rejects assigning a non leader through the leadership flow', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $jemaat = User::factory()->create([
        'role' => 'jemaat',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.komsels.show', $komsel))
        ->post(route('admin.komsels.add-leader', $komsel), [
            'leader_id' => $jemaat->id,
        ])
        ->assertSessionHasErrors('leader_id');

    $this->assertDatabaseMissing('detail_komsels', [
        'jemaat_id' => $jemaat->id,
        'komsel_id' => $komsel->id,
    ]);
});

it('rejects inactive leaders from being attached to a komsel', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $leader = User::factory()->create([
        'role' => 'pemimpin',
        'status' => 'nonaktif',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.komsels.show', $komsel))
        ->post(route('admin.komsels.add-leader', $komsel), [
            'leader_id' => $leader->id,
        ])
        ->assertSessionHasErrors('leader_id');

    $this->assertDatabaseMissing('detail_komsels', [
        'jemaat_id' => $leader->id,
        'komsel_id' => $komsel->id,
    ]);
});

it('rejects duplicate leader assignment on the same komsel', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $leader = User::factory()->create([
        'role' => 'pemimpin',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $komsel->jemaats()->attach($leader->id);

    $this->actingAs($admin)
        ->from(route('admin.komsels.show', $komsel))
        ->post(route('admin.komsels.add-leader', $komsel), [
            'leader_id' => $leader->id,
        ])
        ->assertSessionHasErrors('leader_id');

    expect($komsel->fresh()->jemaats()->whereKey($leader->id)->count())->toBe(1);
});

it('rejects assigning a leader through the jemaat flow', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $leader = User::factory()->create([
        'role' => 'sekretaris',
    ]);

    $komsel = Komsel::create([
        'nama_komsel' => 'Komsel Alfa',
        'wilayah' => 'Utara',
        'status' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.komsels.show', $komsel))
        ->post(route('admin.komsels.add-member', $komsel), [
            'jemaat_id' => $leader->id,
        ])
        ->assertSessionHasErrors('jemaat_id');

    $this->assertDatabaseMissing('detail_komsels', [
        'jemaat_id' => $leader->id,
        'komsel_id' => $komsel->id,
    ]);
});
