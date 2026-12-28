<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ShareLink extends Model
{
    protected $fillable = [
        'token',
        'kelompok_id',
        'jamaah_id',
        'dibuat_oleh',
        'aktif',
        'kedaluwarsa',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'kedaluwarsa' => 'datetime',
    ];

    /**
     * Relasi ke Kelompok
     */
    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }

    /**
     * Relasi ke Jamaah
     */
    public function jamaah()
    {
        return $this->belongsTo(Jamaah::class);
    }

    /**
     * Relasi ke User (pembuat tautan)
     */
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Generate token unik
     */
    public static function generateToken(): string
    {
        do {
            $token = Str::random(32);
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Cek apakah tautan masih valid
     */
    public function isValid(): bool
    {
        if (! $this->aktif) {
            return false;
        }

        if ($this->kedaluwarsa && $this->kedaluwarsa->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Get URL tautan
     */
    public function getUrl(): string
    {
        return url('/form/'.$this->token);
    }

    /**
     * Scope: hanya tautan yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', true)
            ->where(function ($q) {
                $q->whereNull('kedaluwarsa')
                    ->orWhere('kedaluwarsa', '>', now());
            });
    }
}
