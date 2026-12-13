# Implementasi Teknis US-11 (Update Status Pekerjaan)

## 1. Backend & Otorisasi
- **`app/Policies/LamaranPolicy.php`**:
  - Menambahkan method `updateWorkStatus(User $user, Lamaran $lamaran)` untuk memverifikasi peran `penyedia_pekerjaan` dan kepemilikan lowongan (`lowongan.id_penyedia === user.id_pengguna`) tanpa mengubah `view()` maupun `decide()`.
- **`app/Http/Controllers/WorkStatusController.php`**:
  - `start(Request $request, Lamaran $lamaran)`: Memulai pekerjaan (`belum_mulai` → `berlangsung` + `tanggal_mulai`) di dalam `DB::transaction()` dengan `lockForUpdate()`.
  - `complete(Request $request, Lamaran $lamaran)`: Menandai pekerjaan selesai (`berlangsung` → `selesai` + `tanggal_selesai`) di dalam `DB::transaction()` dengan `lockForUpdate()`, menolak status `menunggu`, `ditolak`, `belum_mulai`, `selesai`, dan `dibatalkan`.
- **`routes/web.php`**:
  - `POST /lamaran/{lamaran}/mulai-pekerjaan` (`provider.applications.work.start`)
  - `POST /lamaran/{lamaran}/selesaikan-pekerjaan` (`provider.applications.work.complete`)
  - Dilindungi middleware `['auth', 'role:penyedia_pekerjaan']` dan CSRF.

---

## 2. Frontend
- **`resources/views/provider/applicant-detail.blade.php`**:
  - Menambahkan kartu **Informasi Status Pekerjaan** yang menampilkan badge `Lamaran` & badge `Pekerjaan`, tombol **Mulai Pekerjaan** (`belum_mulai`), tombol **Tandai Pekerjaan Selesai** (`berlangsung`), badge hijau **Selesai** + tautan opsional ke form US-09 (`ulasan.create`), serta dialog konfirmasi sebelum submit.
- **`resources/views/provider/applicants.blade.php`**, **`public/js/provider-applicants.js`**, & **`public/css/provider-applicants.css`**:
  - Menambahkan tombol **Mulai Pekerjaan** dan **Tandai Pekerjaan Selesai** beserta badge status pekerjaan (`Belum Mulai`, `Berlangsung`, `Selesai` hijau, `Dibatalkan`) pada modal **Detail Pelamar** di halaman **Pelamar Saya**, lengkap dengan dialog konfirmasi dan pembaruan UI secara *real-time*.

