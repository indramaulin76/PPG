<?php

namespace Database\Seeders;

use App\Models\Jamaah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoJamaahSeeder extends Seeder
{
    private const TARGET_JAMAAH_COUNT = 6000;

    private const FAMILY_SIZE = 4;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo data can only be generated in the local environment.');
        }

        $kelompokIds = DB::table('kelompoks')->orderBy('id')->pluck('id')->all();
        if ($kelompokIds === []) {
            throw new RuntimeException('Create at least one kelompok before generating demo jamaah.');
        }

        $this->ensureStatusExamples($kelompokIds[0]);

        $existingJamaahCount = DB::table('jamaahs')->count();
        $jamaahsToCreate = self::TARGET_JAMAAH_COUNT - $existingJamaahCount;

        if ($jamaahsToCreate <= 0) {
            $this->command?->info("Database already contains {$existingJamaahCount} jamaah; no demo data added.");

            return;
        }

        $familiesToCreate = (int) ceil($jamaahsToCreate / self::FAMILY_SIZE);
        $nextNameNumber = DB::table('jamaahs')
            ->where('nama_lengkap', 'like', 'Jamaah Uji %')
            ->count() + 1;
        $nextFamilyNumber = 1;
        $today = Carbon::today();

        DB::transaction(function () use (
            $kelompokIds,
            $jamaahsToCreate,
            $familiesToCreate,
            $nextNameNumber,
            $nextFamilyNumber,
            $today
        ): void {
            $jamaahRows = [];
            $createdJamaahCount = 0;

            for ($familyIndex = 0; $familyIndex < $familiesToCreate; $familyIndex++) {
                $kelompokId = $kelompokIds[$familyIndex % count($kelompokIds)];
                $noKk = sprintf('%016d', $nextFamilyNumber++);

                while (DB::table('keluargas')->where('no_kk', $noKk)->exists()) {
                    $noKk = sprintf('%016d', $nextFamilyNumber++);
                }

                $familyId = DB::table('keluargas')->insertGetId([
                    'no_kk' => $noKk,
                    'alamat_rumah' => 'Alamat Fiktif',
                    'kelompok_id' => $kelompokId,
                    'created_at' => $today,
                    'updated_at' => $today,
                ]);

                $memberCount = min(self::FAMILY_SIZE, $jamaahsToCreate - $createdJamaahCount);
                $headId = null;

                for ($memberIndex = 0; $memberIndex < $memberCount; $memberIndex++) {
                    $nameNumber = $nextNameNumber++;
                    $age = $this->ageForFamilyMember($familyIndex, $memberIndex);
                    $role = match ($memberIndex) {
                        0 => 'KEPALA',
                        1 => 'ISTRI',
                        default => 'ANAK',
                    };
                    $row = [
                        'kelompok_id' => $kelompokId,
                        'keluarga_id' => $familyId,
                        'nama_lengkap' => 'Jamaah Uji '.$this->alphaCode($nameNumber),
                        'tempat_lahir' => 'Kota Uji',
                        'tgl_lahir' => $today->copy()->subYears($age)->subDays($nameNumber % 365)->toDateString(),
                        'jenis_kelamin' => $memberIndex === 0 ? 'L' : ($memberIndex === 1 ? 'P' : ($nameNumber % 2 ? 'L' : 'P')),
                        'golongan_darah' => ['A', 'B', 'AB', 'O'][$nameNumber % 4],
                        'kelas_generus' => $this->kelasForAge($age),
                        'status_pernikahan' => $memberIndex < 2 ? 'MENIKAH' : 'BELUM',
                        'kategori_sodaqoh' => Jamaah::KATEGORI_SODAQOH[$nameNumber % count(Jamaah::KATEGORI_SODAQOH)],
                        'dapukan' => Jamaah::DAPUKAN[$nameNumber % count(Jamaah::DAPUKAN)],
                        'pekerjaan' => $age < 18 ? 'Pelajar Uji' : 'Profesi Uji',
                        'status_mubaligh' => $nameNumber % 3 === 0
                            ? Jamaah::STATUS_MUBALIGH[$nameNumber % count(Jamaah::STATUS_MUBALIGH)]
                            : null,
                        'pendidikan_terakhir' => Jamaah::PENDIDIKAN[$nameNumber % count(Jamaah::PENDIDIKAN)],
                        'minat_kbm' => Jamaah::MINAT_KBM[$nameNumber % count(Jamaah::MINAT_KBM)],
                        'pendidikan_aktivitas' => 'Aktivitas Uji',
                        'no_telepon' => null,
                        'role_dlm_keluarga' => $role,
                        'created_at' => $today,
                        'updated_at' => $today,
                    ];

                    if ($memberIndex === 0) {
                        $headId = DB::table('jamaahs')->insertGetId($row);
                    } else {
                        $jamaahRows[] = $row;
                    }

                    $createdJamaahCount++;
                }

                if ($headId !== null) {
                    DB::table('keluargas')
                        ->where('id', $familyId)
                        ->update(['kepala_keluarga_id' => $headId]);
                }

                if (count($jamaahRows) >= 500) {
                    DB::table('jamaahs')->insert($jamaahRows);
                    $jamaahRows = [];
                }
            }

            if ($jamaahRows !== []) {
                DB::table('jamaahs')->insert($jamaahRows);
            }
        });

        $this->command?->info('Added '.$jamaahsToCreate.' synthetic jamaah and '.$familiesToCreate.' synthetic families.');
        $this->command?->info('Synthetic names start with "Jamaah Uji"; no phone numbers were generated.');
    }

    private function ensureStatusExamples(int $kelompokId): void
    {
        $today = Carbon::today();
        $examples = [
            ['name' => 'Jamaah Uji Mumi Belum Menikah Pria', 'age' => 30, 'gender' => 'L', 'status' => 'BELUM', 'kelas' => 'MUDA-MUDI'],
            ['name' => 'Jamaah Uji Mumi Belum Menikah Wanita', 'age' => 30, 'gender' => 'P', 'status' => 'BELUM', 'kelas' => 'MUDA-MUDI'],
            ['name' => 'Janda Uji', 'age' => 50, 'gender' => 'P', 'status' => 'JANDA', 'kelas' => 'UMUM'],
            ['name' => 'Duda Uji', 'age' => 55, 'gender' => 'L', 'status' => 'DUDA', 'kelas' => 'UMUM'],
        ];

        DB::transaction(function () use ($examples, $kelompokId, $today): void {
            foreach ($examples as $example) {
                if (DB::table('jamaahs')->where('nama_lengkap', $example['name'])->exists()) {
                    continue;
                }

                DB::table('jamaahs')->insert([
                    'kelompok_id' => $kelompokId,
                    'nama_lengkap' => $example['name'],
                    'tgl_lahir' => $today->copy()->subYears($example['age'])->toDateString(),
                    'jenis_kelamin' => $example['gender'],
                    'kelas_generus' => $example['kelas'],
                    'status_pernikahan' => $example['status'],
                    'no_telepon' => null,
                    'created_at' => $today,
                    'updated_at' => $today,
                ]);
            }
        });
    }

    private function ageForFamilyMember(int $familyIndex, int $memberIndex): int
    {
        return match ($memberIndex) {
            0 => 30 + ($familyIndex % 41),
            1 => 28 + (($familyIndex * 3) % 39),
            2 => 1 + ($familyIndex % 18),
            default => 1 + (($familyIndex + 7) % 18),
        };
    }

    private function kelasForAge(int $age): string
    {
        return match (true) {
            $age <= 5 => 'PAUD',
            $age <= 12 => 'KELAS '.min($age - 5, 6),
            $age <= 17 => 'KELAS '.($age - 6),
            $age <= 40 => 'MUDA-MUDI',
            $age >= 61 => 'SENIOR',
            default => 'UMUM',
        };
    }

    private function alphaCode(int $number): string
    {
        $code = '';

        do {
            $number--;
            $code = chr(65 + ($number % 26)).$code;
            $number = intdiv($number, 26);
        } while ($number > 0);

        return $code;
    }
}
