<?php

namespace Database\Seeders;

use App\Models\DetailKomsel;
use App\Models\Komsel;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JemaatSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $komsels = Komsel::query()->orderBy('id')->get();

        if ($komsels->isEmpty()) {
            return;
        }

        $komselBarat = $komsels->first();
        $komselTimur = $komsels->get(1, $komselBarat);

        $defaultJemaat = User::create([
            'nama' => 'Daniel Jemaat',
            'email' => 'jemaat@komsel.com',
            'password' => env('SEED_USER_PASSWORD'),
            'phone_number' => '081200000004',
            'role' => 'jemaat',
            'status' => 'aktif',
        ]);

        $jemaats = collect([$defaultJemaat])->merge(
            User::factory()->count(7)->create()
        );

        foreach ($jemaats as $index => $jemaat) {
            DetailKomsel::create([
                'jemaat_id' => $jemaat->id,
                'komsel_id' => $index < 4 ? $komselBarat->id : $komselTimur->id,
            ]);
        }
    }
}
