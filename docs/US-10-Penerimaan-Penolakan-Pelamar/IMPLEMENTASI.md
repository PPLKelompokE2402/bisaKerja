# Implementasi Teknis Penerimaan & Penolakan Pelamar

## 1. Backend & Keamanan

### A. Policy (`app/Policies/LamaranPolicy.php`)
- `view(User $user, Lamaran $lamaran)`: Memastikan pengguna ber-role `penyedia_pekerjaan` dan pemilik lowongan terkait (`lowongan.id_penyedia === user.id_pengguna`).
- `decide(User $user, Lamaran $lamaran)`: Menerapkan otorisasi kepemilikan yang sama sebelum aksi terima atau tolak dijalankan.

### B. Controller (`app/Http/Controllers/ApplicantDecisionController.php`)
- `show(Lamaran $lamaran)`: Menampilkan halaman detail pelamar (`resources/views/provider/applicant-detail.blade.php`).
- `accept(Request $request, Lamaran $lamaran)`: Mengubah `status_lamaran` menjadi `'diterima'` melalui helper transaksional `processDecision()`.
- `reject(Request $request, Lamaran $lamaran)`: Mengubah `status_lamaran` menjadi `'ditolak'` melalui helper transaksional `processDecision()`.
- `processDecision()` menggunakan `DB::transaction()` dengan `lockForUpdate()` pada baris `lamaran` guna mencegah *race condition* dan memastikan lamaran yang sudah berstatus selain `menunggu` tidak dapat diproses ulang (`422` untuk JSON, redirect flash `error` untuk form HTML).

### C. Route (`routes/web.php`)
Seluruh route dilindungi middleware `['auth', 'role:penyedia_pekerjaan']` dan proteksi CSRF bawaan grup `web`:
- `GET /lamaran/{lamaran}` → `provider.applications.show`
- `POST /lamaran/{lamaran}/terima` → `provider.applications.accept`
- `POST /lamaran/{lamaran}/tolak` → `provider.applications.reject`

---

## 2. Frontend & Integrasi Pelamar Saya

### A. Modal Detail pada Pelamar Saya
- [resources/views/provider/applicants.blade.php](../../resources/views/provider/applicants.blade.php) menambahkan banner notifikasi, tombol **Buka Halaman Detail**, tombol **Terima Pelamar** (hijau) & **Tolak Pelamar** (merah) yang hanya tampil ketika `status === 'menunggu'`, serta dialog konfirmasi `#applicants-confirm-dialog`.
- [public/js/provider-applicants.js](../../public/js/provider-applicants.js) mengirim permintaan `POST` dengan header `X-CSRF-TOKEN` (`credentials: 'same-origin'`), memperbarui badge status secara langsung di modal, menyembunyikan tombol tindakan setelah keputusan berhasil, menampilkan notifikasi sukses, dan memuat ulang ringkasan jumlah serta tabel pelamar melalui `load()`.
- [public/css/provider-applicants.css](../../public/css/provider-applicants.css) menambahkan styling tombol hijau/merah, banner umpan balik, dan dialog konfirmasi sesuai tema `#1d704f` BisaKerja.

### B. Halaman Detail Lamaran Terpisah
- [resources/views/provider/applicant-detail.blade.php](../../resources/views/provider/applicant-detail.blade.php) menggunakan `<x-layouts.employer>` untuk menampilkan detail lengkap pelamar, badge status, dialog konfirmasi keputusan, serta tautan kembali ke **Pelamar Saya**.

