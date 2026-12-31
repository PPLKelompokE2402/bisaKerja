@extends('admin.layouts.app')

@section('title', 'Dashboard Admin')

@push('styles')
<style>
    .dashboard-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: #ffffff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
        padding: 18px 20px;
    }

    .stat-label {
        font-size: 11px;
        color: #7c8b81;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 8px;
        font-weight: bold;
    }

    .stat-value {
        font-size: 26px;
        font-weight: bold;
        color: #347650;
        margin-bottom: 6px;
    }

    .stat-sub {
        font-size: 12px;
        color: #67776c;
    }

    .panel-card {
        background: #ffffff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 24px;
    }

    .panel-header {
        padding: 18px 22px;
        border-bottom: 1px solid #edf1ee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .panel-header h2 {
        font-size: 16px;
        color: #263b30;
        margin-bottom: 4px;
    }

    .panel-header p {
        font-size: 12px;
        color: #7c8b81;
    }

    .btn-primary-link {
        display: inline-block;
        padding: 9px 14px;
        background: #347650;
        color: #ffffff;
        text-decoration: none;
        border-radius: 7px;
        font-size: 12px;
        font-weight: bold;
        transition: 0.2s;
    }

    .btn-primary-link:hover {
        background: #285d43;
    }

    .table-scroll {
        overflow-x: auto;
    }

    .stats-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 650px;
    }

    .stats-table th {
        background: #f8fbf9;
        text-align: left;
        padding: 12px 20px;
        font-size: 11px;
        color: #6b7d72;
        text-transform: uppercase;
        border-bottom: 1px solid #edf1ee;
    }

    .stats-table td {
        padding: 14px 20px;
        font-size: 13px;
        color: #263b30;
        border-bottom: 1px solid #f2f6f3;
        vertical-align: middle;
    }

    .stats-table tr:last-child td {
        border-bottom: none;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: bold;
    }

    .badge-active {
        background: #e7f5ec;
        color: #266942;
    }

    .badge-inactive {
        background: #f3f4f6;
        color: #5b6470;
    }

    .progress-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .progress-track {
        flex: 1;
        max-width: 220px;
        height: 8px;
        background: #edf3ef;
        border-radius: 999px;
        overflow: hidden;
    }

    .progress-bar {
        height: 100%;
        background: #347650;
        border-radius: 999px;
    }

    .count-strong {
        font-weight: bold;
        color: #347650;
        min-width: 28px;
    }

    .two-col-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .breakdown-list {
        padding: 16px 22px;
    }

    .breakdown-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f2f6f3;
        font-size: 13px;
    }

    .breakdown-item:last-child {
        border-bottom: none;
    }

    .breakdown-value {
        font-weight: bold;
        color: #263b30;
    }

    .empty-state {
        padding: 36px 20px;
        text-align: center;
        color: #7c8b81;
        font-size: 13px;
    }

    @media (max-width: 1024px) {
        .dashboard-stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .two-col-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .dashboard-stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="page-heading">
    <h1>Dashboard Admin &amp; Statistik Aplikasi</h1>
    <p>Ringkasan jumlah pengguna, aktivitas pekerjaan, dan statistik lowongan aktif per kategori di bisaKerja.</p>
</div>

<!-- Ringkasan Kartu Utama -->
<section class="dashboard-stats-grid" aria-label="Ringkasan statistik platform">
    <div class="stat-card" data-testid="stat-total-users">
        <p class="stat-label">Total Pengguna</p>
        <div class="stat-value">{{ $userStats['total'] }}</div>
        <div class="stat-sub">{{ $userStats['pencari_kerja'] }} Pencari Kerja &middot; {{ $userStats['penyedia_pekerjaan'] }} Penyedia</div>
    </div>

    <div class="stat-card" data-testid="stat-active-vacancies">
        <p class="stat-label">Lowongan Aktif</p>
        <div class="stat-value">{{ $vacancyStats['aktif'] }}</div>
        <div class="stat-sub">Dari {{ $vacancyStats['total'] }} total lowongan ({{ $vacancyStats['ditutup'] }} ditutup)</div>
    </div>

    <div class="stat-card" data-testid="stat-total-applications">
        <p class="stat-label">Aktivitas Lamaran</p>
        <div class="stat-value">{{ $activityStats['total_lamaran'] }}</div>
        <div class="stat-sub">{{ $activityStats['pekerjaan_berlangsung'] }} Berlangsung &middot; {{ $activityStats['pekerjaan_selesai'] }} Selesai</div>
    </div>

    <div class="stat-card" data-testid="stat-total-categories">
        <p class="stat-label">Kategori Pekerjaan</p>
        <div class="stat-value">{{ $categorySummary['total_kategori'] }}</div>
        <div class="stat-sub">{{ $categorySummary['kategori_aktif'] }} Aktif &middot; {{ $categorySummary['kategori_nonaktif'] }} Nonaktif</div>
    </div>
</section>

<!-- Ringkasan Statistik Jumlah Lowongan Aktif per Kategori -->
<section class="panel-card" aria-labelledby="category-stats-heading" data-testid="category-statistics-panel">
    <div class="panel-header">
        <div>
            <h2 id="category-stats-heading">Statistik Lowongan Aktif per Kategori</h2>
            <p>Terintegrasi langsung dengan data master kategori pekerjaan dan status lowongan aktif.</p>
        </div>
        <a href="{{ route('admin.kategori.index') }}" class="btn-primary-link">
            Kelola Kategori &rarr;
        </a>
    </div>

    @if ($categoryStats->isEmpty())
        <div class="empty-state">
            Belum ada data kategori pekerjaan. Silakan tambahkan kategori di menu <a href="{{ route('admin.kategori.index') }}">Kategori Pekerjaan</a>.
        </div>
    @else
        <div class="table-scroll">
            <table class="stats-table" id="dashboard-category-stats-table">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Status Kategori</th>
                        <th>Lowongan Aktif</th>
                        <th>Total Lowongan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categoryStats as $category)
                        @php
                            $percent = (int) round(($category->lowongan_aktif_count / $categorySummary['max_active_in_category']) * 100);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $category->nama_kategori }}</strong>
                                @if ($category->deskripsi)
                                    <div style="font-size: 11px; color: #7c8b81; margin-top: 2px;">{{ $category->deskripsi }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $category->status_kategori === 'aktif' ? 'badge-active' : 'badge-inactive' }}">
                                    {{ $category->status_kategori === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="progress-wrap">
                                    <span class="count-strong">{{ $category->lowongan_aktif_count }}</span>
                                    <div class="progress-track">
                                        <div class="progress-bar" style="width: {{ $percent }}%;"></div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $category->total_lowongan_count }}</td>
                        </tr>
                    @endforeach

                    @if ($vacancyStats['tanpa_kategori_aktif'] > 0)
                        <tr>
                            <td><strong>Tanpa Kategori</strong></td>
                            <td><span class="badge badge-inactive">Lainnya</span></td>
                            <td>
                                <span class="count-strong">{{ $vacancyStats['tanpa_kategori_aktif'] }}</span>
                            </td>
                            <td>{{ $vacancyStats['tanpa_kategori_aktif'] }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif
</section>

<!-- Detail Pengguna & Aktivitas Pekerjaan -->
<section class="two-col-grid" aria-label="Detail statistik pengguna dan pekerjaan">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2>Status Verifikasi Pengguna</h2>
                <p>Distribusi status akun pencari &amp; penyedia kerja.</p>
            </div>
            <a href="{{ route('admin.verifikasi') }}" style="font-size: 12px; color: #347650; font-weight: bold; text-decoration: none;">
                Lihat Antrean &rarr;
            </a>
        </div>
        <div class="breakdown-list">
            <div class="breakdown-item">
                <span>Akun Aktif / Terverifikasi</span>
                <span class="breakdown-value">{{ $userStats['aktif'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Menunggu Verifikasi</span>
                <span class="breakdown-value">{{ $userStats['menunggu_verifikasi'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Akun Ditangguhkan</span>
                <span class="breakdown-value">{{ $userStats['ditangguhkan'] }}</span>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2>Aktivitas Lamaran &amp; Pekerjaan</h2>
                <p>Status proses lamaran hingga penyelesaian kerja.</p>
            </div>
        </div>
        <div class="breakdown-list">
            <div class="breakdown-item">
                <span>Lamaran Menunggu Tinjauan</span>
                <span class="breakdown-value">{{ $activityStats['menunggu'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Lamaran Diterima</span>
                <span class="breakdown-value">{{ $activityStats['diterima'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Lamaran Ditolak</span>
                <span class="breakdown-value">{{ $activityStats['ditolak'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Pekerjaan Sedang Berlangsung</span>
                <span class="breakdown-value">{{ $activityStats['pekerjaan_berlangsung'] }}</span>
            </div>
            <div class="breakdown-item">
                <span>Pekerjaan Selesai</span>
                <span class="breakdown-value">{{ $activityStats['pekerjaan_selesai'] }}</span>
            </div>
        </div>
    </div>
</section>

@endsection
