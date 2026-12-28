<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\Kelompok;
use App\Models\Keluarga;
use Illuminate\Http\Request;
use Inertia\Inertia;

class KeluargaController extends Controller
{
    /**
     * Display a listing of keluarga.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Keluarga::with(['kelompok.desa', 'kepalaKeluarga'])
            ->withCount('anggota');

        // Auto-scope based on role
        if ($user->isAdminDesa()) {
            $query->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $query->where('kelompok_id', $user->kelompok_id);
        }

        // Filter by desa
        if ($request->filled('desa_id')) {
            $query->whereHas('kelompok', fn ($q) => $q->where('desa_id', $request->desa_id));
        }

        // Filter by kelompok
        if ($request->filled('kelompok_id')) {
            $query->where('kelompok_id', $request->kelompok_id);
        }

        // Search by no_kk or kepala keluarga name
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('no_kk', 'like', '%'.$request->search.'%')
                    ->orWhereHas('kepalaKeluarga', fn ($k) => $k->where('nama_lengkap', 'like', '%'.$request->search.'%'));
            });
        }

        $keluargas = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($keluarga) => [
                'id' => $keluarga->id,
                'no_kk' => $keluarga->no_kk,
                'alamat_rumah' => $keluarga->alamat_rumah,
                'kepala_keluarga' => $keluarga->kepalaKeluarga?->nama_lengkap,
                'kepala_keluarga_id' => $keluarga->kepala_keluarga_id,
                'kelompok' => $keluarga->kelompok?->nama_kelompok,
                'kelompok_id' => $keluarga->kelompok_id,
                'desa' => $keluarga->kelompok?->desa?->nama_desa,
                'jumlah_anggota' => $keluarga->jumlah_anggota,
            ]);

        $desas = match (true) {
            $user->isSuperAdmin() => Desa::select('id', 'nama_desa')->orderBy('nama_desa')->get(),
            $user->isAdminDesa() => Desa::where('id', $user->desa_id)->select('id', 'nama_desa')->get(),
            default => collect(),
        };

        $kelompoks = match (true) {
            $user->isSuperAdmin() => Kelompok::select('id', 'desa_id', 'nama_kelompok')->orderBy('nama_kelompok')->get(),
            $user->isAdminDesa() => Kelompok::where('desa_id', $user->desa_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            $user->isAdminKelompok() => Kelompok::where('id', $user->kelompok_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            default => collect(),
        };

        $jamaahsQuery = \App\Models\Jamaah::select('id', 'nama_lengkap', 'kelompok_id')
            ->orderBy('nama_lengkap');
        if ($user->isAdminDesa()) {
            $jamaahsQuery->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $jamaahsQuery->where('kelompok_id', $user->kelompok_id);
        }
        $jamaahs = $jamaahsQuery->get();

        return Inertia::render('Keluarga/Index', [
            'keluargas' => $keluargas,
            'filters' => $request->only(['search', 'desa_id', 'kelompok_id']),
            'desas' => $desas,
            'kelompoks' => $kelompoks,
            'jamaahs' => $jamaahs,
        ]);
    }

    /**
     * Show the form for creating a new keluarga.
     */
    public function create()
    {
        $user = auth()->user();

        $desas = match (true) {
            $user->isSuperAdmin() => Desa::select('id', 'nama_desa')->orderBy('nama_desa')->get(),
            $user->isAdminDesa() => Desa::where('id', $user->desa_id)->select('id', 'nama_desa')->get(),
            default => collect(),
        };

        $kelompoks = match (true) {
            $user->isSuperAdmin() => Kelompok::with('desa')->select('id', 'desa_id', 'nama_kelompok')->orderBy('nama_kelompok')->get(),
            $user->isAdminDesa() => Kelompok::where('desa_id', $user->desa_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            $user->isAdminKelompok() => Kelompok::where('id', $user->kelompok_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            default => collect(),
        };

        // Get jamaahs for kepala keluarga selection (scoped to user's wilayah)
        $jamaahsQuery = \App\Models\Jamaah::with('kelompok.desa');
        if ($user->isAdminDesa()) {
            $jamaahsQuery->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $jamaahsQuery->where('kelompok_id', $user->kelompok_id);
        }
        $jamaahs = $jamaahsQuery->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'kelompok_id']);

        return Inertia::render('Keluarga/Create', [
            'desas' => $desas,
            'kelompoks' => $kelompoks,
            'jamaahs' => $jamaahs,
        ]);
    }

