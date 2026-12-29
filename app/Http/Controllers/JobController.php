<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Models\KategoriPekerjaan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    /**
     * Menampilkan daftar lowongan dengan fitur pencarian (PBI-04) dan filter lokasi (PBI-05).
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'keyword' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'min_salary' => 'nullable|integer|min:0',
            'id_kategori' => [
                'nullable',
                'integer',
                Rule::exists('kategori_pekerjaan', 'id_kategori')->where('status_kategori', 'aktif'),
            ],
        ]);

        $query = JobVacancy::with(['employer', 'kategori'])
            ->where('status_lowongan', 'aktif')
            ->whereHas('employer', function ($q) {
                $q->where('status_akun', 'aktif')
                    ->where('role', 'penyedia_pekerjaan');
            });

        // PBI-04: Pencarian berdasarkan judul, deskripsi keahlian, atau nama penyedia pekerjaan
        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->keyword);

            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', "%{$keyword}%")
                    ->orWhere('deskripsi', 'like', "%{$keyword}%")
                    ->orWhereHas('employer', function ($employerQuery) use ($keyword) {
                        $employerQuery->where('nama', 'like', "%{$keyword}%");
                    });
            });
        }

        // PBI-05: Filter berdasarkan lokasi
        if ($request->filled('location')) {
            $location = trim((string) $request->location);

            $query->where('lokasi', 'like', "%{$location}%");
        }

        // Filter opsional berdasarkan batas upah minimal
        if ($request->filled('min_salary')) {
            $query->where('upah', '>=', $validated['min_salary']);
        }

        if (isset($validated['id_kategori'])) {
            $query->where('id_kategori', $validated['id_kategori']);
        }

        $jobs = $query->latest('dibuat_pada')->paginate(9)->withQueryString();
        $categories = KategoriPekerjaan::where('status_kategori', 'aktif')->orderBy('nama_kategori')->get();

        return view('jobs.index', compact('jobs', 'categories'));
    }

    /**
     * Menampilkan halaman detail lowongan pekerjaan.
     */
    public function show($id)
    {
        $job = JobVacancy::with(['employer', 'kategori'])
            ->where('status_lowongan', 'aktif')
            ->whereHas('employer', function ($q) {
                $q->where('status_akun', 'aktif')
                    ->where('role', 'penyedia_pekerjaan');
            })
            ->findOrFail($id);

        return view('jobs.show', compact('job'));
    }
}
