@extends('admin.layouts.app')

@section('title', 'Detail Laporan')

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

    .report-update-form {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .report-update-field {
        flex: 1;
        min-width: 220px;
    }

    .report-update-field label {
        display: block;
        margin-bottom: 6px;
        color: #526257;
        font-size: 12px;
        font-weight: 600;
    }

    .report-update-field select {
        width: 100%;
        min-height: 40px;
        padding: 8px 10px;
        border: 1px solid #dce6de;
        border-radius: 6px;
        background: #fff;
        color: #405347;
        font-size: 13px;
    }

    .report-update-error {
        margin-top: 6px;
        color: #b24742;
        font-size: 12px;
    }

    .report-submit {
        min-height: 40px;
        padding: 9px 14px;
        border: 0;
        border-radius: 6px;
        background: #347650;
        color: #fff;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
    }

    .report-submit:hover {
        background: #285d43;
    }

    @media (max-width: 600px) {
        .report-info-grid {
            grid-template-columns: 1fr;
        }

        .report-info-row.full-width {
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
    <p>Periksa informasi laporan sebelum memperbarui statusnya.</p>
</div>

<a href="{{ route('admin.reports.index', request()->query()) }}" class="report-back">&larr; Kembali ke daftar laporan</a>

@if (session('success'))
    <div class="report-alert success" role="status">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="report-alert error" role="alert">{{ session('error') }}</div>
@endif

@if ($errors->any())
    <div class="report-alert error" role="alert">{{ $errors->first() }}</div>
@endif

<section class="report-detail-card" aria-labelledby="report-detail-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-detail-title">Informasi laporan</h2>
            <p>Dilaporkan pada {{ $report->tanggal_laporan?->format('d M Y, H:i') ?? '-' }}</p>
        </div>
        <span class="report-status status-{{ $report->status_laporan }}">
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
            <p>{{ $report->alasan }}</p>
        </div>
        <div class="report-info-row full-width">
            <label>Deskripsi kejadian</label>
            <p class="report-description">{{ $report->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}</p>
        </div>
    </div>
</section>

<section class="report-detail-card" aria-labelledby="report-people-title">
    <div class="report-detail-heading">
        <div>
            <h2 id="report-people-title">Pihak terkait</h2>
            <p>Identitas diambil dari relasi laporan pada server.</p>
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
            <p>{{ $report->akunDilaporkan?->status_akun ?? '-' }}</p>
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
                <p>{{ $report->lowongan->status_lowongan }}</p>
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
            <h2 id="report-update-title">Perbarui status laporan</h2>
            <p>Perubahan hanya memperbarui status dan tidak menghapus laporan.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.reports.status.update', $report) }}" class="report-update-form">
        @csrf
        @method('PATCH')

        <div class="report-update-field">
            <label for="status-laporan">Status baru</label>
            <select id="status-laporan" name="status_laporan" required>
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

        <button type="submit" class="report-submit">Simpan Status</button>
    </form>
</section>
@endsection
