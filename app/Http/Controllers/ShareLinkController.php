<?php

namespace App\Http\Controllers;

use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\ShareLink;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShareLinkController extends Controller
{
    /**
     * Display a listing of share links.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = ShareLink::with(['kelompok.desa', 'jamaah', 'pembuat'])
            ->orderBy('created_at', 'desc');

        // Auto-scope based on role
        if ($user->isAdminDesa()) {
            $query->where(function ($q) use ($user) {
                $q->whereHas('kelompok', fn ($kelompok) => $kelompok->where('desa_id', $user->desa_id))
                    ->orWhereHas('jamaah.kelompok', fn ($kelompok) => $kelompok->where('desa_id', $user->desa_id));
            });
        } elseif ($user->isAdminKelompok()) {
            $query->where(function ($q) use ($user) {
                $q->where('kelompok_id', $user->kelompok_id)
                    ->orWhereHas('jamaah', fn ($jamaah) => $jamaah->where('kelompok_id', $user->kelompok_id));
            });
        }

        // Filter by aktif status
        if ($request->filled('status')) {
            if ($request->status === 'aktif') {
                $query->aktif();
            } elseif ($request->status === 'nonaktif') {
                $query->where('aktif', false);
            }
        }

        $shareLinks = $query->paginate(15)
            ->withQueryString()
            ->through(fn ($link) => [
                'id' => $link->id,
                'token' => $link->token,
                'url' => $link->getUrl(),
                'kelompok' => $link->kelompok?->nama_kelompok,
                'kelompok_id' => $link->kelompok_id,
                'jamaah' => $link->jamaah?->nama_lengkap,
                'jamaah_id' => $link->jamaah_id,
                'aktif' => $link->aktif,
                'kedaluwarsa' => $link->kedaluwarsa?->format('d/m/Y H:i'),
                'dibuat_oleh' => $link->pembuat?->name,
                'created_at' => $link->created_at->format('d/m/Y H:i'),
            ]);

        $kelompoks = match (true) {
            $user->isSuperAdmin() => Kelompok::with('desa')->select('id', 'desa_id', 'nama_kelompok')->orderBy('nama_kelompok')->get(),
            $user->isAdminDesa() => Kelompok::where('desa_id', $user->desa_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            $user->isAdminKelompok() => Kelompok::where('id', $user->kelompok_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            default => collect(),
        };

        return Inertia::render('ShareLink/Index', [
            'shareLinks' => $shareLinks,
            'filters' => $request->only(['status']),
            'kelompoks' => $kelompoks,
        ]);
    }

    /**
     * Show the form for creating a new share link.
     */
    public function create()
    {
        $user = auth()->user();

        $kelompoks = match (true) {
            $user->isSuperAdmin() => Kelompok::with('desa')->select('id', 'desa_id', 'nama_kelompok')->orderBy('nama_kelompok')->get(),
            $user->isAdminDesa() => Kelompok::where('desa_id', $user->desa_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            $user->isAdminKelompok() => Kelompok::where('id', $user->kelompok_id)->select('id', 'desa_id', 'nama_kelompok')->get(),
            default => collect(),
        };

        // Get jamaahs for single jamaah link (scoped to user's wilayah)
        $jamaahsQuery = Jamaah::with('kelompok.desa');
        if ($user->isAdminDesa()) {
            $jamaahsQuery->whereHas('kelompok', fn ($q) => $q->where('desa_id', $user->desa_id));
        } elseif ($user->isAdminKelompok()) {
            $jamaahsQuery->where('kelompok_id', $user->kelompok_id);
        }
        $jamaahs = $jamaahsQuery->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'kelompok_id']);

        return Inertia::render('ShareLink/Create', [
            'kelompoks' => $kelompoks,
            'jamaahs' => $jamaahs,
        ]);
    }

    /**
     * Store a newly created share link in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'tipe' => 'required|in:kelompok,jamaah',
            'kelompok_id' => 'required_if:tipe,kelompok|nullable|exists:kelompoks,id',
            'jamaah_id' => 'required_if:tipe,jamaah|nullable|exists:jamaahs,id',
            'kedaluwarsa' => 'nullable|date|after:today',
        ]);

        // Security: validate kelompok access
        if ($validated['tipe'] === 'kelompok') {
            $kelompok = Kelompok::find($validated['kelompok_id']);
            if ($user->isAdminDesa() && $kelompok?->desa_id !== $user->desa_id) {
                abort(403, 'Anda tidak bisa membuat tautan untuk kelompok di desa lain');
            } elseif ($user->isAdminKelompok() && $validated['kelompok_id'] !== $user->kelompok_id) {
                abort(403, 'Anda tidak bisa membuat tautan untuk kelompok lain');
            }
        }

        // Security: validate jamaah access
        if ($validated['tipe'] === 'jamaah') {
            $jamaah = Jamaah::find($validated['jamaah_id']);
            if ($user->isAdminDesa() && $jamaah?->kelompok?->desa_id !== $user->desa_id) {
                abort(403, 'Anda tidak bisa membuat tautan untuk jamaah di desa lain');
            } elseif ($user->isAdminKelompok() && $jamaah?->kelompok_id !== $user->kelompok_id) {
                abort(403, 'Anda tidak bisa membuat tautan untuk jamaah di kelompok lain');
            }
        }

        $shareLink = ShareLink::create([
            'token' => ShareLink::generateToken(),
            'kelompok_id' => $validated['tipe'] === 'kelompok' ? $validated['kelompok_id'] : null,
            'jamaah_id' => $validated['tipe'] === 'jamaah' ? $validated['jamaah_id'] : null,
            'dibuat_oleh' => $user->id,
            'aktif' => true,
            'kedaluwarsa' => $validated['kedaluwarsa'] ?? null,
        ]);

        return redirect()->route('share-link.index')
            ->with('success', 'Tautan berhasil dibuat: '.$shareLink->getUrl());
    }

    /**
     * Toggle aktif status of share link.
     */
    public function toggle(ShareLink $shareLink)
    {
        $user = auth()->user();

        // Security: Check access
        $kelompokId = $shareLink->kelompok_id ?? $shareLink->jamaah?->kelompok_id;
        $desaId = $shareLink->kelompok?->desa_id
            ?? $shareLink->jamaah?->kelompok?->desa_id;

        if ($user->isAdminDesa() && $desaId !== $user->desa_id) {
            abort(403, 'Anda tidak memiliki akses ke tautan ini');
        } elseif ($user->isAdminKelompok() && $kelompokId !== $user->kelompok_id) {
            abort(403, 'Anda tidak memiliki akses ke tautan ini');
        }

        $shareLink->aktif = ! $shareLink->aktif;
        $shareLink->save();

        return back()->with('success', $shareLink->aktif ? 'Tautan diaktifkan.' : 'Tautan dinonaktifkan.');
    }

    /**
     * Remove the specified share link from storage.
     */
    public function destroy(ShareLink $shareLink)
    {
        $user = auth()->user();

        // Security: Check access
        $kelompokId = $shareLink->kelompok_id ?? $shareLink->jamaah?->kelompok_id;
        $desaId = $shareLink->kelompok?->desa_id
            ?? $shareLink->jamaah?->kelompok?->desa_id;

        if ($user->isAdminDesa() && $desaId !== $user->desa_id) {
            abort(403, 'Anda tidak memiliki akses ke tautan ini');
        } elseif ($user->isAdminKelompok() && $kelompokId !== $user->kelompok_id) {
            abort(403, 'Anda tidak memiliki akses ke tautan ini');
        }

        $shareLink->delete();

        return back()->with('success', 'Tautan berhasil dihapus.');
    }
}
