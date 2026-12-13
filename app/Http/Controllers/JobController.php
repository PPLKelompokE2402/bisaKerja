<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /**
     * Menampilkan daftar lowongan dengan fitur pencarian (PBI-04) dan filter lokasi (PBI-05).
     */
    public function index(Request $request)
    {
        // Validasi parameter input pencarian
        $request->validate([
            'keyword' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'min_salary' => 'nullable|integer|min:0',
        ]);

        $query = Job::query();

        // PBI-04: Filter pencarian berdasarkan kata kunci (judul, nama penyedia/perusahaan, atau deskripsi keahlian)
        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('company', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        // PBI-05: Filter pencarian berdasarkan lokasi
        if ($request->filled('location')) {
            $location = trim($request->location);
            $query->where('location', 'like', "%{$location}%");
        }

        // Filter opsional berdasarkan batas gaji minimal
        if ($request->filled('min_salary')) {
            $query->where('salary_min', '>=', $request->min_salary);
        }

        // Paginasi 9 data per halaman dengan mempertahankan query string pencarian
        $jobs = $query->latest()->paginate(9)->withQueryString();

        return view('jobs.index', compact('jobs'));
    }

    /**
     * Menampilkan halaman detail lowongan pekerjaan.
     */
    public function show($id)
    {
        $job = Job::findOrFail($id);
        return view('jobs.show', compact('job'));
    }
}
