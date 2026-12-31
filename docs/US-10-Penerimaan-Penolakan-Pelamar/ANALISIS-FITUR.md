# Analisis Fitur Penerimaan dan Penolakan Pelamar

## 1. Kondisi Awal Halaman Pelamar Saya
Sebelum penambahan fitur ini, halaman **Pelamar Saya** (`resources/views/provider/applicants.blade.php` + `public/js/provider-applicants.js` + `ProviderApplicantController`) sudah menyediakan:
- Kartu ringkasan: Total Pelamar, Lamaran Menunggu, Lamaran Diterima, dan Lamaran Ditolak.
- Pencarian pelamar/pekerjaan dan filter berdasarkan status lamaran (`menunggu`, `diterima`, `ditolak`).
- Tabel daftar pelamar dengan pagination.
- Modal **Detail Pelamar** (`<dialog id="applicants-detail">`) dan unduh CV/foto.
- Pengujian existing `ProviderApplicantTest::test_monitoring_does_not_offer_a_status_mutation_endpoint` memastikan endpoint monitoring `/api/penyedia/pelamar-saya/{lamaran}` tidak menerima `PATCH`.

Oleh karena itu, fitur keputusan Penyedia ditambahkan melalui route web khusus yang dilindungi CSRF (`/lamaran/{lamaran}/terima` dan `/lamaran/{lamaran}/tolak`) serta halaman detail khusus (`GET /lamaran/{lamaran}`) dan integrasi langsung ke modal Detail pada **Pelamar Saya**.

---

## 2. Aturan Bisnis & Keamanan
1. Hanya lamaran dengan `status_lamaran === 'menunggu'` yang menampilkan tombol **Terima Pelamar** dan **Tolak Pelamar**.
2. Saat **Terima Pelamar** dikonfirmasi, `status_lamaran` berubah menjadi `diterima` tanpa mengubah `status_pekerjaan` (tetap mengikuti alur pekerjaan yang ada, tidak otomatis menjadi `selesai`).
3. Saat **Tolak Pelamar** dikonfirmasi, `status_lamaran` berubah menjadi `ditolak`.
4. Lamaran yang sudah berstatus `diterima` atau `ditolak` menyembunyikan tombol tindakan di antarmuka dan ditolak di backend (`422` JSON / flash error) jika diproses ulang.
5. Verifikasi ketat kepemilikan lowongan (`lowongan.id_penyedia === auth_user.id_pengguna`), role `penyedia_pekerjaan`, autentikasi, serta proteksi CSRF.
6. Fitur **US-09 (Ulasan Pekerja)** tetap terpisah dan tidak dimodifikasi sama sekali.

