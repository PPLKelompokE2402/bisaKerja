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
        if (
            $lamaran->lowongan->id_penyedia !== auth()->id()
        ) {
            abort(403);
        }

        // Pekerjaan harus sudah selesai
        if ($lamaran->status_pekerjaan !== 'selesai') {
            return back()->with(
                'error',
                'Pekerjaan belum selesai.'
            );
        }

        // Validasi input laporan
        $validated = $request->validate([
            'alasan' => 'required|string|max:255',
            'deskripsi' => 'required|string|min:10',
        ]);

        // Simpan laporan ke database
        LaporanPekerja::create([
            'id_lamaran' => $lamaran->id_lamaran,
            'alasan' => $validated['alasan'],
            'deskripsi' => $validated['deskripsi'],
        ]);

        return back()->with(
            'success',
            'Laporan berhasil dikirim.'
        );
    }
}