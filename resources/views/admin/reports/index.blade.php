@extends('admin.layouts.app')

@section('title', 'Laporan Pengguna')

@push('styles')
<style>
    .report-summary-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .report-summary-card {
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 9px;
        padding: 14px 16px;
    }

    .report-summary-card p {
        font-size: 11px;
        font-weight: 700;
        color: #87958b;
        text-transform: uppercase;
        margin-bottom: 6px;
    }

    .report-summary-card h2 {
        font-size: 22px;
        color: #347650;
    }

    .report-summary-card.status-card-ditinjau h2 {
        color: #2f5f8f;
    }

    .report-summary-card.status-card-menunggu h2 {
        color: #9e6b14;
    }

    .report-summary-card.status-card-ditolak h2 {
        color: #b24742;
    }

    .report-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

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

    .report-toolbar h2 {
        color: #285d43;
        font-size: 16px;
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

    .report-filter label {
        font-size: 12px;
        font-weight: 600;
        color: #526257;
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

    .report-button.danger {
        background: #b24742;
        border-color: #b24742;
        color: #fff;
    }

    .report-button.danger:hover {
        background: #8f3733;
        border-color: #8f3733;
    }

    .report-button.danger-outline {
        background: #fff;
        border-color: #e8c3c1;
        color: #b24742;
        min-height: 32px;
        padding: 5px 10px;
        font-size: 11px;
    }

    .report-button.danger-outline:hover {
        background: #fff0ef;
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
        min-width: 960px;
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
        font-weight: 700;
        white-space: nowrap;
    }

    .report-status.status-menunggu {
        background: #fff7e6;
        color: #9e6b14;
    }

    .report-status.status-ditinjau {
        background: #ebf3fa;
        color: #2f5f8f;
    }

    .report-status.status-ditindaklanjuti {
        background: #edf7ef;
        color: #285d43;
    }

    .report-status.status-ditolak {
        background: #fff0ef;
        color: #b24742;
    }

    .report-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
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

    /* MODAL KONFIRMASI HAPUS */
    .report-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(24, 38, 30, 0.5);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 1000;
    }

    .report-modal-backdrop.is-open {
        display: flex;
    }

    .report-modal {
        width: 100%;
        max-width: 440px;
        background: #fff;
        border-radius: 10px;
        border: 1px solid #e8eee9;
        padding: 22px;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.16);
    }

    .report-modal h3 {
        font-size: 16px;
        color: #263b30;
        margin-bottom: 10px;
    }

    .report-modal p {
        font-size: 13px;
        color: #526257;
        line-height: 1.55;
        margin-bottom: 20px;
    }

    .report-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    @media (max-width: 900px) {
        .report-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .report-summary-grid {
            grid-template-columns: 1fr;
        }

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
@php
    $summaryCounts = $activeTab === 'akun' ? $akunCounts : $workerCounts;
@endphp

<div class="page-heading">
    <h1>Laporan Pengguna</h1>
    <p>Tinjau, catat tindak lanjut, berikan sanksi, dan hapus laporan pelanggaran pengguna.</p>
</div>

@if (session('success'))
    <div id="report-success-alert" class="report-alert success" role="status" data-testid="report-success-alert">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div id="report-error-alert" class="report-alert error" role="alert" data-testid="report-error-alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div id="report-validation-alert" class="report-alert error" role="alert" data-testid="report-validation-alert">
        {{ $errors->first() }}
    </div>
@endif

<div class="report-summary-grid" data-testid="report-summary-grid">
    <div class="report-summary-card">
        <p>Total Laporan</p>
        <h2>{{ $summaryCounts['total'] }}</h2>
    </div>
    <div class="report-summary-card status-card-menunggu">
        <p>Menunggu</p>
        <h2>{{ $summaryCounts['menunggu'] }}</h2>
    </div>
    <div class="report-summary-card status-card-ditinjau">
        <p>Diproses</p>
        <h2>{{ $summaryCounts['ditinjau'] }}</h2>
    </div>
    <div class="report-summary-card status-card-ditindaklanjuti">
        <p>Selesai</p>
        <h2>{{ $summaryCounts['ditindaklanjuti'] }}</h2>
    </div>
    <div class="report-summary-card status-card-ditolak">
        <p>Ditolak</p>
        <h2>{{ $summaryCounts['ditolak'] }}</h2>
    </div>
</div>

<div class="report-tabs" role="tablist" aria-label="Kategori Laporan">
    <a id="tab-laporan-akun"
       href="{{ route('admin.reports.index', ['tab' => 'akun']) }}"
       class="report-button {{ $activeTab === 'akun' ? '' : 'secondary' }}"
       data-testid="tab-laporan-akun">
        Laporan Akun ({{ $akunCounts['total'] }})
    </a>

    <a id="tab-laporan-pekerja"
       href="{{ route('admin.reports.index', ['tab' => 'pekerja']) }}"
       class="report-button {{ $activeTab === 'pekerja' ? '' : 'secondary' }}"
       data-testid="tab-laporan-pekerja">
        Laporan Pekerja ({{ $workerCounts['total'] }})
    </a>
</div>

@if ($activeTab === 'akun')
    <div class="report-card">
        <div class="report-toolbar">
            <div>
                <h2>Daftar Laporan Akun &amp; Lowongan</h2>
                <p>{{ $reports->total() }} laporan tersimpan</p>
            </div>

            <form method="GET" action="{{ route('admin.reports.index') }}" class="report-filter" id="akun-filter-form">
                <input type="hidden" name="tab" value="akun">
                <label for="report-status-filter">Status</label>
                <select id="report-status-filter" name="status" data-testid="report-status-filter">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $status => $label)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" id="btn-filter-akun" class="report-button">Filter</button>
                @if ($selectedStatus !== '')
                    <a href="{{ route('admin.reports.index', ['tab' => 'akun']) }}" class="report-button secondary">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="report-scroll">
            <table class="report-table" id="account-reports-table" data-testid="account-reports-table">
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
                        <tr data-testid="account-report-row-{{ $report->id_laporan }}">
                            <td>#{{ $report->id_laporan }}</td>
                            <td>
                                {{ $report->pelapor?->nama ?? 'Akun tidak tersedia' }}
                                <span class="report-subtext">{{ $report->pelapor?->email ?? '-' }}</span>
                            </td>
                            <td>
                                {{ $report->akunDilaporkan?->nama ?? 'Akun tidak tersedia' }}
                                <span class="report-subtext">
                                    {{ $report->akunDilaporkan?->email ?? '-' }}
                                    · Status: {{ $report->akunDilaporkan?->status_akun ?? '-' }}
                                </span>
                            </td>
                            <td>
                                {{ $report->lowongan?->judul ?? 'Lowongan tidak tersedia' }}
                                @if ($report->lowongan)
                                    <span class="report-subtext">Status: {{ $report->lowongan->status_lowongan }}</span>
                                @endif
                            </td>
                            <td>
                                {{ \Illuminate\Support\Str::limit($report->alasan, 65) }}
                                <span class="report-subtext">
                                    {{ $report->tindak_lanjut_count ?? 0 }} catatan tindak lanjut
                                    @if ($report->bukti)
                                        · Ada bukti
                                    @endif
                                </span>
                            </td>
                            <td>{{ $report->tanggal_laporan?->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <span class="report-status status-{{ $report->status_laporan }}"
                                      data-testid="account-report-status-{{ $report->id_laporan }}">
                                    {{ $statusLabels[$report->status_laporan] ?? $report->status_laporan }}
                                </span>
                            </td>
                            <td>
                                <div class="report-actions">
                                    <a class="report-action"
                                       href="{{ route('admin.reports.show', $report) }}"
                                       data-testid="view-account-report-{{ $report->id_laporan }}">
                                        Lihat detail
                                    </a>
                                    <button type="button"
                                            class="report-button danger-outline js-open-delete-modal"
                                            data-delete-url="{{ route('admin.reports.destroy', $report) }}"
                                            data-report-label="Laporan Akun #{{ $report->id_laporan }} ({{ $report->alasan }})"
                                            data-testid="delete-account-report-{{ $report->id_laporan }}">
                                        Hapus
                                    </button>
                                </div>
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
                    <a class="report-button secondary" href="{{ $reports->previousPageUrl() }}">Sebelumnya</a>
                @else
                    <span class="report-button secondary" aria-disabled="true">Sebelumnya</span>
                @endif

                @if ($reports->nextPageUrl())
                    <a class="report-button secondary" href="{{ $reports->nextPageUrl() }}">Berikutnya</a>
                @else
                    <span class="report-button secondary" aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="report-card">
        <div class="report-toolbar">
            <div>
                <h2>Daftar Laporan Pekerja</h2>
                <p>{{ $workerReports->total() }} laporan tersimpan</p>
            </div>

            <form method="GET" action="{{ route('admin.reports.index') }}" class="report-filter" id="pekerja-filter-form">
                <input type="hidden" name="tab" value="pekerja">
                <label for="worker-status-filter">Status</label>
                <select id="worker-status-filter" name="worker_status" data-testid="worker-status-filter">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $status => $label)
                        <option value="{{ $status }}" @selected($selectedWorkerStatus === $status)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" id="btn-filter-pekerja" class="report-button">Filter</button>
                @if ($selectedWorkerStatus !== '')
                    <a href="{{ route('admin.reports.index', ['tab' => 'pekerja']) }}" class="report-button secondary">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="report-scroll">
            <table class="report-table" id="worker-reports-table" data-testid="worker-reports-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelapor (Penyedia)</th>
                        <th>Pekerja Dilaporkan</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($workerReports as $report)
                        @php
                            $employer = $report->lamaran?->lowongan?->employer;
                            $worker = $report->lamaran?->pencari;
                        @endphp
                        <tr data-testid="worker-report-row-{{ $report->getKey() }}">
                            <td>
                                #{{ $report->getKey() }}
                                <span class="report-subtext">Lamaran #{{ $report->id_lamaran }}</span>
                            </td>
                            <td>
                                {{ $employer?->nama ?? 'Akun tidak tersedia' }}
                                <span class="report-subtext">{{ $employer?->email ?? '-' }}</span>
                            </td>
                            <td>
                                {{ $worker?->nama ?? 'Akun tidak tersedia' }}
                                <span class="report-subtext">
                                    {{ $worker?->email ?? '-' }}
                                    · Status: {{ $worker?->status_akun ?? '-' }}
                                </span>
                            </td>
                            <td>
                                {{ \Illuminate\Support\Str::limit($report->alasan, 65) }}
                                <span class="report-subtext">{{ $report->tindak_lanjut_count ?? 0 }} catatan tindak lanjut</span>
                            </td>
                            <td>
                                @if ($report->bukti)
                                    <a class="report-action"
                                       href="{{ asset('storage/' . $report->bukti) }}"
                                       target="_blank"
                                       rel="noopener">
                                        Lihat Bukti
                                    </a>
                                @else
                                    <span class="report-subtext">Tidak ada bukti</span>
                                @endif
                            </td>
                            <td>
                                <span class="report-status status-{{ $report->status }}"
                                      data-testid="worker-report-status-{{ $report->getKey() }}">
                                    {{ $statusLabels[$report->status] ?? $report->status }}
                                </span>
                            </td>
                            <td>
                                <div class="report-actions">
                                    <a class="report-action"
                                       href="{{ route('admin.reports.worker.show', $report) }}"
                                       data-testid="view-worker-report-{{ $report->getKey() }}">
                                        Lihat detail
                                    </a>
                                    <button type="button"
                                            class="report-button danger-outline js-open-delete-modal"
                                            data-delete-url="{{ route('admin.reports.worker.destroy', $report) }}"
                                            data-report-label="Laporan Pekerja #{{ $report->getKey() }} ({{ $report->alasan }})"
                                            data-testid="delete-worker-report-{{ $report->getKey() }}">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="report-empty">
                                Belum ada laporan pekerja untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="report-pagination">
            <span>
                Menampilkan {{ $workerReports->firstItem() ?? 0 }}–{{ $workerReports->lastItem() ?? 0 }}
                dari {{ $workerReports->total() }} laporan
                · Halaman {{ $workerReports->currentPage() }} dari {{ $workerReports->lastPage() }}
            </span>

            <div class="report-pagination-links">
                @if ($workerReports->previousPageUrl())
                    <a class="report-button secondary" href="{{ $workerReports->previousPageUrl() }}">Sebelumnya</a>
                @else
                    <span class="report-button secondary" aria-disabled="true">Sebelumnya</span>
                @endif

                @if ($workerReports->nextPageUrl())
                    <a class="report-button secondary" href="{{ $workerReports->nextPageUrl() }}">Berikutnya</a>
                @else
                    <span class="report-button secondary" aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </div>
    </div>
@endif

{{-- Modal konfirmasi hapus laporan --}}
<div id="delete-report-modal"
     class="report-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="delete-modal-title"
     data-testid="delete-report-modal">
    <div class="report-modal">
        <h3 id="delete-modal-title">Konfirmasi Hapus Laporan</h3>
        <p id="delete-modal-message">
            Apakah Anda yakin ingin menghapus laporan ini beserta seluruh riwayat tindak lanjutnya?
        </p>

        <form id="delete-report-form" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="report-modal-actions">
                <button type="button"
                        id="btn-cancel-delete"
                        class="report-button secondary"
                        data-testid="cancel-delete-report">
                    Batal
                </button>
                <button type="submit"
                        id="btn-confirm-delete"
                        class="report-button danger"
                        data-testid="confirm-delete-report">
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('delete-report-modal');
        const form = document.getElementById('delete-report-form');
        const message = document.getElementById('delete-modal-message');
        const cancelButton = document.getElementById('btn-cancel-delete');

        if (!modal || !form || !message || !cancelButton) {
            return;
        }

        document.querySelectorAll('.js-open-delete-modal').forEach((button) => {
            button.addEventListener('click', () => {
                const url = button.getAttribute('data-delete-url') || '';
                const label = button.getAttribute('data-report-label') || 'laporan ini';
                form.setAttribute('action', url);
                message.textContent = 'Apakah Anda yakin ingin menghapus ' + label + ' beserta seluruh riwayat tindak lanjutnya? Tindakan ini tidak dapat dibatalkan.';
                modal.classList.add('is-open');
            });
        });

        const closeModal = () => {
            modal.classList.remove('is-open');
            form.setAttribute('action', '');
        };

        cancelButton.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    })();
</script>
@endpush
