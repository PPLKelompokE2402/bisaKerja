@extends('admin.layouts.app')

@section('title', 'Laporan Pengguna')

@push('styles')
<style>
    .report-card {
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
        overflow: hidden;
    }

    .report-toolbar {
        padding: 18px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    .report-toolbar p {
        margin-top: 5px;
        color: #87958b;
        font-size: 12px;
    }

    .report-filter {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .report-filter select,
    .report-button {
        min-height: 38px;
        padding: 8px 12px;
        border: 1px solid #dce6de;
        border-radius: 6px;
        background: #fff;
        color: #405347;
        font-size: 12px;
        text-decoration: none;
    }

    .report-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #347650;
        border-color: #347650;
        color: #fff;
        cursor: pointer;
        font-weight: 600;
    }

    .report-button:hover {
        background: #285d43;
        color: #fff;
    }

    .report-button.secondary {
        background: #fff;
        border-color: #dce6de;
        color: #526257;
    }

    .report-button.secondary:hover {
        background: #f8fbf8;
        color: #285d43;
    }

    .report-alert {
        margin-bottom: 16px;
        padding: 12px 15px;
        border: 1px solid;
        border-radius: 7px;
        font-size: 13px;
    }

    .report-alert.success {
        background: #edf7ef;
        border-color: #cce6d1;
        color: #285d43;
    }

    .report-alert.error {
        background: #fff0ef;
        border-color: #f1cecb;
        color: #a83d39;
    }

    .report-scroll {
        overflow-x: auto;
    }

    .report-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
    }

    .report-table thead {
        background: #347650;
        color: #fff;
    }

    .report-table th,
    .report-table td {
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid #edf1ee;
        vertical-align: top;
        font-size: 12px;
    }

    .report-table th {
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .report-table td {
        color: #526257;
    }

    .report-table tbody tr:hover {
        background: #f8fbf8;
    }

    .report-subtext {
        display: block;
        margin-top: 4px;
        color: #87958b;
        font-size: 11px;
    }

    .report-status {
        display: inline-block;
        padding: 5px 8px;
        border-radius: 5px;
        background: #edf5ef;
        color: #347650;
        font-size: 10px;
        white-space: nowrap;
    }

    .report-status.status-ditolak {
        background: #fff0ef;
        color: #b24742;
    }

    .report-action {
        color: #35618b;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }

    .report-action:hover {
        text-decoration: underline;
    }

    .report-empty {
        padding: 32px 16px !important;
        color: #87958b !important;
        text-align: center !important;
    }

    .report-pagination {
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        color: #718477;
        font-size: 12px;
    }

    .report-pagination-links {
        display: flex;
        gap: 8px;
    }

    @media (max-width: 600px) {
        .report-toolbar,
        .report-pagination {
            align-items: stretch;
            flex-direction: column;
        }

        .report-filter select {
            flex: 1;
        }
    }
</style>
@endpush

@section('content')
<div class="page-heading">
    <h1>Laporan Pengguna</h1>
    <p>Tinjau laporan Pencari Kerja terhadap penyedia pekerjaan dan lowongannya.</p>
</div>

@if (session('success'))
    <div class="report-alert success" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="report-alert error" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="report-alert error" role="alert">
        {{ $errors->first() }}
    </div>
@endif

<div style="display: flex; gap: 10px; margin-bottom: 20px;">

    <a href="{{ route('admin.reports.index', ['tab' => 'akun']) }}"
       class="report-button {{ $activeTab === 'akun' ? '' : 'secondary' }}">
        Laporan Akun
    </a>

    <a href="{{ route('admin.reports.index', ['tab' => 'pekerja']) }}"
       class="report-button {{ $activeTab === 'pekerja' ? '' : 'secondary' }}">
        Laporan Pekerja
    </a>

</div>

@if ($activeTab === 'akun')

    {{-- LAPORAN AKUN --}}

    <div class="report-card">

        <div class="report-toolbar">
            <div>
                <h2>Daftar Laporan</h2>
                <p>{{ $reports->total() }} laporan tersimpan</p>
            </div>

            <form method="GET"
                  action="{{ route('admin.reports.index') }}"
                  class="report-filter">

                <label for="report-status-filter">Status</label>

                <select id="report-status-filter" name="status">
                    <option value="">Semua status</option>

                    @foreach ($statusLabels as $status => $label)
                        <option value="{{ $status }}"
                            @selected($selectedStatus === $status)>
                            {{ $label }}
                        </option>
                    @endforeach

                </select>

                <button type="submit" class="report-button">
                    Filter
                </button>

                @if ($selectedStatus !== '')
                    <a href="{{ route('admin.reports.index') }}"
                       class="report-button secondary">
                        Reset
                    </a>
                @endif

            </form>
        </div>

        <div class="report-scroll">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelapor</th>
                        <th>Penyedia Dilaporkan</th>
                        <th>Lowongan</th>
                        <th>Alasan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($reports as $report)

                        <tr>

                            <td>#{{ $report->id_laporan }}</td>

                            <td>
                                {{ $report->pelapor?->nama ?? 'Akun tidak tersedia' }}

                                <span class="report-subtext">
                                    {{ $report->pelapor?->email ?? '-' }}
                                </span>
                            </td>

                            <td>
                                {{ $report->akunDilaporkan?->nama ?? 'Akun tidak tersedia' }}

                                <span class="report-subtext">
                                    {{ $report->akunDilaporkan?->email ?? '-' }}
                                </span>
                            </td>

                            <td>
                                {{ $report->lowongan?->judul ?? 'Lowongan tidak tersedia' }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Str::limit($report->alasan, 65) }}
                            </td>

                            <td>
                                {{ $report->tanggal_laporan?->format('d M Y H:i') ?? '-' }}
                            </td>

                            <td>
                                <span class="report-status status-{{ $report->status_laporan }}">
                                    {{ $statusLabels[$report->status_laporan] ?? $report->status_laporan }}
                                </span>
                            </td>

                            <td>
                                <a class="report-action"
                                   href="{{ route('admin.reports.show', $report) }}">
                                    Lihat detail
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="report-empty">
                                Belum ada laporan untuk filter ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="report-pagination">

            <span>
                Menampilkan {{ $reports->firstItem() ?? 0 }}–{{ $reports->lastItem() ?? 0 }}
                dari {{ $reports->total() }} laporan
                · Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}
            </span>

            <div class="report-pagination-links">

                @if ($reports->previousPageUrl())
                    <a class="report-button secondary"
                       href="{{ $reports->previousPageUrl() }}">
                        Sebelumnya
                    </a>
                @else
                    <span class="report-button secondary" aria-disabled="true">
                        Sebelumnya
                    </span>
                @endif

                @if ($reports->nextPageUrl())
                    <a class="report-button secondary"
                       href="{{ $reports->nextPageUrl() }}">
                        Berikutnya
                    </a>
                @else
                    <span class="report-button secondary" aria-disabled="true">
                        Berikutnya
                    </span>
                @endif

            </div>

        </div>

    </div>

