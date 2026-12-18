<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriPekerjaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori pekerjaan beserta filter dan ringkasan data.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $query = KategoriPekerjaan::query()
            ->withCount([
                'lowongan as total_lowongan_count',
                'lowongan as lowongan_aktif_count' => function ($q): void {
                    $q->where('status_lowongan', 'aktif');
                },
            ]);

        if (! empty($validated['q'])) {
            $keyword = trim($validated['q']);
            $query->where(function ($q) use ($keyword): void {
                $q->where('nama_kategori', 'like', "%{$keyword}%")
                    ->orWhere('deskripsi', 'like', "%{$keyword}%");
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status_kategori', $validated['status']);
        }

        $categories = $query
            ->orderBy('nama_kategori')
            ->get();

        $summary = [
            'total_kategori' => KategoriPekerjaan::count(),
            'kategori_aktif' => KategoriPekerjaan::where('status_kategori', 'aktif')->count(),
            'kategori_nonaktif' => KategoriPekerjaan::where('status_kategori', 'nonaktif')->count(),
            'total_lowongan_aktif' => (int) $categories->sum('lowongan_aktif_count'),
        ];

        return view('admin.kategori', compact('categories', 'summary'));
    }

    /**
     * Menyimpan kategori pekerjaan baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_kategori' => trim((string) $request->input('nama_kategori')),
            'deskripsi' => $request->filled('deskripsi') ? trim((string) $request->input('deskripsi')) : null,
        ]);

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_pekerjaan,nama_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status_kategori' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
            'status_kategori.in' => 'Status kategori harus aktif atau nonaktif.',
        ]);

        KategoriPekerjaan::create($validated);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori pekerjaan berhasil ditambahkan.');
    }

    /**
     * Memperbarui data kategori pekerjaan yang sudah ada.
     */
    public function update(Request $request, KategoriPekerjaan $kategori): RedirectResponse
    {
        $request->merge([
            'nama_kategori' => trim((string) $request->input('nama_kategori')),
            'deskripsi' => $request->filled('deskripsi') ? trim((string) $request->input('deskripsi')) : null,
        ]);

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori_pekerjaan', 'nama_kategori')->ignore($kategori->getKey(), 'id_kategori'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status_kategori' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
            'status_kategori.in' => 'Status kategori harus aktif atau nonaktif.',
        ]);

        $kategori->update($validated);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori pekerjaan berhasil diperbarui.');
    }

    /**
     * Menghapus kategori pekerjaan dari data master.
     */
    public function destroy(KategoriPekerjaan $kategori): RedirectResponse
    {
        $kategori->delete();

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori pekerjaan berhasil dihapus.');
    }
}
