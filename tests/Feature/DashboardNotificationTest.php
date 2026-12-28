<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_notifies_only_scoped_unmarried_mumi_exactly_age_30(): void
    {
        $this->withoutVite();

        $desa = Desa::create(['nama_desa' => 'Desa Uji', 'kode_desa' => 'U']);
        $ownKelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Sendiri']);
        $otherKelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Lain']);

        $maleMumi = $this->createJamaah($ownKelompok, 'Mumi Belum Menikah Pria', 30, 'BELUM', 'L');
        $femaleMumi = $this->createJamaah($ownKelompok, 'Mumi Belum Menikah Wanita', 30, 'BELUM', 'P');
        $this->createJamaah($ownKelompok, 'Mumi Usia Dua Puluh Sembilan', 29, 'BELUM', 'P');
        $this->createJamaah($ownKelompok, 'Mumi Sudah Menikah', 30, 'MENIKAH', 'L');
        $this->createJamaah($ownKelompok, 'Janda Usia Tiga Puluh', 30, 'JANDA', 'P');
        $this->createJamaah($ownKelompok, 'Duda Usia Tiga Puluh', 30, 'DUDA', 'L');
        $this->createJamaah($otherKelompok, 'Mumi Kelompok Lain', 30, 'BELUM', 'L');

        $admin = User::factory()->create([
            'desa_id' => $desa->id,
            'kelompok_id' => $ownKelompok->id,
        ]);
        $admin->setRole(User::ROLE_ADMIN_KELOMPOK);
        $admin->setIsActive(true);
        $admin->save();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/AdminKelompok')
            ->where('notifications.mumi30Belum.count', 2)
            ->has('notifications.mumi30Belum.items', 2)
            ->where('notifications.mumi30Belum.items.0.id', $maleMumi->id)
            ->where('notifications.mumi30Belum.items.1.id', $femaleMumi->id)
            ->where('maritalDistribution.JANDA', 1)
            ->where('maritalDistribution.DUDA', 1));
    }

    private function createJamaah(
        Kelompok $kelompok,
        string $name,
        int $age,
        string $status,
        string $gender
    ): Jamaah {
        return Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => $name,
            'tgl_lahir' => Carbon::today()->subYears($age)->toDateString(),
            'jenis_kelamin' => $gender,
            'kelas_generus' => 'MUDA-MUDI',
            'status_pernikahan' => $status,
        ]);
    }
}
