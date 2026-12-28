<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\Keluarga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JamaahFamilyFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_kelompok_can_filter_by_family_only_within_own_kelompok(): void
    {
        $this->withoutVite();

        $desa = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $ownKelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok A']);
        $otherKelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok B']);
        $ownFamily = Keluarga::create([
            'no_kk' => '1111111111111111',
            'kelompok_id' => $ownKelompok->id,
        ]);
        $otherFamily = Keluarga::create([
            'no_kk' => '2222222222222222',
            'kelompok_id' => $otherKelompok->id,
        ]);
        $ownJamaah = Jamaah::create([
            'kelompok_id' => $ownKelompok->id,
            'keluarga_id' => $ownFamily->id,
            'nama_lengkap' => 'Jamaah Kelompok A',
            'jenis_kelamin' => 'L',
        ]);
        Jamaah::create([
            'kelompok_id' => $otherKelompok->id,
            'keluarga_id' => $otherFamily->id,
            'nama_lengkap' => 'Jamaah Kelompok B',
            'jenis_kelamin' => 'L',
        ]);

        $admin = User::factory()->create([
            'desa_id' => $desa->id,
            'kelompok_id' => $ownKelompok->id,
        ]);
        $admin->setRole(User::ROLE_ADMIN_KELOMPOK);
        $admin->setIsActive(true);
        $admin->save();

        $response = $this->actingAs($admin)->get(route('jamaah.index', [
            'keluarga_id' => $ownFamily->id,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Jamaah/Index')
            ->has('jamaahs.data', 1)
            ->where('jamaahs.data.0.id', $ownJamaah->id)
            ->has('keluargas', 1)
            ->where('keluargas.0.id', $ownFamily->id));

        $otherFamilyResponse = $this->actingAs($admin)->get(route('jamaah.index', [
            'keluarga_id' => $otherFamily->id,
        ]));

        $otherFamilyResponse->assertInertia(fn (Assert $page) => $page
            ->has('jamaahs.data', 0)
            ->has('keluargas', 1)
            ->where('keluargas.0.id', $ownFamily->id));
    }
}
