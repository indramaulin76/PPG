<?php

namespace App\Services;

use App\Models\Jamaah;
use Illuminate\Support\Collection;

class JamaahCSVExportService
{
    private $filters = [];

    private $delimiter = ';';

    public function __construct(array $filters = [], string $delimiter = ';')
    {
        $this->filters = $filters;
        $this->delimiter = $delimiter;
    }

    public function export(): Collection
    {
        $user = auth()->user();
        $query = Jamaah::with(['kelompok.desa', 'keluarga']);

        if ($user->isAdminDesa()) {
            $query->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $query->where('kelompok_id', $user->kelompok_id);
        }

        $query
            ->when($this->filters['desa_id'] ?? null, function ($query, $desaId) {
                return $query->whereHas('kelompok', function ($q) use ($desaId) {
                    $q->where('desa_id', $desaId);
                });
            })
            ->when($this->filters['kelompok_id'] ?? null, function ($query, $kelompokId) {
                return $query->where('kelompok_id', $kelompokId);
            })
            ->when($this->filters['keluarga_id'] ?? null, function ($query, $keluargaId) {
                return $query->where('keluarga_id', $keluargaId);
            })
            ->when($this->filters['jenis_kelamin'] ?? null, function ($query, $gender) {
                return $query->where('jenis_kelamin', $gender);
            })
            ->when($this->filters['status_pernikahan'] ?? null, function ($query, $status) {
                return $query->where('status_pernikahan', $status);
            })
            ->when($this->filters['kategori_sodaqoh'] ?? null, function ($query, $sodaqoh) {
                return $query->where('kategori_sodaqoh', $sodaqoh);
            })
            ->when($this->filters['status_mubaligh'] ?? null, function ($query, $mubaligh) {
                return $query->where('status_mubaligh', $mubaligh);
            });

        if (! empty($this->filters['kelas_generus'])) {
            $query->where('kelas_generus', $this->filters['kelas_generus']);
        }

        if (! empty($this->filters['kategori_usia'])) {
            $query->byKategoriUsia($this->filters['kategori_usia']);
        }

        if (! empty($this->filters['search'])) {
            $query->search($this->filters['search']);
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    public function getHeadings(): array
    {
        return [
            'DESA',
            'KELOMPOK',
            'NAMA LENGKAP',
            'TEMPAT LAHIR',
            'TANGGAL LAHIR',
            'JENIS KELAMIN',
            'UMUR',
            'KELAS GENERUS',
            'STATUS PERNIKAHAN',
            'KATAGORI SODAQOH',
            'DAPUKAN',
            'PEKERJAAN',
            'DEWAN GURU',
            'PENDIDIKAN TERAKHIR',
            'PENDIDIKAN/AKTIVITAS',
            'KBM YANG DIMINATI',
            'NO TELEPON',
            'GOLONGAN DARAH',
        ];
    }

    public function mapToCSV(Collection $jamaahs): string
    {
        $headers = implode($this->delimiter, $this->getHeadings())."\n";
        $rows = '';

        foreach ($jamaahs as $jamaah) {
            $row = [
                $this->escapeCSV($jamaah->kelompok->desa->nama_desa ?? ''),
                $this->escapeCSV($jamaah->kelompok->nama_kelompok ?? ''),
                $this->escapeCSV($jamaah->nama_lengkap),
                $this->escapeCSV($jamaah->tempat_lahir ?? ''),
                $jamaah->tgl_lahir ?? '',
                $jamaah->jenis_kelamin,
                $jamaah->age ?? '',
                $this->escapeCSV($jamaah->kelas_generus ?? ''),
                $jamaah->status_pernikahan,
                $this->escapeCSV($jamaah->kategori_sodaqoh ?? ''),
                $this->escapeCSV($jamaah->dapukan ?? ''),
                $this->escapeCSV($jamaah->pekerjaan ?? ''),
                $this->escapeCSV($jamaah->status_mubaligh ?? ''),
                $this->escapeCSV($jamaah->pendidikan_terakhir ?? ''),
                $this->escapeCSV($jamaah->pendidikan_aktivitas ?? ''),
                $this->escapeCSV($jamaah->minat_kbm ?? ''),
                $this->escapeCSV($jamaah->no_telepon ?? ''),
                $this->escapeCSV($jamaah->golongan_darah ?? ''),
            ];

            $rows .= implode($this->delimiter, $row)."\n";
        }

        return $headers.$rows;
    }

    private function escapeCSV(string $value): string
    {
        if (empty($value)) {
            return '';
        }

        // Neutralize CSV formula injection (=, +, -, @, tab, CR)
        if (in_array(substr($value, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true)) {
            $value = "'".$value;
        }

        if ($this->delimiter === ';') {
            return '"'.str_replace('"', '""', $value).'"';
        }

        $value = str_replace('"', '""', $value);
        if (str_contains($value, ',') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"'.$value.'"';
        }

        return $value;
    }

    public function generateFilename(): string
    {
        $delimiterName = $this->delimiter === ';' ? 'semicolon' : 'comma';

        return 'data_jamaah_'.$delimiterName.'_'.now()->format('Y-m-d_His').'.csv';
    }
}
