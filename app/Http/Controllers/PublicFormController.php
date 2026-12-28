<?php

namespace App\Http\Controllers;

use App\Models\Jamaah;
use App\Models\ShareLink;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicFormController extends Controller
{
    /**
     * Display the public form for jamaah to fill/update their data.
     */
    public function show(string $token)
    {
        $shareLink = ShareLink::with(['kelompok.desa', 'jamaah'])
            ->where('token', $token)
            ->firstOrFail();

        if (! $shareLink->isValid()) {
            return Inertia::render('PublicForm/Expired', [
                'message' => 'Tautan ini sudah tidak berlaku atau sudah kedaluwarsa.',
            ]);
        }

        // If link is for specific jamaah, load their data
        $jamaah = null;
        if ($shareLink->jamaah_id) {
            $jamaah = $shareLink->jamaah;
        }

        $kelompok = $shareLink->kelompok ?? $jamaah?->kelompok;

        return Inertia::render('PublicForm/Form', [
            'token' => $token,
            'kelompok' => $kelompok?->nama_kelompok,
            'desa' => $kelompok?->desa?->nama_desa,
            'jamaah' => $jamaah ? [
                'id' => $jamaah->id,
                'nama_lengkap' => $jamaah->nama_lengkap,
                'tempat_lahir' => $jamaah->tempat_lahir,
                'tgl_lahir' => $jamaah->tgl_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $jamaah->jenis_kelamin,
                'golongan_darah' => $jamaah->golongan_darah,
                'kelas_generus' => $jamaah->kelas_generus,
                'status_pernikahan' => $jamaah->status_pernikahan,
                'dapukan' => $jamaah->dapukan,
                'pekerjaan' => $jamaah->pekerjaan,
                'status_mubaligh' => $jamaah->status_mubaligh,
                'pendidikan_terakhir' => $jamaah->pendidikan_terakhir,
                'minat_kbm' => $jamaah->minat_kbm,
                'pendidikan_aktivitas' => $jamaah->pendidikan_aktivitas,
                'no_telepon' => $jamaah->no_telepon,
                'role_dlm_keluarga' => $jamaah->role_dlm_keluarga,
            ] : null,
            'dropdowns' => [
                'status_pernikahan' => Jamaah::STATUS_PERNIKAHAN,
                'kelas_generus' => Jamaah::KELAS_GENERUS,
                'status_mubaligh' => Jamaah::STATUS_MUBALIGH,
                'pendidikan' => Jamaah::PENDIDIKAN,
                'dapukan' => Jamaah::DAPUKAN,
                'minat_kbm' => Jamaah::MINAT_KBM,
            ],
        ]);
    }

    /**
     * Store or update jamaah data from public form.
     */
    public function store(Request $request, string $token)
    {
        $shareLink = ShareLink::with(['kelompok.desa', 'jamaah'])
            ->where('token', $token)
            ->firstOrFail();

        if (! $shareLink->isValid()) {
            return back()->with('error', 'Tautan ini sudah tidak berlaku atau sudah kedaluwarsa.');
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'tempat_lahir' => 'nullable|string|max:100',
            'tgl_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'golongan_darah' => 'nullable|string|max:10',
            'kelas_generus' => 'nullable|string|max:50',
            'status_pernikahan' => 'nullable|in:BELUM,MENIKAH,JANDA,DUDA',
            'dapukan' => 'nullable|string|max:50',
            'pekerjaan' => 'nullable|string|max:50',
            'status_mubaligh' => 'nullable|string|max:50',
            'pendidikan_terakhir' => 'nullable|string|max:50',
            'minat_kbm' => 'nullable|string|max:50',
            'pendidikan_aktivitas' => 'nullable|string|max:100',
            'no_telepon' => 'nullable|string|max:20',
            'role_dlm_keluarga' => 'nullable|in:KEPALA,ISTRI,ANAK,LAINNYA',
        ]);

        // If link is for specific jamaah, update that jamaah
        if ($shareLink->jamaah_id) {
            $jamaah = $shareLink->jamaah;
            $jamaah->update($validated);

            return back()->with('success', 'Data Anda berhasil diperbarui. Terima kasih!');
        }

        // If link is for kelompok, create new jamaah or update existing by name matching
        $existingJamaah = Jamaah::where('kelompok_id', $shareLink->kelompok_id)
            ->where('nama_lengkap', $validated['nama_lengkap'])
            ->first();

        if ($existingJamaah) {
            // Update existing jamaah
            $existingJamaah->update($validated);

            return back()->with('success', 'Data Anda berhasil diperbarui. Terima kasih!');
        }

        // Create new jamaah
        $validated['kelompok_id'] = $shareLink->kelompok_id;
        Jamaah::create($validated);

        return back()->with('success', 'Data Anda berhasil disimpan. Terima kasih!');
    }
}
