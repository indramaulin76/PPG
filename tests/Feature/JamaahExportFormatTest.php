<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\Keluarga;
use App\Models\User;
use App\Services\JamaahCSVExportService;
use App\Services\JamaahCSVImportService;
use App\Services\JamaahExcelExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JamaahExportFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_and_excel_exports_have_matching_headings_and_include_pendidikan_aktivitas(): void
    {
        $user = User::factory()->create();
        $user->setRole(User::ROLE_SUPER_ADMIN);
        $user->setIsActive(true);
        $user->save();
        $this->actingAs($user);

        $desa = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok A']);
        Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Jakarta',
            'tgl_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L',
            'golongan_darah' => 'O',
            'kelas_generus' => 'UMUM',
            'status_pernikahan' => 'MENIKAH',
            'kategori_sodaqoh' => 'AGNIYA',
            'dapukan' => 'KI',
            'pekerjaan' => 'Guru',
            'status_mubaligh' => 'MT',
            'pendidikan_terakhir' => 'S1',
            'pendidikan_aktivitas' => 'Dosen',
            'minat_kbm' => 'TAHFID',
            'no_telepon' => '081234567890',
        ]);

        $csvService = new JamaahCSVExportService;
        $csvRows = explode("\n", $csvService->mapToCSV($csvService->export()));
        $csvHeadings = str_getcsv($csvRows[0], ';');
        $csvData = str_getcsv($csvRows[1], ';');
        $excelSheet = (new JamaahExcelExportService)->export()->getActiveSheet();

        $this->assertSame((new JamaahExcelExportService)->getHeadings(), $csvHeadings);
        $this->assertCount(18, $csvHeadings);
        $this->assertSame('PENDIDIKAN/AKTIVITAS', $csvHeadings[14]);
        $this->assertSame('Dosen', $csvData[14]);
        $this->assertSame('O', $csvData[17]);
        $this->assertSame('PENDIDIKAN/AKTIVITAS', $excelSheet->getCell('O1')->getValue());
        $this->assertSame('Dosen', $excelSheet->getCell('O2')->getValue());
        $this->assertSame('GOLONGAN DARAH', $excelSheet->getCell('R1')->getValue());
        $this->assertSame('O', $excelSheet->getCell('R2')->getValue());
    }

    public function test_exported_csv_round_trips_pendidikan_aktivitas_through_import(): void
    {
        $user = User::factory()->create();
        $user->setRole(User::ROLE_SUPER_ADMIN);
        $user->setIsActive(true);
        $user->save();
        $this->actingAs($user);

        $desa = Desa::create(['nama_desa' => 'DESA A', 'kode_desa' => 'A']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'KELOMPOK A']);
        Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'BUDI SANTOSO',
            'jenis_kelamin' => 'L',
            'pendidikan_aktivitas' => 'Dosen',
        ]);

        $exportService = new JamaahCSVExportService;
        $csv = $exportService->mapToCSV($exportService->export());
        $template = (new JamaahCSVImportService($user))->getCSVTemplate();
        $this->assertContains('PENDIDIKAN/AKTIVITAS', $template['headers']);

        $filePath = tempnam(sys_get_temp_dir(), 'jamaah-export-');
        $this->assertNotFalse($filePath);
        file_put_contents($filePath, $csv);

        try {
            $result = (new JamaahCSVImportService($user))->import($filePath);
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertSame(1, $result['success_count']);
        $this->assertSame(
            'Dosen',
            Jamaah::where('kelompok_id', $kelompok->id)
                ->where('nama_lengkap', 'BUDI SANTOSO')
                ->value('pendidikan_aktivitas')
        );
    }

    public function test_csv_and_excel_exports_respect_family_filter(): void
    {
        $user = User::factory()->create();
        $user->setRole(User::ROLE_SUPER_ADMIN);
        $user->setIsActive(true);
        $user->save();
        $this->actingAs($user);

        $desa = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok A']);
        $familyA = Keluarga::create(['no_kk' => '1111111111111111', 'kelompok_id' => $kelompok->id]);
        $familyB = Keluarga::create(['no_kk' => '2222222222222222', 'kelompok_id' => $kelompok->id]);
        Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'keluarga_id' => $familyA->id,
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
        ]);
        Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'keluarga_id' => $familyB->id,
            'nama_lengkap' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
        ]);

        $filters = ['keluarga_id' => $familyA->id];
        $csvService = new JamaahCSVExportService($filters);
        $csvResponse = $this->get(route('export.jamaah', $filters));
        $excelSheet = (new JamaahExcelExportService($filters))->export()->getActiveSheet();

        $csvResponse->assertOk();
        $this->assertStringContainsString('Budi Santoso', $csvResponse->getContent());
        $this->assertStringNotContainsString('Siti Aminah', $csvResponse->getContent());
        $this->assertCount(1, $csvService->export());
        $this->assertSame('Budi Santoso', $excelSheet->getCell('C2')->getValue());
        $this->assertSame(null, $excelSheet->getCell('C3')->getValue());
    }
}
