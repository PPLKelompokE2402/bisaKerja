<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobVacancy;
use App\Models\KategoriPekerjaan;
use App\Models\Lamaran;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Admin beserta ringkasan statistik aplikasi dan lowongan aktif per kategori.
     */
    public function index(): View
    {
        $userBase = User::query()->whereIn('role', ['pencari_kerja', 'penyedia_pekerjaan']);

        $userStats = [
            'total' => (clone $userBase)->count(),
            'pencari_kerja' => (clone $userBase)->where('role', 'pencari_kerja')->count(),
            'penyedia_pekerjaan' => (clone $userBase)->where('role', 'penyedia_pekerjaan')->count(),
            'aktif' => (clone $userBase)->where('status_akun', 'aktif')->count(),
            'menunggu_verifikasi' => (clone $userBase)->where('status_akun', 'menunggu_verifikasi')->count(),
            'ditangguhkan' => (clone $userBase)->where('status_akun', 'ditangguhkan')->count(),
        ];

        $vacancyStats = [
            'total' => JobVacancy::count(),
            'aktif' => JobVacancy::where('status_lowongan', 'aktif')->count(),
            'ditutup' => JobVacancy::where('status_lowongan', 'ditutup')->count(),
            'selesai' => JobVacancy::where('status_lowongan', 'selesai')->count(),
            'tanpa_kategori_aktif' => JobVacancy::where('status_lowongan', 'aktif')->whereNull('id_kategori')->count(),
        ];

        $activityStats = [
            'total_lamaran' => Lamaran::count(),
            'menunggu' => Lamaran::where('status_lamaran', 'menunggu')->count(),
            'diterima' => Lamaran::where('status_lamaran', 'diterima')->count(),
            'ditolak' => Lamaran::where('status_lamaran', 'ditolak')->count(),
            'pekerjaan_berlangsung' => Lamaran::where('status_pekerjaan', 'berlangsung')->count(),
            'pekerjaan_selesai' => Lamaran::where('status_pekerjaan', 'selesai')->count(),
        ];

        $categoryStats = KategoriPekerjaan::query()
            ->withCount([
                'lowongan as lowongan_aktif_count' => function ($q): void {
                    $q->where('status_lowongan', 'aktif');
                },
                'lowongan as total_lowongan_count',
            ])
            ->orderByDesc('lowongan_aktif_count')
            ->orderBy('nama_kategori')
            ->get();

        $categorySummary = [
            'total_kategori' => $categoryStats->count(),
            'kategori_aktif' => $categoryStats->where('status_kategori', 'aktif')->count(),
            'kategori_nonaktif' => $categoryStats->where('status_kategori', 'nonaktif')->count(),
            'max_active_in_category' => max(1, (int) $categoryStats->max('lowongan_aktif_count')),
        ];

        return view('admin.dashboard', compact(
            'userStats',
            'vacancyStats',
            'activityStats',
            'categoryStats',
            'categorySummary',
        ));
    }
}
