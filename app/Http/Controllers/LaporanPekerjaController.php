<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\LaporanPekerja;
use Illuminate\Http\Request;

class LaporanPekerjaController extends Controller
{
    public function store(Request $request, Lamaran $lamaran)
    {
        // Hanya penyedia lowongan yang boleh melapor
        if ($lamaran->lowongan->id_penyedia !== auth()->id()) {
            abort(403);
        }

        // Pekerjaan harus sudah selesai
        if ($lamaran->status_pekerjaan !== 'selesai') {
            return back()->with(
                'error',
                'Pekerjaan belum selesai.'
            );
        }

        // Validasi input laporan dan bukti
        $validated = $request->validate([
            'alasan' => 'required|string|max:255',
            'deskripsi' => 'required|string|min:10',
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'bukti.mimes' => 'Bukti harus berupa JPG, JPEG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 5 MB.',
        ]);

        // Upload bukti jika ada
        $pathBukti = null;

        if ($request->hasFile('bukti')) {
            $pathBukti = $request->file('bukti')
                ->store('bukti-laporan', 'public');
        }

        // Simpan laporan ke database
        LaporanPekerja::create([
            'id_lamaran' => $lamaran->id_lamaran,
            'alasan' => $validated['alasan'],
            'deskripsi' => $validated['deskripsi'],
            'bukti' => $pathBukti,
        ]);

        return back()->with(
            'success',
            'Laporan berhasil dikirim.'
        );
    }
}