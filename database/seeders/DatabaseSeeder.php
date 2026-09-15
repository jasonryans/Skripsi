<?php

namespace Database\Seeders;

use App\Models\DetailKomsel;
use App\Models\Kehadiran;
use App\Models\Komsel;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminPassword = $this->requiredPassword('SEED_ADMIN_PASSWORD');
        $pemimpinPassword = $this->requiredPassword('SEED_PEMIMPIN_PASSWORD');
        $sekretarisPassword = $this->requiredPassword('SEED_SEKRETARIS_PASSWORD');

        $admin = User::create([
            'nama' => 'Administrator',
            'email' => 'admin@komsel.com',
            'password' => $adminPassword,
            'phone_number' => '081200000001',
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $pemimpin = User::create([
            'nama' => 'Samuel Pemimpin',
            'email' => 'pemimpin@komsel.com',
            'password' => $pemimpinPassword,
            'phone_number' => '081200000002',
            'role' => 'pemimpin',
            'status' => 'aktif',
        ]);

        $sekretaris = User::create([
            'nama' => 'Martha Sekretaris',
            'email' => 'sekretaris@komsel.com',
            'password' => $sekretarisPassword,
            'phone_number' => '081200000003',
            'role' => 'sekretaris',
            'status' => 'aktif',
        ]);

        $komselBarat = Komsel::create([
            'nama_komsel' => 'Komsel Hosana Barat',
            'wilayah' => 'Surabaya Barat',
            'status' => 'aktif',
        ]);

        $komselTimur = Komsel::create([
            'nama_komsel' => 'Komsel Grace Timur',
            'wilayah' => 'Surabaya Timur',
            'status' => 'aktif',
        ]);

        DetailKomsel::create([
            'jemaat_id' => $pemimpin->id,
            'komsel_id' => $komselBarat->id,
        ]);

        DetailKomsel::create([
            'jemaat_id' => $sekretaris->id,
            'komsel_id' => $komselBarat->id,
        ]);

        $this->call(JemaatSeeder::class);

        $pertemuan = Pertemuan::create([
            'komsel_id' => $komselBarat->id,
            'topik_firman' => 'Setia dalam Persekutuan',
            'bahan' => 'Diskusi Kisah Para Rasul 2:42-47',
            'tanggal' => Carbon::now()->subWeek()->toDateString(),
            'waktu_mulai' => '19:00',
            'waktu_selesai' => '20:30',
            'persentase_kehadiran' => 0,
            'total_hadir' => 0,
            'total_peserta' => 0,
            'catatan' => 'Pertemuan perdana data contoh.',
        ]);

        $memberIds = $komselBarat->jemaats()->pluck('users.id');

        foreach ($memberIds as $position => $memberId) {
            Kehadiran::create([
                'pertemuan_id' => $pertemuan->id,
                'jemaat_id' => $memberId,
                'status_kehadiran' => $position % 4 === 0 ? 'izin' : 'hadir',
                'waktu_kehadiran' => $position % 4 === 0 ? null : Carbon::now()->subWeek()->setTime(19, 5 + $position),
                'evaluasi' => $position % 4 === 0 ? 'Berhalangan hadir' : 'Mengikuti pertemuan dengan baik',
                'confidence_score' => $position % 4 === 0 ? null : 0.82,
            ]);
        }

        $hadir = $pertemuan->kehadirans()->where('status_kehadiran', 'hadir')->count();
        $total = $pertemuan->kehadirans()->count();

        $pertemuan->update([
            'total_hadir' => $hadir,
            'total_peserta' => $total,
            'persentase_kehadiran' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0,
        ]);
    }

    private function requiredPassword(string $environmentVariable): string
    {
        $password = env($environmentVariable);

        if (! is_string($password) || $password === '') {
            throw new RuntimeException("{$environmentVariable} must be set before running the database seeder.");
        }

        return $password;
    }
}