    /**
     * Store a newly created keluarga in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'no_kk' => 'required|string|max:20|unique:keluargas',
            'alamat_rumah' => 'nullable|string|max:255',
            'kelompok_id' => 'required|exists:kelompoks,id',
            'kepala_keluarga_id' => 'nullable|exists:jamaahs,id',
        ]);

        // Security: validate kelompok access
        $kelompok = Kelompok::find($validated['kelompok_id']);
        if ($user->isAdminDesa() && $kelompok?->desa_id !== $user->desa_id) {
            abort(403, 'Anda tidak bisa menambahkan keluarga di desa lain');
        } elseif ($user->isAdminKelompok() && $validated['kelompok_id'] !== $user->kelompok_id) {
            abort(403, 'Anda tidak bisa menambahkan keluarga di kelompok lain');
        }

        if (! empty($validated['kepala_keluarga_id'])) {
            $kepalaKeluarga = \App\Models\Jamaah::find($validated['kepala_keluarga_id']);
            if ($kepalaKeluarga?->kelompok_id !== (int) $validated['kelompok_id']) {
                return back()->withErrors([
                    'kepala_keluarga_id' => 'Kepala keluarga harus berasal dari kelompok yang dipilih.',
                ]);
            }
        }

        Keluarga::create($validated);

        return redirect()->route('keluarga.index')
            ->with('success', 'Keluarga berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified keluarga.
     */
    public function edit(Keluarga $keluarga)
    {
        $user = auth()->user();

        // Security: Check access
        if ($user->isAdminDesa() && $keluarga->kelompok?->desa_id !== $user->desa_id) {
            abort(403, 'Anda tidak bisa mengedit keluarga di desa lain');
        } elseif ($user->isAdminKelompok() && $keluarga->kelompok_id !== $user->kelompok_id) {
            abort(403, 'Anda tidak bisa mengedit keluarga di kelompok lain');
        }

        $desas = match (true) {
            $user->isSuperAdmin() => Desa::select('id', 'nama_desa')->orderBy('nama_desa')->get(),
            $user->isAdminDesa() => Desa::where('id', $user->desa_id)->select('id', 'nama_desa')->get(),
            default => collect(),
        };

        $kelompoks = match (true) {
            $user->isSuperAdmin() => Kelompok::with('desa')->select('id', 'desa_id', 'nama_kelompok')->orderBy('nama_kelompok')->get(),
            $user->isAdminDesa() => Kelompok::where('desa_id', $user->desa_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            $user->isAdminKelompok() => Kelompok::where('id', $user->kelompok_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            default => collect(),
        };

        $jamaahsQuery = \App\Models\Jamaah::with('kelompok.desa');
        if ($user->isAdminDesa()) {
            $jamaahsQuery->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $jamaahsQuery->where('kelompok_id', $user->kelompok_id);
        }
        $jamaahs = $jamaahsQuery->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'kelompok_id']);

        return Inertia::render('Keluarga/Edit', [
            'keluarga' => [
                'id' => $keluarga->id,
                'no_kk' => $keluarga->no_kk,
                'alamat_rumah' => $keluarga->alamat_rumah,
                'kelompok_id' => $keluarga->kelompok_id,
                'kepala_keluarga_id' => $keluarga->kepala_keluarga_id,
            ],
            'desas' => $desas,
            'kelompoks' => $kelompoks,
            'jamaahs' => $jamaahs,
        ]);
    }

    /**
     * Update the specified keluarga in storage.
     */
    public function update(Request $request, Keluarga $keluarga)
    {
        $user = auth()->user();

        // Security: Check access
        if ($user->isAdminDesa() && $keluarga->kelompok?->desa_id !== $user->desa_id) {
            abort(403, 'Anda tidak bisa mengedit keluarga di desa lain');
        } elseif ($user->isAdminKelompok() && $keluarga->kelompok_id !== $user->kelompok_id) {
            abort(403, 'Anda tidak bisa mengedit keluarga di kelompok lain');
        }

        $validated = $request->validate([
            'no_kk' => 'required|string|max:20|unique:keluargas,no_kk,'.$keluarga->id,
            'alamat_rumah' => 'nullable|string|max:255',
            'kelompok_id' => 'required|exists:kelompoks,id',
            'kepala_keluarga_id' => 'nullable|exists:jamaahs,id',
        ]);

        // Security: validate kelompok access
        $kelompok = Kelompok::find($validated['kelompok_id']);
        if ($user->isAdminDesa() && $kelompok?->desa_id !== $user->desa_id) {
            abort(403, 'Anda tidak bisa memindahkan keluarga ke desa lain');
        } elseif ($user->isAdminKelompok() && $validated['kelompok_id'] !== $user->kelompok_id) {
            abort(403, 'Anda tidak bisa memindahkan keluarga ke kelompok lain');
        }

        if (! empty($validated['kepala_keluarga_id'])) {
            $kepalaKeluarga = \App\Models\Jamaah::find($validated['kepala_keluarga_id']);
            if ($kepalaKeluarga?->kelompok_id !== (int) $validated['kelompok_id']) {
                return back()->withErrors([
                    'kepala_keluarga_id' => 'Kepala keluarga harus berasal dari kelompok yang dipilih.',
                ]);
            }
        }

        $keluarga->update($validated);

        return redirect()->route('keluarga.index')
            ->with('success', 'Keluarga berhasil diperbarui.');
    }

    /**
     * Remove the specified keluarga from storage.
     */
    public function destroy(Keluarga $keluarga)
    {
        $user = auth()->user();

        // Security: Check access
        if ($user->isAdminDesa() && $keluarga->kelompok?->desa_id !== $user->desa_id) {
            abort(403, 'Anda tidak bisa menghapus keluarga di desa lain');
        } elseif ($user->isAdminKelompok() && $keluarga->kelompok_id !== $user->kelompok_id) {
            abort(403, 'Anda tidak bisa menghapus keluarga di kelompok lain');
        }

        $anggotaCount = $keluarga->anggota()->count();
        if ($anggotaCount > 0) {
            return back()->with('error', "Tidak dapat menghapus keluarga yang masih memiliki {$anggotaCount} anggota. Hapus atau pindahkan anggotanya terlebih dahulu.");
        }

        $keluarga->delete();

        return redirect()->route('keluarga.index')
            ->with('success', 'Keluarga berhasil dihapus.');
    }
}
