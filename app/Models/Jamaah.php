<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Carbon\Carbon;

class Jamaah extends Model
{
    protected $fillable = [
        'kelompok_id',
        'keluarga_id',
        'nama_lengkap',
        'tempat_lahir',
        'tgl_lahir',
        'jenis_kelamin',
        'golongan_darah',
        'kelas_generus',
        'status_pernikahan',
        'kategori_sodaqoh',
        'dapukan',
        'pekerjaan',
        'status_mubaligh',
        'pendidikan_terakhir',
        'minat_kbm',
        'pendidikan_aktivitas',
        'no_telepon',
        'role_dlm_keluarga',
    ];

    protected $casts = [
        'tgl_lahir' => 'date',
    ];

    // DEFINISI OPSI DROPDOWN (Single Source of Truth)
    const STATUS_PERNIKAHAN = ['BELUM', 'MENIKAH', 'JANDA', 'DUDA'];
    
    const KELAS_GENERUS = [
        'PRA-PAUD', 'CABERAWIT', 'PAUD',
        'KELAS 1', 'KELAS 2', 'KELAS 3', 'KELAS 4', 'KELAS 5', 'KELAS 6',
        'KELAS 7', 'KELAS 8', 'KELAS 9', 'KELAS 10', 'KELAS 11', 'KELAS 12',
        'PRA REMAJA', 'UMUM', 'PELAJAR', 'MUDA-MUDI', 'USIA NIKAH', 'SENIOR',
    ];
    
    const KATEGORI_SODAQOH = ['AGNIYA SUPER PLUS', 'AGNIYA SUPER', 'AGNIYA', 'CALON AGNIYA', 'MAHASISWA', 'PELAJAR'];
    
    const DAPUKAN = ['KI', 'WAKIL KI', 'KU', 'PKU', 'PENEROBOS', 'MT', 'RUKYAH'];

    const STATUS_MUBALIGH = ['MT', 'MS', 'ASISTEN'];

    const PENDIDIKAN = ['SD', 'SMP', 'SMA/SMK', 'DIPLOMA', 'S1', 'S2', 'S3'];

    const MINAT_KBM = ['PRAMUKA', 'PERSINAS', 'TAHFID', 'FORSGI'];

    // Age-category ranges [min, max] used across index/exports
    const USIA_RANGES = [
        'BALITA' => [0, 5],
        'CABERAWIT' => [6, 12],
        'REMAJA' => [13, 17],
        'MUMI' => [18, 40],
        'DEWASA' => [41, 60],
        'LANSIA' => [61, 150],
    ];

    // Kelas Generus dipakai sebagai fallback kategori usia jika tanggal lahir kosong.
    const KELAS_GENERUS_USIA_MAP = [
        'PRA-PAUD' => 'BALITA',
        'CABERAWIT' => 'CABERAWIT',
        'PAUD' => 'BALITA',
        'KELAS 1' => 'CABERAWIT',
        'KELAS 2' => 'CABERAWIT',
        'KELAS 3' => 'CABERAWIT',
        'KELAS 4' => 'CABERAWIT',
        'KELAS 5' => 'CABERAWIT',
        'KELAS 6' => 'CABERAWIT',
        'PRA REMAJA' => 'REMAJA',
        'KELAS 7' => 'REMAJA',
        'KELAS 8' => 'REMAJA',
        'KELAS 9' => 'REMAJA',
        'KELAS 10' => 'REMAJA',
        'KELAS 11' => 'REMAJA',
        'KELAS 12' => 'REMAJA',
        'MUDA-MUDI' => 'MUMI',
        'USIA NIKAH' => 'MUMI',
        'SENIOR' => 'LANSIA',
    ];

    /**
     * Relasi N:1 ke Kelompok
     */
    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }

    /**
     * Relasi N:1 ke Keluarga
     */
    public function keluarga()
    {
        return $this->belongsTo(Keluarga::class);
    }

    /**
     * Accessor: Hitung umur otomatis dari tanggal lahir
     * Laravel 12 style menggunakan Attribute class
     */
    protected function age(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tgl_lahir 
                ? Carbon::parse($this->tgl_lahir)->age 
                : null,
        );
    }

    /**
     * Accessor: Kategori usia otomatis.
     * Tanggal lahir menjadi acuan utama. Kelas Generus hanya menjadi fallback
     * jika tanggal lahir kosong:
     * BALITA (0-5), CABERAWIT (6-12), REMAJA (13-17),
     * MUMI (18-40), DEWASA (41-60), LANSIA (61+).
     */
    protected function kategoriUsia(): Attribute
    {
        return Attribute::make(
            get: function () {
                $umur = $this->age;
                if ($umur !== null) {
                    return match (true) {
                        $umur <= 5 => 'BALITA',
                        $umur <= 12 => 'CABERAWIT',
                        $umur <= 17 => 'REMAJA',
                        $umur <= 40 => 'MUMI',
                        $umur <= 60 => 'DEWASA',
                        default => 'LANSIA',
                    };
                }

                $kelas = $this->kelas_generus ? strtoupper(trim($this->kelas_generus)) : null;
                if ($kelas && isset(self::KELAS_GENERUS_USIA_MAP[$kelas])) {
                    return self::KELAS_GENERUS_USIA_MAP[$kelas];
                }

                return 'TIDAK DIKETAHUI';
            }
        );
    }

    /**
     * Query Scope: Filter by Desa
     */
    public function scopeByDesa($query, $desaId)
    {
        return $query->whereHas('kelompok', function ($q) use ($desaId) {
            $q->where('desa_id', $desaId);
        });
    }

    /**
     * Query Scope: Filter by Kelompok
     */
    public function scopeByKelompok($query, $kelompokId)
    {
        return $query->where('kelompok_id', $kelompokId);
    }

    /**
     * Query Scope: Filter by kategori usia (BALITA/CABERAWIT/REMAJA/MUMI/DEWASA/LANSIA).
     * Tanggal lahir menjadi acuan utama; kelas_generus hanya dipakai jika
     * tanggal lahir kosong.
     */
    public function scopeByKategoriUsia($query, $kategori)
    {
        if (! isset(self::USIA_RANGES[$kategori])) {
            return $query;
        }

        [$min, $max] = self::USIA_RANGES[$kategori];
        $kelasForKategori = array_keys(array_filter(
            self::KELAS_GENERUS_USIA_MAP,
            fn ($v) => $v === $kategori
        ));

        return $query->where(function ($q) use ($kelasForKategori, $min, $max) {
            $q->whereRaw('TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) BETWEEN ? AND ?', [$min, $max]);

            if ($kelasForKategori) {
                $q->orWhere(function ($fallback) use ($kelasForKategori) {
                    $fallback->whereNull('tgl_lahir')
                        ->whereIn('kelas_generus', $kelasForKategori);
                });
            }
        });
    }

    /**
     * Query Scope: Filter by marital status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status_pernikahan', $status);
    }

    /**
     * Query Scope: Search by name
     */
    public function scopeSearch($query, $keyword)
    {
        // Safe parameter binding to prevent SQL injection
        $searchTerm = '%' . $keyword . '%';
        return $query->where('nama_lengkap', 'LIKE', $searchTerm);
    }

    /**
     * Query Scope: Filter by gender
     */
    public function scopeByGender($query, $gender)
    {
        return $query->where('jenis_kelamin', $gender);
    }
}