@else

    {{-- LAPORAN PEKERJA --}}

    <div class="report-card">

        <div class="report-toolbar">
            <div>
                <h2>Daftar Laporan Pekerja</h2>
                <p>{{ $workerReports->total() }} laporan tersimpan</p>
            </div>
        </div>

        <div class="report-scroll">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ID Lamaran</th>
                        <th>Alasan</th>
                        <th>Deskripsi</th>
                        <th>Bukti Pendukung</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($workerReports as $report)

                        <tr>

                            <td>#{{ $report->getKey() }}</td>

                            <td>{{ $report->id_lamaran }}</td>

                            <td>{{ $report->alasan }}</td>

                            <td>{{ $report->deskripsi }}</td>

                            {{-- BUKTI PENDUKUNG --}}

                            <td>

                                @if ($report->bukti)

                                    <a class="report-action"
                                       href="{{ asset('storage/' . $report->bukti) }}"
                                       target="_blank"
                                       rel="noopener">
                                        Lihat Bukti
                                    </a>

                                @else

                                    <span class="report-subtext">
                                        Tidak ada bukti
                                    </span>

                                @endif

                            </td>

                            {{-- STATUS LAPORAN --}}

                            <td>
                                <span class="report-status">
                                    {{ $report->status }}
                                </span>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="report-empty">
                                Belum ada laporan pekerja.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="report-pagination">

            <span>
                Total {{ $workerReports->total() }} laporan
            </span>

            <div class="report-pagination-links">

                @if ($workerReports->previousPageUrl())
                    <a class="report-button secondary"
                       href="{{ $workerReports->previousPageUrl() }}">
                        Sebelumnya
                    </a>
                @endif

                @if ($workerReports->nextPageUrl())
                    <a class="report-button secondary"
                       href="{{ $workerReports->nextPageUrl() }}">
                        Berikutnya
                    </a>
                @endif

            </div>

        </div>

    </div>

@endif

@endsection
