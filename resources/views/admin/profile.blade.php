{{-- DRAFT: Implementasi awal SCRUM-87 (US-18: Pengelolaan Profil Akun Admin). --}}
{{-- Masih perlu disesuaikan setelah Acceptance Criteria Jira dikonfirmasi. --}}

@extends('admin.layouts.app')

@section('title', 'Profil Admin')

@push('styles')
<style>
    .profile-alert {
        padding: 13px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 13px;
        line-height: 1.5;
    }

    .profile-alert-success {
        background: #e5f5e9;
        border: 1px solid #b9dfc3;
        color: #287a42;
    }

    .profile-alert-error {
        background: #fde9e8;
        border: 1px solid #f4c2c0;
        color: #b4332f;
    }

    .profile-alert-error ul {
        margin: 8px 0 0 18px;
        font-size: 12px;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 20px;
        align-items: start;
    }

    .profile-card {
        background: #ffffff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
        padding: 22px;
    }

    .profile-summary {
        text-align: center;
    }

    .profile-avatar-wrapper {
        width: 104px;
        height: 104px;
        margin: 0 auto 14px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid #dce8df;
        background: #edf5ef;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .profile-avatar-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-avatar-fallback {
        font-size: 32px;
        font-weight: bold;
        color: #347650;
    }

    .profile-summary h2 {
        font-size: 17px;
        color: #263b30;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .profile-summary .profile-email {
        font-size: 12px;
        color: #718477;
        margin-bottom: 12px;
        overflow-wrap: anywhere;
    }

    .profile-badge-row {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
        margin-bottom: 18px;
    }

    .profile-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: bold;
        background: #e7f2e9;
        color: #347650;
    }

    .profile-meta-list {
        border-top: 1px solid #edf1ee;
        padding-top: 14px;
        text-align: left;
    }

    .profile-meta-item {
        margin-bottom: 11px;
        font-size: 12px;
    }

    .profile-meta-item:last-child {
        margin-bottom: 0;
    }

    .profile-meta-item span {
        display: block;
        color: #87958b;
        font-size: 11px;
        margin-bottom: 2px;
    }

    .profile-meta-item strong {
        color: #263b30;
    }

    .profile-card-header {
        border-bottom: 1px solid #edf1ee;
        padding-bottom: 14px;
        margin-bottom: 18px;
    }

    .profile-card-header h3 {
        font-size: 15px;
        color: #285d43;
        margin-bottom: 4px;
    }

    .profile-card-header p {
        font-size: 12px;
        color: #87958b;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        display: block;
        font-size: 12px;
        font-weight: bold;
        color: #263b30;
        margin-bottom: 6px;
    }

    .required-mark {
        color: #c43d39;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #dce8df;
        border-radius: 7px;
        font-size: 13px;
        font-family: Arial, sans-serif;
        color: #263b30;
        background: #ffffff;
        outline: none;
        transition: border-color .2s;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #347650;
    }

    .form-group input[type="file"] {
        padding: 8px;
        background: #f8fbf9;
    }

    .form-group input.is-invalid,
    .form-group select.is-invalid,
    .form-group textarea.is-invalid {
        border-color: #d9534f;
    }

    .field-hint {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        color: #87958b;
    }

    .field-error {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        color: #c43d39;
    }

    .form-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px solid #edf1ee;
        margin-top: 8px;
    }

    .btn-primary {
        border: none;
        background: #347650;
        color: #ffffff;
        padding: 10px 20px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: bold;
        cursor: pointer;
        transition: background .2s;
    }

    .btn-primary:hover {
        background: #285d43;
    }

    .btn-secondary {
        display: inline-block;
        border: 1px solid #dce8df;
        background: #ffffff;
        color: #526257;
        padding: 10px 18px;
        border-radius: 7px;
        font-size: 13px;
        text-decoration: none;
    }

    .btn-secondary:hover {
        background: #f4f8f5;
    }

    .hidden {
        display: none;
    }

    @media (max-width: 900px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

@php
    $selectedGender = strtolower((string) old('jenis_kelamin', $user->jenis_kelamin));
    $initials = strtoupper(substr(trim($user->nama ?: 'A'), 0, 1));
    $statusLabel = ucwords(str_replace('_', ' ', (string) $user->status_akun));
@endphp

<div class="page-heading">
    <h1>Profil Admin</h1>
    <p>Kelola informasi identitas dan kontak akun administrator pada platform bisaKerja.</p>
</div>

@if (session('success'))
    <div class="profile-alert profile-alert-success" role="status">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="profile-alert profile-alert-error" role="alert">
        <strong>Gagal memperbarui profil.</strong> Mohon periksa kembali isian berikut:
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="profile-grid">
    <aside class="profile-card profile-summary">
        <div class="profile-avatar-wrapper">
            @if ($user->foto_profil)
                <img id="adminPhotoPreview"
                     src="{{ asset('storage/'.$user->foto_profil) }}"
                     alt="Foto Profil Admin">
                <span id="adminPhotoFallback" class="profile-avatar-fallback hidden" aria-hidden="true">{{ $initials }}</span>
            @else
                <img id="adminPhotoPreview"
                     src=""
                     alt="Pratinjau Foto Profil Admin"
                     class="hidden">
                <span id="adminPhotoFallback" class="profile-avatar-fallback" aria-hidden="true">{{ $initials }}</span>
            @endif
        </div>

        <h2>{{ $user->nama ?: 'Administrator' }}</h2>
        <p class="profile-email">{{ $user->email }}</p>

        <div class="profile-badge-row">
            <span class="profile-badge">Administrator</span>
            <span class="profile-badge">{{ $statusLabel }}</span>
        </div>

        <div class="profile-meta-list">
            <div class="profile-meta-item">
                <span>Username</span>
                <strong>{{ $user->username ?: '-' }}</strong>
            </div>

            <div class="profile-meta-item">
                <span>Nomor Telepon</span>
                <strong>{{ $user->nomor_telepon ?: '-' }}</strong>
            </div>

            <div class="profile-meta-item">
                <span>Tanggal Bergabung</span>
                <strong>{{ $user->dibuat_pada ? $user->dibuat_pada->format('d M Y') : '-' }}</strong>
            </div>

            <div class="profile-meta-item">
                <span>Terakhir Diperbarui</span>
                <strong>{{ $user->diperbarui_pada ? $user->diperbarui_pada->format('d M Y H:i') : '-' }}</strong>
            </div>
        </div>
    </aside>

    <section class="profile-card">
        <div class="profile-card-header">
            <h3>Informasi Akun Administrator</h3>
            <p>Perbarui data profil Anda, lalu klik tombol simpan untuk menerapkan perubahan.</p>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label for="nama">
                        Nama Lengkap <span class="required-mark">*</span>
                    </label>
                    <input type="text"
                           id="nama"
                           name="nama"
                           value="{{ old('nama', $user->nama) }}"
                           maxlength="100"
                           required
                           class="@error('nama') is-invalid @enderror">
                    @error('nama')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text"
                           id="username"
                           name="username"
                           value="{{ old('username', $user->username) }}"
                           maxlength="50"
                           placeholder="Contoh: admin_bisakerja"
                           class="@error('username') is-invalid @enderror">
                    <span class="field-hint">Opsional. Huruf, angka, tanda hubung (-), atau garis bawah (_).</span>
                    @error('username')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">
                        Email <span class="required-mark">*</span>
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $user->email) }}"
                           maxlength="150"
                           required
                           class="@error('email') is-invalid @enderror">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nomor_telepon">Nomor Telepon</label>
                    <input type="text"
                           id="nomor_telepon"
                           name="nomor_telepon"
                           value="{{ old('nomor_telepon', $user->nomor_telepon) }}"
                           maxlength="20"
                           placeholder="Contoh: 081234567890"
                           class="@error('nomor_telepon') is-invalid @enderror">
                    @error('nomor_telepon')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin"
                            name="jenis_kelamin"
                            class="@error('jenis_kelamin') is-invalid @enderror">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="laki-laki" @selected($selectedGender === 'laki-laki')>Laki-laki</option>
                        <option value="perempuan" @selected($selectedGender === 'perempuan')>Perempuan</option>
                    </select>
                    @error('jenis_kelamin')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="foto_profil">Foto Profil</label>
                    <input type="file"
                           id="foto_profil"
                           name="foto_profil"
                           accept=".jpg,.jpeg,.png"
                           class="@error('foto_profil') is-invalid @enderror">
                    <span class="field-hint">Opsional. Format JPG, JPEG, atau PNG (maks. 2 MB).</span>
                    @error('foto_profil')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat"
                              name="alamat"
                              rows="2"
                              maxlength="1000"
                              placeholder="Masukkan alamat domisili atau kantor"
                              class="@error('alamat') is-invalid @enderror">{{ old('alamat', $user->alamat) }}</textarea>
                    @error('alamat')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi_diri">Deskripsi Diri</label>
                    <textarea id="deskripsi_diri"
                              name="deskripsi_diri"
                              rows="3"
                              maxlength="2000"
                              placeholder="Tuliskan keterangan singkat tentang akun administrator ini"
                              class="@error('deskripsi_diri') is-invalid @enderror">{{ old('deskripsi_diri', $user->deskripsi_diri) }}</textarea>
                    @error('deskripsi_diri')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.profile.edit') }}" class="btn-secondary">Batal</a>
            </div>
        </form>
    </section>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const photoInput = document.getElementById('foto_profil');
        const photoPreview = document.getElementById('adminPhotoPreview');
        const photoFallback = document.getElementById('adminPhotoFallback');

        if (!photoInput || !photoPreview) {
            return;
        }

        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                photoPreview.src = event.target?.result || '';
                photoPreview.classList.remove('hidden');
                photoFallback?.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    });
</script>
@endpush
