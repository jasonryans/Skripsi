<?php

namespace Database\Seeders;

use App\Models\DetailKomsel;
use App\Models\Komsel;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class JemaatSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jemaatPassword = $this->requiredPassword('SEED_JEMAAT_PASSWORD');

        $komsels = Komsel::query()->orderBy('id')->get();

        if ($komsels->isEmpty()) {
            return;
        }

        $komselBarat = $komsels->first();
        $komselTimur = $komsels->get(1, $komselBarat);

        $defaultJemaat = User::create([
            'nama' => 'Daniel Jemaat',
            'email' => 'jemaat@komsel.com',
            'password' => $jemaatPassword,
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

    private function requiredPassword(string $environmentVariable): string
    {
        $password = env($environmentVariable);

        if (! is_string($password) || $password === '') {
            throw new RuntimeException("{$environmentVariable} must be set before running the jemaat seeder.");
        }

        return $password;
    }
}
