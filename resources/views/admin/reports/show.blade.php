@extends('admin.layouts.app')

@section('title', 'Detail Laporan Akun')

@push('styles')
<style>
    .report-back {
        display: inline-block;
        margin-bottom: 18px;
        color: #347650;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .report-back:hover {
        text-decoration: underline;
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

    .report-detail-card {
        margin-bottom: 18px;
        padding: 20px;
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
    }

    .report-detail-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
        padding-bottom: 14px;
        border-bottom: 1px solid #edf1ee;
    }

    .report-detail-heading h2 {
        color: #285d43;
        font-size: 16px;
    }

    .report-detail-heading p {
        margin-top: 5px;
        color: #87958b;
        font-size: 12px;
    }

    .report-status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 5px;
        background: #edf5ef;
        color: #347650;
        font-size: 11px;
        font-weight: 700;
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

    .report-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 22px;
    }

    .report-info-row label {
        display: block;
        margin-bottom: 5px;
        color: #87958b;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .report-info-row p {
        color: #405347;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .report-info-row.full-width {
        grid-column: 1 / -1;
    }

    .report-description {
        white-space: pre-wrap;
        line-height: 1.6;
    }

    .report-proof-box {
        margin-top: 6px;
        padding: 12px;
        background: #f8fbf8;
        border: 1px solid #e2ebe4;
        border-radius: 8px;
    }

    .report-proof-image {
        display: block;
        max-width: 320px;
        max-height: 220px;
        border-radius: 6px;
        border: 1px solid #dce6de;
        margin-bottom: 8px;
        object-fit: contain;
        background: #fff;
    }

    .report-action-link {
        color: #35618b;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }

    .report-action-link:hover {
        text-decoration: underline;
    }

    .report-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }

    .report-form-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .report-form-field.full-width {
        grid-column: 1 / -1;
    }

    .report-form-field label {
        color: #526257;
        font-size: 12px;
        font-weight: 600;
    }

    .report-form-field select,
    .report-form-field textarea {
        width: 100%;
        padding: 9px 11px;
        border: 1px solid #dce6de;
        border-radius: 6px;
        background: #fff;
        color: #405347;
        font-size: 13px;
        font-family: inherit;
    }

    .report-form-field textarea {
        min-height: 96px;
        resize: vertical;
    }

    .report-update-error {
        color: #b24742;
        font-size: 12px;
    }

    .report-submit {
        min-height: 40px;
        padding: 9px 16px;
        border: 0;
        border-radius: 6px;
        background: #347650;
        color: #fff;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .report-submit:hover {
        background: #285d43;
    }

    .report-submit.secondary {
        background: #fff;
        border: 1px solid #dce6de;
        color: #526257;
    }

    .report-submit.secondary:hover {
        background: #f8fbf8;
    }

    .report-submit.danger {
        background: #b24742;
    }

    .report-submit.danger:hover {
        background: #8f3733;
    }

    .followup-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .followup-item {
        padding: 13px 15px;
        border: 1px solid #e4ece6;
        border-left: 3px solid #347650;
        border-radius: 7px;
        background: #fafcfa;
    }

    .followup-meta {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 11px;
        color: #718477;
        margin-bottom: 6px;
    }

    .followup-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 4px;
        background: #e7f2e9;
        color: #285d43;
        font-size: 10px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .followup-note {
        color: #385143;
        font-size: 13px;
        white-space: pre-wrap;
        line-height: 1.5;
    }

    .report-danger-zone {
        border-color: #f1cecb;
        background: #fffafa;
    }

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

    @media (max-width: 600px) {
        .report-info-grid,
        .report-form-grid {
            grid-template-columns: 1fr;
        }

        .report-info-row.full-width,
        .report-form-field.full-width {
            grid-column: auto;
        }

        .report-submit {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="page-heading">
    <h1>Detail Laporan #{{ $report->id_laporan }}</h1>
    <p>Periksa informasi laporan, catat hasil pemeriksaan, berikan sanksi, atau hapus laporan tidak valid.</p>
</div>

<a href="{{ route('admin.reports.index', ['tab' => 'akun']) }}" class="report-back">&larr; Kembali ke daftar laporan</a>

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

<section class="report-detail-card" aria-labelledby="report-detail-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-detail-title">Informasi laporan</h2>
            <p>Dilaporkan pada {{ $report->tanggal_laporan?->format('d M Y, H:i') ?? '-' }}</p>
        </div>
        <span class="report-status status-{{ $report->status_laporan }}" data-testid="detail-report-status">
            {{ $statusLabels[$report->status_laporan] ?? $report->status_laporan }}
        </span>
    </div>

    <div class="report-info-grid">
        <div class="report-info-row">
            <label>ID laporan</label>
            <p>#{{ $report->id_laporan }}</p>
        </div>
        <div class="report-info-row">
            <label>Tanggal laporan</label>
            <p>{{ $report->tanggal_laporan?->format('d M Y, H:i') ?? '-' }}</p>
        </div>
        <div class="report-info-row full-width">
            <label>Alasan</label>
            <p data-testid="detail-report-reason">{{ $report->alasan }}</p>
        </div>
        <div class="report-info-row full-width">
            <label>Deskripsi kejadian</label>
            <p class="report-description">{{ $report->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}</p>
        </div>
        <div class="report-info-row full-width">
            <label>Bukti pendukung</label>
            @if ($report->bukti)
                @php
                    $proofUrl = asset('storage/' . $report->bukti);
                    $proofExt = strtolower(pathinfo($report->bukti, PATHINFO_EXTENSION));
                @endphp
                <div class="report-proof-box" data-testid="report-proof-box">
                    @if (in_array($proofExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))
                        <img src="{{ $proofUrl }}" alt="Bukti laporan #{{ $report->id_laporan }}" class="report-proof-image">
                    @endif
                    <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="report-action-link" data-testid="report-proof-link">
                        Buka file bukti di tab baru
                    </a>
                </div>
            @else
                <p>Tidak ada bukti lampiran.</p>
            @endif
        </div>
    </div>
</section>

<section class="report-detail-card" aria-labelledby="report-people-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-people-title">Pihak terkait</h2>
            <p>Identitas pelapor dan penyedia pekerjaan yang dilaporkan.</p>
        </div>
    </div>

    <div class="report-info-grid">
        <div class="report-info-row">
            <label>Pelapor</label>
            <p>{{ $report->pelapor?->nama ?? 'Akun tidak tersedia' }}</p>
        </div>
        <div class="report-info-row">
            <label>Email pelapor</label>
            <p>{{ $report->pelapor?->email ?? '-' }}</p>
        </div>
        <div class="report-info-row">
            <label>ID pelapor</label>
            <p>{{ $report->id_pelapor }}</p>
        </div>
        <div class="report-info-row">
            <label>Role pelapor</label>
            <p>{{ $report->pelapor?->role ?? '-' }}</p>
        </div>
        <div class="report-info-row">
            <label>Penyedia yang dilaporkan</label>
            <p>{{ $report->akunDilaporkan?->nama ?? 'Akun tidak tersedia' }}</p>
        </div>
        <div class="report-info-row">
            <label>Email penyedia</label>
            <p>{{ $report->akunDilaporkan?->email ?? '-' }}</p>
        </div>
        <div class="report-info-row">
            <label>ID akun dilaporkan</label>
            <p>{{ $report->id_akun_dilaporkan }}</p>
        </div>
        <div class="report-info-row">
            <label>Status akun penyedia</label>
            <p data-testid="provider-account-status">{{ $report->akunDilaporkan?->status_akun ?? '-' }}</p>
        </div>
    </div>
</section>

<section class="report-detail-card" aria-labelledby="report-vacancy-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-vacancy-title">Lowongan terkait</h2>
            <p>Detail lowongan yang menjadi konteks laporan.</p>
        </div>
    </div>

    @if ($report->lowongan)
        <div class="report-info-grid">
            <div class="report-info-row">
                <label>ID lowongan</label>
                <p>#{{ $report->lowongan->id_lowongan }}</p>
            </div>
            <div class="report-info-row">
                <label>Status lowongan</label>
                <p data-testid="vacancy-status">{{ $report->lowongan->status_lowongan }}</p>
            </div>
            <div class="report-info-row">
                <label>Judul</label>
                <p>{{ $report->lowongan->judul }}</p>
            </div>
            <div class="report-info-row">
                <label>Lokasi</label>
                <p>{{ $report->lowongan->lokasi }}</p>
            </div>
            <div class="report-info-row full-width">
                <label>Deskripsi lowongan</label>
                <p class="report-description">{{ $report->lowongan->deskripsi }}</p>
            </div>
        </div>
    @else
        <p>Detail lowongan tidak tersedia. Laporan ini mungkin dibuat sebelum lowongan ditautkan.</p>
    @endif
</section>

<section class="report-detail-card" aria-labelledby="report-update-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-update-title">Perbarui status laporan &amp; tindakan sanksi</h2>
            <p>Jika memilih sanksi pada status non-ditolak, sistem langsung memperbarui status lowongan atau akun terlapor.</p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('admin.reports.status.update', $report) }}"
          id="report-status-form"
          data-testid="report-status-form">
        @csrf
        @method('PATCH')

        <div class="report-form-grid">
            <div class="report-form-field">
                <label for="status-laporan">Status baru</label>
                <select id="status-laporan" name="status_laporan" data-testid="status-laporan-select" required>
                    @foreach ($updateStatusLabels as $status => $label)
                        <option value="{{ $status }}" @selected(old('status_laporan', $report->status_laporan) === $status)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('status_laporan')
                    <p class="report-update-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="report-form-field">
                <label for="tindakan-sanksi">Tindakan sanksi</label>
                <select id="tindakan-sanksi" name="tindakan_sanksi" data-testid="tindakan-sanksi-select">
                    @foreach ($sanctionLabels as $key => $label)
                        <option value="{{ $key }}" @selected(old('tindakan_sanksi', 'tidak_ada') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('tindakan_sanksi')
                    <p class="report-update-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button type="submit" id="btn-save-status" class="report-submit" data-testid="btn-save-status">
            Simpan Status
        </button>
    </form>
</section>

<section class="report-detail-card" aria-labelledby="report-note-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-note-title">Tambah Catatan Tindak Lanjut</h2>
            <p>Catat hasil pemeriksaan atau keputusan sanksi sebagai riwayat audit laporan.</p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('admin.reports.notes.store', $report) }}"
          id="report-note-form"
          data-testid="report-note-form"
          novalidate>
        @csrf

        <div class="report-form-grid">
            <div class="report-form-field full-width">
                <label for="catatan-tindak-lanjut">Catatan hasil pemeriksaan</label>
                <textarea id="catatan-tindak-lanjut"
                          name="catatan"
                          placeholder="Tuliskan temuan pemeriksaan, hasil klarifikasi, atau alasan keputusan..."
                          data-testid="catatan-input">{{ old('catatan') }}</textarea>
                @error('catatan')
                    <p id="catatan-error" class="report-update-error" role="alert" data-testid="catatan-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="report-form-field">
                <label for="keputusan-tindakan">Keputusan tindakan (opsional)</label>
                <select id="keputusan-tindakan" name="keputusan_tindakan" data-testid="keputusan-tindakan-select">
                    <option value="">-- Pilih keputusan (opsional) --</option>
                    @foreach ($sanctionLabels as $key => $label)
                        <option value="{{ $key }}" @selected(old('keputusan_tindakan') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('keputusan_tindakan')
                    <p class="report-update-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button type="submit" id="btn-save-note" class="report-submit" data-testid="btn-save-note">
            Simpan Catatan
        </button>
    </form>
</section>

<section class="report-detail-card" aria-labelledby="followup-history-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="followup-history-title">Riwayat Tindak Lanjut ({{ $report->tindakLanjut->count() }})</h2>
            <p>Seluruh catatan pemeriksaan dan keputusan sanksi yang tersimpan.</p>
        </div>
    </div>

    <div class="followup-list" id="followup-history" data-testid="followup-history">
        @forelse ($report->tindakLanjut as $entry)
            <article class="followup-item" data-testid="followup-item-{{ $entry->id }}">
                <div class="followup-meta">
                    <strong>{{ $entry->admin?->nama ?? 'Admin' }}</strong>
                    <span>{{ $entry->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                </div>
                @if ($entry->keputusan_tindakan)
                    <span class="followup-badge">
                        {{ $sanctionLabels[$entry->keputusan_tindakan] ?? $entry->keputusan_tindakan }}
                    </span>
                @endif
                <p class="followup-note">{{ $entry->catatan }}</p>
            </article>
        @empty
            <p style="color: #87958b; font-size: 13px;">Belum ada catatan tindak lanjut untuk laporan ini.</p>
        @endforelse
    </div>
</section>

<section class="report-detail-card report-danger-zone" aria-labelledby="report-delete-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-delete-title" style="color: #a83d39;">Hapus Laporan</h2>
            <p>Gunakan hanya untuk laporan spam atau tidak valid. Seluruh riwayat tindak lanjut ikut terhapus.</p>
        </div>
        <button type="button"
                id="btn-open-delete-modal"
                class="report-submit danger"
                data-testid="open-delete-modal">
            Hapus Laporan
        </button>
    </div>
</section>

<div id="delete-report-modal"
     class="report-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="delete-modal-title"
     data-testid="delete-report-modal">
    <div class="report-modal">
        <h3 id="delete-modal-title">Konfirmasi Hapus Laporan</h3>
        <p>
            Apakah Anda yakin ingin menghapus Laporan Akun #{{ $report->id_laporan }} beserta seluruh riwayat tindak lanjutnya?
            Tindakan ini tidak dapat dibatalkan.
        </p>

        <form method="POST" action="{{ route('admin.reports.destroy', $report) }}">
            @csrf
            @method('DELETE')
            <div class="report-modal-actions">
                <button type="button"
                        id="btn-cancel-delete"
                        class="report-submit secondary"
                        data-testid="cancel-delete-report">
                    Batal
                </button>
                <button type="submit"
                        id="btn-confirm-delete"
                        class="report-submit danger"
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
        const openBtn = document.getElementById('btn-open-delete-modal');
        const cancelBtn = document.getElementById('btn-cancel-delete');

        if (!modal || !openBtn || !cancelBtn) {
            return;
        }

        const closeModal = () => modal.classList.remove('is-open');

        openBtn.addEventListener('click', () => modal.classList.add('is-open'));
        cancelBtn.addEventListener('click', closeModal);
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
