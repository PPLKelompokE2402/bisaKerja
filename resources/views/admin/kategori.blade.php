@extends('admin.layouts.app')

@section('title', 'Kategori Pekerjaan')

@push('styles')
<style>
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin-bottom: 24px;
    }

    .summary-card {
        background: #ffffff;
        padding: 18px;
        border: 1px solid #e8eee9;
        border-radius: 9px;
    }

    .summary-card p {
        color: #87958b;
        font-size: 11px;
        margin-bottom: 10px;
        text-transform: uppercase;
        font-weight: bold;
    }

    .summary-card h2 {
        color: #347650;
        font-size: 24px;
    }

    .alert-success {
        background: #e7f5ec;
        border: 1px solid #b9e2c7;
        color: #215b38;
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 13px;
        margin-bottom: 18px;
        font-weight: bold;
    }

    .alert-error {
        background: #fdecec;
        border: 1px solid #f5c2c2;
        color: #9e2a2b;
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 13px;
        margin-bottom: 18px;
    }

    .alert-error ul {
        margin-left: 18px;
    }

    .card-box {
        background: #ffffff;
        border: 1px solid #e8eee9;
        border-radius: 10px;
        margin-bottom: 22px;
        overflow: hidden;
    }

    .card-header {
        padding: 18px 20px;
        border-bottom: 1px solid #edf1ee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .card-header h3 {
        font-size: 15px;
        color: #285d43;
    }

    .card-header p {
        font-size: 11px;
        color: #87958b;
        margin-top: 4px;
    }

    .form-body {
        padding: 20px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1.5fr 2fr 1fr auto;
        gap: 12px;
        align-items: end;
    }

    .form-group label {
        display: block;
        font-size: 12px;
        font-weight: bold;
        color: #385143;
        margin-bottom: 6px;
    }

    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #dce8df;
        border-radius: 7px;
        font-size: 13px;
        background: #ffffff;
        color: #263b30;
        outline: none;
    }

    .form-control:focus {
        border-color: #347650;
    }

    .btn-primary {
        padding: 10px 18px;
        background: #347650;
        color: #ffffff;
        border: none;
        border-radius: 7px;
        font-size: 13px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-primary:hover {
        background: #285d43;
    }

    .btn-secondary {
        padding: 8px 14px;
        background: #edf5ef;
        color: #347650;
        border: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
    }

    .btn-edit {
        padding: 6px 12px;
        background: #eef5ff;
        color: #1f569b;
        border: 1px solid #cfe0fa;
        border-radius: 6px;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-delete {
        padding: 6px 12px;
        background: #fdecec;
        color: #a92828;
        border: 1px solid #f5c2c2;
        border-radius: 6px;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
    }

    .filter-bar {
        display: flex;
        gap: 10px;
        padding: 16px 20px;
        border-bottom: 1px solid #edf1ee;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-bar input {
        flex: 1;
        min-width: 200px;
    }

    .filter-bar select {
        width: 170px;
    }

    .table-scroll {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 760px;
    }

    thead th {
        background: #f8fbf9;
        text-align: left;
        padding: 12px 18px;
        font-size: 11px;
        color: #6b7d72;
        text-transform: uppercase;
        border-bottom: 1px solid #edf1ee;
    }

    tbody td {
        padding: 14px 18px;
        font-size: 13px;
        border-bottom: 1px solid #f2f6f3;
        vertical-align: middle;
    }

    tbody tr:last-child td {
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

    .action-group {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .empty-row {
        text-align: center;
        padding: 32px;
        color: #7c8b81;
    }

    /* MODAL */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(18, 34, 24, 0.45);
        display: none;
        justify-content: center;
        align-items: center;
        padding: 20px;
        z-index: 100;
    }

    .modal-backdrop.is-open {
        display: flex;
    }

    .modal-card {
        width: 100%;
        max-width: 460px;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #dce8df;
        padding: 24px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.14);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .modal-header h3 {
        font-size: 16px;
        color: #263b30;
    }

    .modal-close {
        background: transparent;
        border: none;
        font-size: 18px;
        color: #66776c;
        cursor: pointer;
    }

    .modal-card .form-group {
        margin-bottom: 14px;
    }

    .modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }

    @media (max-width: 960px) {
        .summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="page-heading">
    <h1>Manajemen Kategori Pekerjaan</h1>
    <p>Kelola data master kategori pekerjaan yang terintegrasi dengan pencarian lowongan dan statistik Dashboard Admin.</p>
</div>

@if (session('success'))
    <div class="alert-success" role="status" id="category-success-alert">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert-error" role="alert" id="category-error-alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="summary-grid" aria-label="Ringkasan kategori pekerjaan">
    <div class="summary-card">
        <p>Total Kategori</p>
        <h2>{{ $summary['total_kategori'] }}</h2>
    </div>
    <div class="summary-card">
        <p>Kategori Aktif</p>
        <h2>{{ $summary['kategori_aktif'] }}</h2>
    </div>
    <div class="summary-card">
        <p>Kategori Nonaktif</p>
        <h2>{{ $summary['kategori_nonaktif'] }}</h2>
    </div>
    <div class="summary-card">
        <p>Lowongan Aktif</p>
        <h2>{{ $summary['total_lowongan_aktif'] }}</h2>
    </div>
</section>

<!-- Form Tambah Kategori -->
<section class="card-box" aria-labelledby="create-category-heading">
    <div class="card-header">
        <div>
            <h3 id="create-category-heading">Tambah Kategori Baru</h3>
            <p>Kategori berstatus aktif akan muncul pada filter pencarian lowongan dan statistik dashboard.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Lihat di Dashboard</a>
    </div>
    <div class="form-body">
        <form action="{{ route('admin.kategori.store') }}" method="POST" id="create-category-form">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label for="create_nama_kategori">Nama Kategori</label>
                    <input
                        type="text"
                        id="create_nama_kategori"
                        name="nama_kategori"
                        class="form-control"
                        placeholder="Contoh: Kebersihan Rumah"
                        value="{{ old('nama_kategori') }}"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="create_deskripsi">Deskripsi</label>
                    <input
                        type="text"
                        id="create_deskripsi"
                        name="deskripsi"
                        class="form-control"
                        placeholder="Deskripsi singkat cakupan pekerjaan"
                        value="{{ old('deskripsi') }}"
                        maxlength="500"
                    >
                </div>

                <div class="form-group">
                    <label for="create_status_kategori">Status</label>
                    <select id="create_status_kategori" name="status_kategori" class="form-control">
                        <option value="aktif" @selected(old('status_kategori', 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status_kategori') === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn-primary" id="btn-create-category">Tambah Kategori</button>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Tabel Daftar Kategori -->
<section class="card-box" aria-labelledby="list-category-heading">
    <div class="card-header">
        <div>
            <h3 id="list-category-heading">Daftar Data Master Kategori</h3>
            <p>Menampilkan jumlah lowongan aktif dan total lowongan yang terhubung pada tiap kategori.</p>
        </div>
    </div>

    <form action="{{ route('admin.kategori.index') }}" method="GET" class="filter-bar">
        <input
            type="text"
            name="q"
            class="form-control"
            placeholder="Cari nama atau deskripsi kategori..."
            value="{{ request('q') }}"
        >
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit" class="btn-secondary">Filter</button>
        @if (request('q') || request('status'))
            <a href="{{ route('admin.kategori.index') }}" class="btn-secondary">Reset</a>
        @endif
    </form>

    <div class="table-scroll">
        <table id="category-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th>Lowongan Aktif</th>
                    <th>Total Lowongan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $index => $category)
                    <tr data-category-id="{{ $category->id_kategori }}">
                        <td>{{ $index + 1 }}</td>
                        <td><strong>{{ $category->nama_kategori }}</strong></td>
                        <td>{{ $category->deskripsi ?: '-' }}</td>
                        <td>
                            <span class="badge {{ $category->status_kategori === 'aktif' ? 'badge-active' : 'badge-inactive' }}">
                                {{ $category->status_kategori === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td><strong>{{ $category->lowongan_aktif_count }}</strong></td>
                        <td>{{ $category->total_lowongan_count }}</td>
                        <td>
                            <div class="action-group">
                                <button
                                    type="button"
                                    class="btn-edit"
                                    data-action="{{ route('admin.kategori.update', $category->id_kategori) }}"
                                    data-name="{{ $category->nama_kategori }}"
                                    data-description="{{ $category->deskripsi }}"
                                    data-status="{{ $category->status_kategori }}"
                                    onclick="openEditCategoryModal(this)"
                                >
                                    Ubah
                                </button>

                                <form
                                    action="{{ route('admin.kategori.destroy', $category->id_kategori) }}"
                                    method="POST"
                                    onsubmit="return confirm('Hapus kategori {{ addslashes($category->nama_kategori) }}?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-row">Belum ada data kategori pekerjaan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Ubah Kategori -->
<div class="modal-backdrop" id="edit-category-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="edit-modal-title">Ubah Kategori Pekerjaan</h3>
            <button type="button" class="modal-close" onclick="closeEditCategoryModal()" aria-label="Tutup">&times;</button>
        </div>

        <form id="edit-category-form" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="edit_nama_kategori">Nama Kategori</label>
                <input type="text" id="edit_nama_kategori" name="nama_kategori" class="form-control" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="edit_deskripsi">Deskripsi</label>
                <textarea id="edit_deskripsi" name="deskripsi" class="form-control" rows="3" maxlength="500"></textarea>
            </div>

            <div class="form-group">
                <label for="edit_status_kategori">Status</label>
                <select id="edit_status_kategori" name="status_kategori" class="form-control">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeEditCategoryModal()">Batal</button>
                <button type="submit" class="btn-primary" id="btn-update-category">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const editModal = document.getElementById('edit-category-modal');
    const editForm = document.getElementById('edit-category-form');
    const editName = document.getElementById('edit_nama_kategori');
    const editDescription = document.getElementById('edit_deskripsi');
    const editStatus = document.getElementById('edit_status_kategori');

    function openEditCategoryModal(button) {
        editForm.action = button.dataset.action;
        editName.value = button.dataset.name || '';
        editDescription.value = button.dataset.description || '';
        editStatus.value = button.dataset.status || 'aktif';
        editModal.classList.add('is-open');
    }

    function closeEditCategoryModal() {
        editModal.classList.remove('is-open');
    }

    editModal.addEventListener('click', function (event) {
        if (event.target === editModal) {
            closeEditCategoryModal();
        }
    });
</script>
@endpush
