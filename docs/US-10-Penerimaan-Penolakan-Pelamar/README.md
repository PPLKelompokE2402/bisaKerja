# Dokumentasi Fitur Penerimaan dan Penolakan Pelamar (Penyedia Kerja)

## Ringkasan Fitur

Fitur ini menambahkan kemampuan bagi pengguna dengan peran **Penyedia Pekerjaan** (`penyedia_pekerjaan`) untuk meninjau detail pelamar pada menu **Pelamar Saya** lalu mengambil keputusan:

1. **Terima Pelamar** — mengubah `lamaran.status_lamaran` dari `menunggu` menjadi `diterima`.
2. **Tolak Pelamar** — mengubah `lamaran.status_lamaran` dari `menunggu` menjadi `ditolak`.

Fitur ini dibangun terintegrasi dengan halaman **Pelamar Saya** yang sudah ada tanpa mengubah fitur Ulasan Pekerja (**US-09**) maupun fitur anggota kelompok lainnya.

---

## Daftar Dokumen

1. [ANALISIS-FITUR.md](ANALISIS-FITUR.md) — Analisis struktur existing, aturan bisnis, batasan tindakan, dan keamanan.
2. [DATABASE-DAN-RELASI.md](DATABASE-DAN-RELASI.md) — Penjelasan tabel `lamaran`, kolom `status_lamaran`, serta relasi model.
3. [IMPLEMENTASI.md](IMPLEMENTASI.md) — Penjelasan komponen backend, otorisasi, route, frontend modal & halaman detail.
4. [DAFTAR-TEST-CASE.md](DAFTAR-TEST-CASE.md) — Daftar test case automated testing pada `tests/Feature/ProviderApplicantDecisionTest.php` beserta hasil aktualnya.

