<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JamaahAgeCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_age_ranges_use_the_new_categories_and_drive_filters(): void
    {
        $desa = Desa::create(['nama_desa' => 'Desa Uji', 'kode_desa' => 'U']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Uji']);

        $cases = [
            [0, 'BALITA', 'UMUM'],
            [5, 'BALITA', 'UMUM'],
            [6, 'CABERAWIT', 'UMUM'],
            [10, 'CABERAWIT', 'PAUD'],
            [12, 'CABERAWIT', 'KELAS 7'],
            [13, 'REMAJA', 'UMUM'],
            [17, 'REMAJA', 'UMUM'],
            [18, 'MUMI', 'UMUM'],
            [25, 'MUMI', 'KELAS 5'],
            [40, 'MUMI', 'UMUM'],
            [41, 'DEWASA', 'UMUM'],
            [60, 'DEWASA', 'UMUM'],
            [61, 'LANSIA', 'UMUM'],
        ];
        $jamaahsByAge = [];

        foreach ($cases as [$age, $category, $kelasGenerus]) {
            $jamaah = $this->createJamaah($kelompok->id, $age, $kelasGenerus);
            $jamaahsByAge[$age] = $jamaah;
            $this->assertSame($category, $jamaah->kategori_usia, "Unexpected category for age {$age}.");
        }

        $classOnlyMumi = Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'Jamaah Mumi Tanpa Tanggal',
            'jenis_kelamin' => 'P',
            'kelas_generus' => 'MUDA-MUDI',
        ]);

        $this->assertTrue(
            Jamaah::byKategoriUsia('CABERAWIT')->whereKey($jamaahsByAge[10]->id)->exists()
        );
        $this->assertTrue(
            Jamaah::byKategoriUsia('CABERAWIT')->whereKey($jamaahsByAge[12]->id)->exists()
        );
        $this->assertFalse(
            Jamaah::byKategoriUsia('CABERAWIT')->whereKey($jamaahsByAge[13]->id)->exists()
        );
        $this->assertTrue(
            Jamaah::byKategoriUsia('MUMI')->whereKey($jamaahsByAge[25]->id)->exists()
        );
        $this->assertTrue(
            Jamaah::byKategoriUsia('MUMI')->whereKey($jamaahsByAge[18]->id)->exists()
        );
        $this->assertTrue(
            Jamaah::byKategoriUsia('MUMI')->whereKey($jamaahsByAge[40]->id)->exists()
        );
        $this->assertFalse(
            Jamaah::byKategoriUsia('MUMI')->whereKey($jamaahsByAge[41]->id)->exists()
        );
        $this->assertTrue(
            Jamaah::byKategoriUsia('MUMI')->whereKey($classOnlyMumi->id)->exists()
        );
        $this->assertSame('MUMI', $classOnlyMumi->kategori_usia);
    }

    private function createJamaah(int $kelompokId, int $age, string $kelasGenerus): Jamaah
    {
        return Jamaah::create([
            'kelompok_id' => $kelompokId,
            'nama_lengkap' => 'Jamaah Uji '.$age,
            'tgl_lahir' => Carbon::today()->subYears($age)->subDay()->toDateString(),
            'jenis_kelamin' => 'L',
            'kelas_generus' => $kelasGenerus,
        ]);
    }
}
